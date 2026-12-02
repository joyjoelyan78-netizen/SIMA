<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\CounselingRecord;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data konseling sangat sensitif.
 * Admin & Guru BK: akses penuh. Wali kelas: ringkasan non-rahasia siswa kelasnya (read-only).
 * Guru mapel dan siswa: tidak ada akses.
 */
class CounselingController extends Controller
{
    private function homeroomStudentIds(User $user): array
    {
        $ay = AcademicYear::active();

        return ClassMembership::whereIn('class_id', $user->homeroomClassIds())->where('academic_year_id', $ay?->id)->pluck('student_id')->all();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isBk() || $user->hasRole(User::ROLE_WALI), 403);
        $q = CounselingRecord::with(['student', 'counselor'])->orderByDesc('date');
        if ($user->hasRole(User::ROLE_WALI)) {
            $q->whereIn('student_id', $this->homeroomStudentIds($user));
        }
        if ($request->filled('status') && in_array($request->status, ['baru', 'proses', 'selesai'], true)) {
            $q->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%'.$request->q.'%')->orWhere('nis', 'like', '%'.$request->q.'%'));
        }

        return view('konseling.index', ['items' => $q->paginate(15)->withQueryString(), 'canManage' => $user->isAdmin() || $user->isBk()]);
    }

    public function show(Request $request, CounselingRecord $konseling): View
    {
        $this->authorize('view', $konseling);
        $konseling->load(['student', 'counselor', 'semester']);
        $history = CounselingRecord::where('student_id', $konseling->student_id)->where('id', '!=', $konseling->id)->orderByDesc('date')->get();

        return view('konseling.show', ['item' => $konseling, 'history' => $history, 'showSecret' => $request->user()->can('viewConfidential', $konseling)]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CounselingRecord::class);

        return view('konseling.form', ['item' => new CounselingRecord(['date' => now(), 'status' => 'baru']), 'students' => Student::orderBy('name')->get()]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'issue_type' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string', 'max:3000'],
            'follow_up' => ['nullable', 'string', 'max:2000'],
            'recommendation' => ['nullable', 'string', 'max:2000'],
            'confidential_notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:baru,proses,selesai'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CounselingRecord::class);
        $data = $this->validated($request);
        $counselor = $request->user()->teacher;
        abort_unless($counselor, 403, 'Hanya guru BK yang dapat membuat catatan konseling.');
        $sem = Semester::where('is_active', true)->firstOrFail();
        $r = CounselingRecord::create($data + ['counselor_id' => $counselor->id, 'semester_id' => $sem->id]);
        ActivityLogger::log('tambah', 'konseling', 'Catatan konseling siswa #'.$r->student_id, $r);

        return redirect()->route('konseling.show', $r)->with('success', 'Catatan konseling disimpan.');
    }

    public function edit(CounselingRecord $konseling): View
    {
        $this->authorize('update', $konseling);

        return view('konseling.form', ['item' => $konseling, 'students' => Student::orderBy('name')->get()]);
    }

    public function update(Request $request, CounselingRecord $konseling): RedirectResponse
    {
        $this->authorize('update', $konseling);
        $konseling->update($this->validated($request));
        ActivityLogger::log('ubah', 'konseling', 'Catatan konseling #'.$konseling->id, $konseling);

        return redirect()->route('konseling.show', $konseling)->with('success', 'Catatan konseling diperbarui.');
    }

    public function destroy(CounselingRecord $konseling): RedirectResponse
    {
        $this->authorize('delete', $konseling);
        $konseling->delete();
        ActivityLogger::log('hapus', 'konseling', 'Menghapus catatan konseling');

        return redirect()->route('konseling.index')->with('success', 'Catatan konseling dihapus.');
    }
}
