<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\BehaviorScore;
use App\Models\ClassMembership;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Services\ActivityLogger;
use App\Services\GradeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WaliController extends Controller
{
    private function studentsOf(array $classIds)
    {
        $ay = AcademicYear::active();
        $ids = ClassMembership::whereIn('class_id', $classIds)->where('academic_year_id', $ay?->id)->pluck('student_id');

        return Student::whereIn('id', $ids)->orderBy('name')->get();
    }

    public function kelas(Request $request): View
    {
        $user = $request->user();
        $classIds = $user->homeroomClassIds();
        abort_if(! $classIds, 403, 'Anda belum ditugaskan sebagai wali kelas.');
        $sem = Semester::where('is_active', true)->firstOrFail();
        $students = $this->studentsOf($classIds);
        $ids = $students->pluck('id');

        $att = DB::table('student_attendances')->whereIn('student_id', $ids)->whereBetween('date', [$sem->start_date->toDateString(), $sem->end_date->toDateString()])
            ->selectRaw("student_id, COUNT(*) as total, SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN status='alfa' THEN 1 ELSE 0 END) as alfa")->groupBy('student_id')->get()->keyBy('student_id');
        $grades = Grade::whereIn('student_id', $ids)->whereHas('component', fn ($q) => $q->where('semester_id', $sem->id))->with('component:id,subject_id')->get();
        $finals = GradeCalculator::finalsFromGrades($grades);
        $viol = StudentViolation::where('semester_id', $sem->id)->whereIn('student_id', $ids)->selectRaw('student_id, SUM(points) as pts')->groupBy('student_id')->pluck('pts', 'student_id');

        $rows = $students->map(function ($s) use ($att, $finals, $viol) {
            $a = $att[$s->id] ?? null;
            $f = collect($finals[$s->id] ?? [])->pluck('final')->filter();

            return (object) ['student' => $s, 'attPct' => $a && $a->total ? round($a->hadir / $a->total * 100, 1) : null, 'alfa' => $a->alfa ?? 0,
                'avg' => $f->count() ? round($f->avg(), 1) : null, 'viol' => (int) ($viol[$s->id] ?? 0)];
        });

        return view('wali-kelas.kelas', ['rows' => $rows, 'classes' => SchoolClass::whereIn('id', $classIds)->get(), 'sem' => $sem]);
    }

    public function perilaku(Request $request): View
    {
        $classIds = $request->user()->homeroomClassIds();
        abort_if(! $classIds, 403, 'Anda belum ditugaskan sebagai wali kelas.');
        $sem = Semester::where('is_active', true)->firstOrFail();
        $students = $this->studentsOf($classIds);
        $scores = BehaviorScore::where('semester_id', $sem->id)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');

        return view('wali-kelas.perilaku', compact('students', 'scores', 'sem'));
    }

    public function perilakuSimpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        $classIds = $user->homeroomClassIds();
        abort_if(! $classIds, 403);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $data = $request->validate(['score' => ['required', 'array'], 'score.*' => ['nullable', 'numeric', 'between:0,100'], 'note' => ['nullable', 'array'], 'note.*' => ['nullable', 'string', 'max:255']]);
        $allowed = $this->studentsOf($classIds)->pluck('id')->all();
        if (array_diff(array_map('intval', array_keys($data['score'])), $allowed)) {
            throw ValidationException::withMessages(['score' => 'Terdapat siswa di luar kelas perwalian Anda.']);
        }
        DB::transaction(function () use ($data, $sem, $user) {
            foreach ($data['score'] as $sid => $val) {
                if ($val === null || $val === '') {
                    BehaviorScore::where('student_id', $sid)->where('semester_id', $sem->id)->delete();

                    continue;
                }
                BehaviorScore::updateOrCreate(['student_id' => $sid, 'semester_id' => $sem->id], ['score' => $val, 'note' => $data['note'][$sid] ?? null, 'recorded_by' => $user->id]);
            }
            ActivityLogger::log('input_nilai', 'perilaku', 'Penilaian perilaku semester '.$sem->label);
        });

        return back()->with('success', 'Nilai perilaku disimpan.');
    }
}
