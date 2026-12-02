<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesStudentRecords;
use App\Models\Achievement;
use App\Models\AchievementType;
use App\Models\Semester;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AchievementController extends Controller
{
    use HandlesStudentRecords;

    public const LEVELS = ['sekolah' => 'Sekolah', 'kecamatan' => 'Kecamatan', 'kabupaten' => 'Kabupaten/Kota', 'provinsi' => 'Provinsi', 'nasional' => 'Nasional', 'internasional' => 'Internasional'];

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole(User::ROLE_SISWA), 403);
        $ids = $this->visibleStudentIds($user);
        $q = Achievement::with(['student', 'type', 'semester'])->when($ids !== null, fn ($x) => $x->whereIn('student_id', $ids))->orderByDesc('date');
        if ($request->filled('q')) {
            $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%'.$request->q.'%')->orWhere('nis', 'like', '%'.$request->q.'%'));
        }
        if ($request->filled('level') && isset(self::LEVELS[$request->level])) {
            $q->where('level', $request->level);
        }
        if ($request->filled('achievement_type_id')) {
            $q->where('achievement_type_id', $request->integer('achievement_type_id'));
        }

        return view('prestasi.index', ['items' => $q->paginate(15)->withQueryString(), 'levels' => self::LEVELS, 'types' => AchievementType::orderBy('name')->pluck('name', 'id')]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Achievement::class);

        return view('prestasi.form', ['item' => new Achievement(['date' => now()]), 'students' => $this->studentOptions($request->user()), 'types' => AchievementType::orderBy('name')->get(), 'levels' => self::LEVELS]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'achievement_type_id' => ['required', 'exists:achievement_types,id'],
            'level' => ['required', Rule::in(array_keys(self::LEVELS))],
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'points' => ['required', 'integer', 'between:0,100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'evidence' => $this->evidenceRules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Achievement::class);
        $data = $this->validated($request);
        $this->assertStudentAllowed($request->user(), (int) $data['student_id']);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $a = Achievement::create(collect($data)->except('evidence')->all() + [
            'semester_id' => $sem->id, 'recorded_by' => $request->user()->id, 'evidence_path' => $this->storeEvidence($request, 'achievements'),
        ]);
        ActivityLogger::log('tambah', 'prestasi', 'Prestasi: '.$a->title, $a);

        return redirect()->route('prestasi.index')->with('success', 'Prestasi berhasil dicatat.');
    }

    public function edit(Request $request, Achievement $prestasi): View
    {
        $this->authorize('update', $prestasi);

        return view('prestasi.form', ['item' => $prestasi, 'students' => $this->studentOptions($request->user()), 'types' => AchievementType::orderBy('name')->get(), 'levels' => self::LEVELS]);
    }

    public function update(Request $request, Achievement $prestasi): RedirectResponse
    {
        $this->authorize('update', $prestasi);
        $data = $this->validated($request);
        $this->assertStudentAllowed($request->user(), (int) $data['student_id']);
        $prestasi->update(collect($data)->except('evidence')->all() + ['evidence_path' => $this->storeEvidence($request, 'achievements', $prestasi->evidence_path)]);
        ActivityLogger::log('ubah', 'prestasi', 'Prestasi: '.$prestasi->title, $prestasi);

        return redirect()->route('prestasi.index')->with('success', 'Prestasi diperbarui.');
    }

    public function destroy(Achievement $prestasi): RedirectResponse
    {
        $this->authorize('delete', $prestasi);
        $prestasi->delete();
        ActivityLogger::log('hapus', 'prestasi', 'Prestasi: '.$prestasi->title);

        return redirect()->route('prestasi.index')->with('success', 'Prestasi dihapus.');
    }

    public function bukti(Achievement $prestasi): StreamedResponse
    {
        $this->authorize('view', $prestasi);
        abort_unless($prestasi->evidence_path && Storage::disk('local')->exists($prestasi->evidence_path), 404);

        return Storage::disk('local')->response($prestasi->evidence_path);
    }
}
