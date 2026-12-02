<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesStudentRecords;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationType;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViolationController extends Controller
{
    use HandlesStudentRecords;

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole(User::ROLE_SISWA), 403);
        $ids = $this->visibleStudentIds($user);
        $q = StudentViolation::with(['student', 'type', 'recorder'])->when($ids !== null, fn ($x) => $x->whereIn('student_id', $ids))->orderByDesc('date');
        if ($request->filled('q')) {
            $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%'.$request->q.'%')->orWhere('nis', 'like', '%'.$request->q.'%'));
        }
        if ($request->filled('violation_type_id')) {
            $q->where('violation_type_id', $request->integer('violation_type_id'));
        }

        return view('pelanggaran.index', ['items' => $q->paginate(15)->withQueryString(), 'types' => ViolationType::orderBy('name')->pluck('name', 'id')]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StudentViolation::class);

        return view('pelanggaran.form', ['item' => new StudentViolation(['date' => now()]), 'students' => $this->studentOptions($request->user()), 'types' => ViolationType::orderBy('category')->orderBy('name')->get()]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'violation_type_id' => ['required', 'exists:violation_types,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:1000'],
            'evidence' => $this->evidenceRules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StudentViolation::class);
        $data = $this->validated($request);
        $this->assertStudentAllowed($request->user(), (int) $data['student_id']);
        $type = ViolationType::findOrFail($data['violation_type_id']);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $v = StudentViolation::create(collect($data)->except('evidence')->all() + [
            'semester_id' => $sem->id, 'points' => $type->points, 'recorded_by' => $request->user()->id,
            'evidence_path' => $this->storeEvidence($request, 'violations'),
        ]);
        ActivityLogger::log('tambah', 'pelanggaran', 'Pelanggaran: '.$type->name, $v);

        return redirect()->route('pelanggaran.index')->with('success', 'Pelanggaran berhasil dicatat ('.$type->points.' poin).');
    }

    public function edit(Request $request, StudentViolation $pelanggaran): View
    {
        $this->authorize('update', $pelanggaran);

        return view('pelanggaran.form', ['item' => $pelanggaran, 'students' => $this->studentOptions($request->user()), 'types' => ViolationType::orderBy('category')->orderBy('name')->get()]);
    }

    public function update(Request $request, StudentViolation $pelanggaran): RedirectResponse
    {
        $this->authorize('update', $pelanggaran);
        $data = $this->validated($request);
        $this->assertStudentAllowed($request->user(), (int) $data['student_id']);
        $type = ViolationType::findOrFail($data['violation_type_id']);
        $pelanggaran->update(collect($data)->except('evidence')->all() + ['points' => $type->points, 'evidence_path' => $this->storeEvidence($request, 'violations', $pelanggaran->evidence_path)]);
        ActivityLogger::log('ubah', 'pelanggaran', 'Pelanggaran: '.$type->name, $pelanggaran);

        return redirect()->route('pelanggaran.index')->with('success', 'Pelanggaran diperbarui.');
    }

    public function destroy(StudentViolation $pelanggaran): RedirectResponse
    {
        $this->authorize('delete', $pelanggaran);
        $pelanggaran->delete();
        ActivityLogger::log('hapus', 'pelanggaran', 'Menghapus catatan pelanggaran');

        return redirect()->route('pelanggaran.index')->with('success', 'Pelanggaran dihapus.');
    }

    public function bukti(StudentViolation $pelanggaran): StreamedResponse
    {
        $this->authorize('view', $pelanggaran);
        abort_unless($pelanggaran->evidence_path && Storage::disk('local')->exists($pelanggaran->evidence_path), 404);

        return Storage::disk('local')->response($pelanggaran->evidence_path);
    }

    /** Riwayat pelanggaran & total poin per siswa (juga untuk siswa melihat miliknya sendiri). */
    public function siswa(Request $request, ?Student $student = null): View
    {
        $student ??= $request->user()->student;
        abort_unless($student, 404);
        $this->authorize('viewViolations', $student);
        $items = StudentViolation::with(['type', 'semester'])->where('student_id', $student->id)->orderByDesc('date')->get();

        return view('pelanggaran.siswa', ['student' => $student, 'items' => $items, 'total' => $items->sum('points'), 'self' => $request->user()->hasRole(User::ROLE_SISWA)]);
    }
}
