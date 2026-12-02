<?php

namespace App\Http\Controllers;

use App\Models\ClassMembership;
use App\Models\Grade;
use App\Models\GradeComponent;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GradeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GradeController extends Controller
{
    /** Pasangan kelas–mapel yang diajar guru pada semester aktif. */
    private function teachingCombos(User $user, Semester $sem)
    {
        return TeachingSchedule::with(['schoolClass', 'subject'])->where('teacher_id', $user->teacher->id)->where('semester_id', $sem->id)
            ->get()->unique(fn ($s) => $s->class_id.'-'.$s->subject_id)->values();
    }

    private function teachesCombo(User $user, Semester $sem, int $classId, int $subjectId): bool
    {
        return $user->canTeach() && TeachingSchedule::where('teacher_id', $user->teacher->id)->where('semester_id', $sem->id)
            ->where('class_id', $classId)->where('subject_id', $subjectId)->exists();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canTeach(), 403, 'Input nilai dilakukan oleh guru pengampu.');
        $sem = Semester::where('is_active', true)->firstOrFail();
        $combos = $this->teachingCombos($user, $sem);

        $selected = null;
        $components = collect();
        if ($request->filled('class_id') && $request->filled('subject_id')) {
            $classId = $request->integer('class_id');
            $subjectId = $request->integer('subject_id');
            abort_unless($this->teachesCombo($user, $sem, $classId, $subjectId), 403);
            $selected = ['class' => SchoolClass::findOrFail($classId), 'subject' => Subject::findOrFail($subjectId)];
            $components = GradeComponent::withCount('grades')->where('teacher_id', $user->teacher->id)->where('semester_id', $sem->id)
                ->where('class_id', $classId)->where('subject_id', $subjectId)->orderBy('date')->orderBy('id')->get();
        }

        return view('nilai.index', ['combos' => $combos, 'selected' => $selected, 'components' => $components, 'types' => GradeCalculator::TYPES, 'sem' => $sem]);
    }

    public function komponenStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canTeach(), 403);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'type' => ['required', Rule::in(array_keys(GradeCalculator::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'date' => ['nullable', 'date'],
        ]);
        abort_unless($this->teachesCombo($user, $sem, (int) $data['class_id'], (int) $data['subject_id']), 403);

        $exists = GradeComponent::where(['teacher_id' => $user->teacher->id, 'subject_id' => $data['subject_id'], 'class_id' => $data['class_id'],
            'semester_id' => $sem->id, 'type' => $data['type'], 'name' => $data['name']])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['name' => 'Komponen dengan jenis dan nama yang sama sudah ada.']);
        }
        $c = GradeComponent::create($data + ['teacher_id' => $user->teacher->id, 'semester_id' => $sem->id]);
        ActivityLogger::log('tambah', 'nilai', 'Komponen nilai '.$c->name, $c);

        return redirect()->route('nilai.index', ['class_id' => $data['class_id'], 'subject_id' => $data['subject_id']])->with('success', 'Komponen nilai ditambahkan.');
    }

    public function komponenDestroy(GradeComponent $component): RedirectResponse
    {
        $this->authorize('manage', $component);
        $params = ['class_id' => $component->class_id, 'subject_id' => $component->subject_id];
        DB::transaction(function () use ($component) {
            $component->grades()->delete();
            $component->delete();
        });
        ActivityLogger::log('hapus', 'nilai', 'Menghapus komponen nilai '.$component->name);

        return redirect()->route('nilai.index', $params)->with('success', 'Komponen nilai dihapus.');
    }

    public function input(GradeComponent $component): View
    {
        $this->authorize('manage', $component);
        $component->load(['subject', 'schoolClass', 'semester']);
        $students = Student::whereIn('id', ClassMembership::where('class_id', $component->class_id)->where('academic_year_id', $component->semester->academic_year_id)->pluck('student_id'))->orderBy('name')->get();
        $scores = Grade::where('grade_component_id', $component->id)->pluck('score', 'student_id');

        return view('nilai.input', compact('component', 'students', 'scores'));
    }

    public function simpan(Request $request, GradeComponent $component): RedirectResponse
    {
        $this->authorize('manage', $component);
        $component->load('semester');
        $data = $request->validate(['score' => ['required', 'array'], 'score.*' => ['nullable', 'numeric', 'between:0,100']]);

        $memberIds = ClassMembership::where('class_id', $component->class_id)->where('academic_year_id', $component->semester->academic_year_id)->pluck('student_id')->all();
        if (array_diff(array_map('intval', array_keys($data['score'])), $memberIds)) {
            throw ValidationException::withMessages(['score' => 'Terdapat siswa yang bukan anggota kelas ini.']);
        }

        DB::transaction(function () use ($data, $component, $request) {
            foreach ($data['score'] as $sid => $val) {
                if ($val === null || $val === '') {
                    // Kosong = belum ada nilai (bukan 0)
                    Grade::where('grade_component_id', $component->id)->where('student_id', $sid)->delete();

                    continue;
                }
                Grade::updateOrCreate(['grade_component_id' => $component->id, 'student_id' => $sid], ['score' => $val, 'input_by' => $request->user()->id]);
            }
            ActivityLogger::log('input_nilai', 'nilai', 'Input nilai '.$component->name.' kelas '.$component->class_id, $component);
        });

        return redirect()->route('nilai.index', ['class_id' => $component->class_id, 'subject_id' => $component->subject_id])->with('success', 'Nilai berhasil disimpan.');
    }

    private function allowedClassIds(User $user, Semester $sem): ?array
    {
        if ($user->isAdmin()) {
            return null;
        }
        abort_unless($user->canTeach(), 403);
        $ids = TeachingSchedule::where('teacher_id', $user->teacher->id)->where('semester_id', $sem->id)->pluck('class_id')->all();

        return array_values(array_unique(array_merge($ids, $user->homeroomClassIds())));
    }

    /** Rekap nilai kelas (per mapel atau seluruh mapel) dengan rata-rata dan peringkat. */
    public function rekap(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole(User::ROLE_SISWA) || $user->isBk(), 403);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $allowed = $this->allowedClassIds($user, $sem);

        $classes = SchoolClass::when($allowed !== null, fn ($q) => $q->whereIn('id', $allowed))->orderBy('name')->get();
        $data = null;
        if ($request->filled('class_id')) {
            $classId = $request->integer('class_id');
            abort_if($allowed !== null && ! in_array($classId, $allowed, true), 403);
            $data = $this->buildRekap($classId, $request->filled('subject_id') ? $request->integer('subject_id') : null, $sem);
        }

        return view('nilai.rekap', ['classes' => $classes, 'subjects' => Subject::orderBy('name')->get(), 'data' => $data, 'types' => GradeCalculator::TYPES, 'sem' => $sem]);
    }

    public function buildRekap(int $classId, ?int $subjectId, Semester $sem): array
    {
        $students = Student::whereIn('id', ClassMembership::where('class_id', $classId)->where('academic_year_id', $sem->academic_year_id)->pluck('student_id'))->orderBy('name')->get();
        $grades = Grade::whereIn('student_id', $students->pluck('id'))
            ->whereHas('component', fn ($q) => $q->where('semester_id', $sem->id)->where('class_id', $classId)->when($subjectId, fn ($x) => $x->where('subject_id', $subjectId)))
            ->with('component:id,subject_id,type')->get();
        $finals = GradeCalculator::finalsFromGrades($grades);
        $subjects = $subjectId ? Subject::where('id', $subjectId)->get() : Subject::orderBy('name')->get();

        $rows = [];
        foreach ($students as $s) {
            $per = [];
            foreach ($subjects as $sub) {
                $per[$sub->id] = $finals[$s->id][$sub->id] ?? null;
            }
            $vals = array_filter(array_map(fn ($f) => $f['final'] ?? null, $per), fn ($v) => $v !== null);
            $rows[] = ['student' => $s, 'per' => $per, 'avg' => $vals ? round(array_sum($vals) / count($vals), 2) : null];
        }

        // peringkat kompetisi (hanya yang punya nilai)
        $sorted = collect($rows)->filter(fn ($r) => $r['avg'] !== null)->sortByDesc('avg')->values();
        $rank = [];
        $prev = null;
        $r = 0;
        foreach ($sorted as $i => $row) {
            if ($prev === null || $row['avg'] !== $prev) {
                $r = $i + 1;
            }
            $rank[$row['student']->id] = $r;
            $prev = $row['avg'];
        }
        foreach ($rows as &$row) {
            $row['rank'] = $rank[$row['student']->id] ?? null;
        }
        unset($row);

        $classAvg = [];
        foreach ($subjects as $sub) {
            $v = array_filter(array_map(fn ($row) => $row['per'][$sub->id]['final'] ?? null, $rows), fn ($x) => $x !== null);
            $classAvg[$sub->name] = $v ? round(array_sum($v) / count($v), 2) : null;
        }

        return ['class' => SchoolClass::find($classId), 'subjects' => $subjects, 'rows' => $rows, 'classAvg' => $classAvg, 'subjectId' => $subjectId];
    }

    /** Nilai seorang siswa + grafik perkembangan. Dipakai guru/wali/BK/admin dan siswa (miliknya sendiri). */
    public function siswa(Request $request, ?Student $student = null): View
    {
        $user = $request->user();
        $student ??= $user->student;
        abort_unless($student, 404);
        $this->authorize('view', $student);

        $sem = Semester::where('is_active', true)->firstOrFail();
        $grades = Grade::where('student_id', $student->id)->whereHas('component', fn ($q) => $q->where('semester_id', $sem->id))
            ->with('component.subject')->get();
        $finals = GradeCalculator::finalsFromGrades($grades);
        $subjects = Subject::whereIn('id', $grades->pluck('component.subject_id')->unique())->orderBy('name')->get();

        $timeline = $grades->sortBy(fn ($g) => ($g->component->date?->format('Y-m-d') ?? '0').$g->component->id)->values()
            ->map(fn ($g) => ['label' => ($g->component->date?->format('d/m') ?? '-').' '.$g->component->subject->code, 'score' => (float) $g->score]);

        return view('nilai.siswa', ['student' => $student, 'subjects' => $subjects, 'finals' => $finals[$student->id] ?? [], 'timeline' => $timeline, 'sem' => $sem, 'grades' => $grades]);
    }
}
