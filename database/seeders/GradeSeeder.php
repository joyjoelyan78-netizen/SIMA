<?php

namespace Database\Seeders;

use App\Models\ClassMembership;
use App\Models\GradeComponent;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GradeSeeder extends Seeder
{
    public const COMPONENTS = [
        ['tugas', 'Tugas 1', '2026-08-14'], ['kuis', 'Kuis 1', '2026-09-04'], ['tugas', 'Tugas 2', '2026-09-18'],
        ['ulangan_harian', 'Ulangan Harian 1', '2026-10-02'], ['uts', 'UTS', '2026-10-20'], ['tugas', 'Tugas 3', '2026-11-13'],
    ];

    public function run(): void
    {
        mt_srand(112601);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $subjects = Subject::orderBy('id')->get()->values();
        $teachers = Teacher::where('is_bk', false)->with('user')->orderBy('id')->get()->values();
        $studentIdx = Student::orderBy('id')->pluck('id')->flip()->all(); // student_id => urutan
        $members = ClassMembership::where('academic_year_id', $sem->academic_year_id)->get()->groupBy('class_id');
        $declining = [7, 19, 33, 58];
        $now = now();
        $batch = [];

        foreach ($members as $classId => $ms) {
            foreach ($subjects as $si => $subject) {
                $teacher = $teachers[$si];
                foreach (self::COMPONENTS as [$type, $name, $date]) {
                    $comp = GradeComponent::updateOrCreate(
                        ['teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'class_id' => $classId, 'semester_id' => $sem->id, 'type' => $type, 'name' => $name],
                        ['date' => $date]
                    );
                    foreach ($ms as $m) {
                        $idx = $studentIdx[$m->student_id];
                        // sebagian siswa belum mengumpulkan tugas -> tidak ada baris nilai (bukan nilai 0)
                        if ($type === 'tugas' && $name === 'Tugas 3' && $idx % 11 === 3) {
                            continue;
                        }
                        if ($type === 'tugas' && $name === 'Tugas 2' && $idx % 23 === 5) {
                            continue;
                        }
                        $base = 62 + (($idx * 37) % 31);
                        if (in_array($idx, $declining, true) && $date >= '2026-10-01') {
                            $base -= 14;
                        }
                        $score = max(60, min(98, $base + mt_rand(-5, 5)));
                        $batch[] = [
                            'grade_component_id' => $comp->id, 'student_id' => $m->student_id, 'score' => $score,
                            'input_by' => $teacher->user_id, 'created_at' => $now, 'updated_at' => $now,
                        ];
                    }
                }
            }
        }
        foreach (array_chunk($batch, 1000) as $chunk) {
            DB::table('grades')->insertOrIgnore($chunk); // unique (komponen, siswa) mencegah duplikat saat seeder diulang
        }
    }
}
