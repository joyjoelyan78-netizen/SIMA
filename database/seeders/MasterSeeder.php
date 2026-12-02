<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AchievementType;
use App\Models\GradeWeight;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public const SUBJECTS = [
        ['MTK', 'Matematika', 75], ['BIN', 'Bahasa Indonesia', 75], ['BIG', 'Bahasa Inggris', 75],
        ['PPK', 'Pendidikan Pancasila', 75], ['PJK', 'PJOK', 75], ['PDP', 'Pemrograman Dasar', 75],
        ['BDT', 'Basis Data', 75], ['PWB', 'Pemrograman Web dan Perangkat Bergerak', 75],
        ['SKO', 'Sistem Komputer', 75], ['DGF', 'Dasar Desain Grafis', 75],
    ];

    public function run(): void
    {
        if (! SchoolSetting::query()->exists()) {
            SchoolSetting::create([
                'school_name' => 'SMK Demo SIMA', 'npsn' => '00000000',
                'address' => 'Jl. Pendidikan No. 1 (DATA DEMO — ubah di menu Pengaturan)', 'phone' => '021-0000000',
                // Koordinat DEMO. Ganti dengan koordinat sekolah Anda di menu Pengaturan Sekolah.
                'latitude' => -6.2441000, 'longitude' => 106.9925000,
                'attendance_radius_m' => 150, 'max_gps_accuracy_m' => 100,
                'late_tolerance_min' => 15, 'student_edit_window_hours' => 24,
            ]);
        }

        $ay = AcademicYear::updateOrCreate(['name' => '2026/2027'], ['start_date' => '2026-07-13', 'end_date' => '2027-06-19', 'is_active' => true]);
        AcademicYear::where('id', '!=', $ay->id)->update(['is_active' => false]);
        $ganjil = Semester::updateOrCreate(['academic_year_id' => $ay->id, 'name' => 'Ganjil'], ['start_date' => '2026-07-13', 'end_date' => '2026-12-19', 'is_active' => true]);
        Semester::updateOrCreate(['academic_year_id' => $ay->id, 'name' => 'Genap'], ['start_date' => '2027-01-04', 'end_date' => '2027-06-19', 'is_active' => false]);
        Semester::where('id', '!=', $ganjil->id)->update(['is_active' => false]);

        $major = Major::updateOrCreate(['code' => 'RPL'], ['name' => 'Rekayasa Perangkat Lunak']);
        foreach ([['X RPL 1', 10], ['X RPL 2', 10], ['XI RPL 1', 11], ['XI RPL 2', 11], ['XII RPL 1', 12], ['XII RPL 2', 12]] as [$n, $g]) {
            SchoolClass::updateOrCreate(['name' => $n], ['major_id' => $major->id, 'grade_level' => $g]);
        }

        foreach (self::SUBJECTS as [$code, $name, $kkm]) {
            Subject::updateOrCreate(['code' => $code], ['name' => $name, 'kkm' => $kkm]);
        }

        foreach (['tugas' => 20, 'kuis' => 10, 'ulangan_harian' => 20, 'uts' => 25, 'uas' => 25] as $type => $w) {
            GradeWeight::updateOrCreate(['type' => $type], ['weight' => $w]);
        }

        foreach ([['Terlambat masuk sekolah', 'ringan', 5], ['Tidak memakai atribut lengkap', 'ringan', 5], ['Tidak mengerjakan tugas berulang', 'ringan', 10],
            ['Membolos pelajaran', 'sedang', 15], ['Membawa HP saat ujian', 'sedang', 20], ['Berkelahi', 'berat', 40], ['Merusak fasilitas sekolah', 'berat', 30]] as [$n, $c, $p]) {
            ViolationType::updateOrCreate(['name' => $n], ['category' => $c, 'points' => $p]);
        }

        foreach ([['Juara lomba akademik', 30], ['Juara lomba olahraga', 25], ['Juara lomba seni', 20], ['Peserta lomba kompetensi (LKS)', 15], ['Penghargaan kegiatan sosial', 10]] as [$n, $p]) {
            AchievementType::updateOrCreate(['name' => $n], ['default_points' => $p]);
        }
    }
}
