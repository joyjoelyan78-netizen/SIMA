<?php

namespace Database\Seeders;

use App\Models\Semester;
use App\Models\SpkCriterion;
use App\Models\SpkPeriod;
use App\Models\SpkScheme;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpkSeeder extends Seeder
{
    public function run(): void
    {
        $sem = Semester::where('is_active', true)->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $schemes = [
            'best_student' => ['Pemilihan Siswa Terbaik', 'student', 'admin', 'Rekomendasi siswa terbaik semester.', [
                ['academic', 'Nilai akademik', 0.30, 'Rata-rata nilai akhir seluruh mapel (0–100).'],
                ['attendance', 'Kehadiran', 0.25, 'Persentase hadir dari seluruh pertemuan (0–100).'],
                ['discipline', 'Kedisiplinan', 0.20, 'Skor = 100 − total poin pelanggaran semester (minimum 0). Makin tinggi makin baik.'],
                ['achievement', 'Prestasi', 0.15, 'Total poin prestasi semester, maksimum 100.'],
                ['behavior', 'Perilaku', 0.10, 'Penilaian perilaku oleh wali kelas (0–100).'],
            ]],
            'best_teacher' => ['Pemilihan Guru Terbaik', 'teacher', 'admin', 'Rekomendasi guru terbaik semester.', [
                ['attendance', 'Kehadiran', 0.25, 'Hadir + terlambat dibagi seluruh catatan absensi guru (%).'],
                ['punctuality', 'Ketepatan waktu', 0.25, 'Kehadiran tepat waktu dibagi seluruh kehadiran (%).'],
                ['completion', 'Penyelesaian mengajar', 0.25, 'Sesi dikonfirmasi mulai & selesai dibagi seluruh kehadiran (%).'],
                ['admin', 'Kelengkapan administrasi', 0.10, 'Nilai evaluasi kelengkapan administrasi (0–100).'],
                ['performance', 'Penilaian kinerja', 0.15, 'Nilai evaluasi kinerja (0–100).'],
            ]],
            'counseling' => ['Rekomendasi Bimbingan Konseling Siswa', 'student', 'guru_bk', 'Skor risiko 0–100 (tinggi = risiko lebih tinggi) sebagai bahan pertimbangan Guru BK, bukan sanksi otomatis.', [
                ['absence', 'Ketidakhadiran', 0.35, '(alfa + 0,5×(sakit+izin)) / total pertemuan × 100 × 4, maksimum 100.'],
                ['lateness', 'Keterlambatan', 0.20, 'Terlambat / hadir × 100 × 4, maksimum 100.'],
                ['violation', 'Pelanggaran', 0.25, 'Total poin pelanggaran semester, maksimum 100.'],
                ['academic_decline', 'Penurunan akademik', 0.10, '(rata-rata paruh awal − paruh akhir nilai semester) × 10, rentang 0–100.'],
                ['tasks_missing', 'Tugas tidak selesai', 0.10, 'Tugas tanpa nilai / seluruh tugas kelas × 100.'],
            ]],
        ];

        foreach ($schemes as $code => [$name, $subject, $approver, $desc, $criteria]) {
            $scheme = SpkScheme::updateOrCreate(['code' => $code], ['name' => $name, 'subject_type' => $subject, 'approver_role' => $approver, 'description' => $desc]);
            foreach ($criteria as $i => [$ccode, $cname, $w, $note]) {
                SpkCriterion::updateOrCreate(
                    ['spk_scheme_id' => $scheme->id, 'code' => $ccode],
                    ['name' => $cname, 'weight' => $w, 'type' => 'benefit', 'formula_note' => $note, 'sort_order' => $i + 1]
                );
            }
            SpkPeriod::firstOrCreate(
                ['spk_scheme_id' => $scheme->id, 'semester_id' => $sem->id],
                ['name' => $name.' — '.$sem->name.' '.$sem->academicYear->name, 'status' => 'draft', 'created_by' => $admin->id]
            );
        }
    }
}
