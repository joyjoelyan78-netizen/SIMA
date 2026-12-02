<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\AchievementType;
use App\Models\BehaviorScore;
use App\Models\ClassMembership;
use App\Models\CounselingRecord;
use App\Models\HomeroomAssignment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\Teacher;
use App\Models\TeacherEvaluation;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class RecordSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(112603);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();
        $students = Student::orderBy('id')->get()->values();
        $teachers = Teacher::where('is_bk', false)->with('user')->orderBy('id')->get()->values();
        $bk = Teacher::where('is_bk', true)->orderBy('id')->get()->values();
        $classOf = ClassMembership::where('academic_year_id', $sem->academic_year_id)->pluck('class_id', 'student_id');
        $homeroomUser = HomeroomAssignment::where('academic_year_id', $sem->academic_year_id)->with('teacher')->get()
            ->mapWithKeys(fn ($h) => [$h->class_id => $h->teacher->user_id]);

        // Prestasi: tiap siswa urutan kelipatan 5 (sebagian dua prestasi)
        $types = AchievementType::orderBy('id')->get()->values();
        $levels = ['sekolah', 'kecamatan', 'kabupaten', 'provinsi', 'nasional'];
        foreach ($students as $i => $s) {
            if ($i % 5 !== 0) {
                continue;
            }
            foreach ($i % 10 === 0 ? [0, 1] : [0] as $k) {
                $t = $types[($i + $k) % $types->count()];
                Achievement::updateOrCreate(
                    ['student_id' => $s->id, 'achievement_type_id' => $t->id, 'semester_id' => $sem->id, 'title' => $t->name.' (DEMO #'.($k + 1).')'],
                    ['level' => $levels[($i + $k) % 5], 'date' => '2026-09-'.sprintf('%02d', 1 + ($i % 27)), 'points' => $t->default_points,
                        'description' => 'Data demo', 'recorded_by' => $admin->id]
                );
            }
        }

        // Pelanggaran: hanya sebagian siswa; sisanya bersih (tanpa pelanggaran)
        $vt = ViolationType::orderBy('id')->get()->values();
        $problem = [3, 12, 27, 41, 66, 88];
        foreach ($students as $i => $s) {
            $count = in_array($i, $problem, true) ? 3 : ($i % 4 === 1 ? 1 + ($i % 2) : 0);
            for ($k = 0; $k < $count; $k++) {
                $type = $vt[($i + $k * 2) % 4]; // dominan ringan/sedang
                $teacher = $teachers[($i + $k) % $teachers->count()];
                StudentViolation::updateOrCreate(
                    ['student_id' => $s->id, 'violation_type_id' => $type->id, 'semester_id' => $sem->id, 'date' => '2026-'.sprintf('%02d', 8 + $k).'-'.sprintf('%02d', 3 + ($i % 24))],
                    ['points' => $type->points, 'description' => 'Data demo', 'recorded_by' => $teacher->user_id]
                );
            }
        }

        // Penilaian perilaku oleh wali kelas; 2 siswa sengaja belum dinilai (demo "data tidak lengkap")
        $skip = [97, 98];
        foreach ($students as $i => $s) {
            if (in_array($i, $skip, true)) {
                continue;
            }
            BehaviorScore::updateOrCreate(
                ['student_id' => $s->id, 'semester_id' => $sem->id],
                ['score' => max(60, min(98, 70 + (($i * 13) % 27) + mt_rand(-3, 3))), 'note' => 'Data demo',
                    'recorded_by' => $homeroomUser[$classOf[$s->id] ?? 0] ?? $admin->id]
            );
        }

        // Konseling
        $issues = ['Kehadiran', 'Kedisiplinan', 'Akademik', 'Hubungan sosial', 'Motivasi belajar'];
        foreach ([3, 12, 27, 41, 66, 88, 9, 50, 7, 19, 33, 58] as $n => $i) {
            $s = $students[$i];
            CounselingRecord::updateOrCreate(
                ['student_id' => $s->id, 'semester_id' => $sem->id, 'issue_type' => $issues[$n % 5]],
                [
                    'counselor_id' => $bk[$n % 2]->id, 'date' => '2026-10-'.sprintf('%02d', 5 + $n),
                    'summary' => 'Konseling demo terkait '.strtolower($issues[$n % 5]).'.', 'follow_up' => 'Pemantauan berkala dua mingguan.',
                    'recommendation' => 'Komunikasi dengan wali kelas dan orang tua.',
                    'confidential_notes' => 'CATATAN RAHASIA DEMO — hanya Guru BK dan Admin.',
                    'status' => ['baru', 'proses', 'selesai'][$n % 3],
                ]
            );
        }

        // Evaluasi guru (kinerja & administrasi)
        foreach ($teachers as $i => $t) {
            TeacherEvaluation::updateOrCreate(
                ['teacher_id' => $t->id, 'semester_id' => $sem->id],
                ['performance_score' => 72 + (($i * 7) % 24), 'admin_completeness' => 65 + (($i * 11) % 31), 'notes' => 'Data demo', 'evaluator_id' => $admin->id]
            );
        }
    }
}
