<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\HomeroomAssignment;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PeopleSeeder extends Seeder
{
    // Kata sandi demo (dicantumkan di README)
    public const PASSWORDS = ['admin' => 'Admin@12345', 'guru' => 'Guru@12345', 'siswa' => 'Siswa@12345', 'bk' => 'Bk@12345'];

    private const FIRST = ['Ahmad', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Gita', 'Hadi', 'Indah', 'Joko', 'Kiki', 'Lina', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rani', 'Sari', 'Tono', 'Umar', 'Vina', 'Wahyu', 'Yuni', 'Zaki', 'Aisyah', 'Bagas', 'Dian', 'Erlangga', 'Farah', 'Galih'];
    private const LAST = ['Pratama', 'Santoso', 'Wijaya', 'Lestari', 'Hidayat', 'Saputra', 'Kusuma', 'Rahayu', 'Nugroho', 'Permana', 'Setiawan', 'Maulana', 'Utami', 'Firmansyah', 'Anggraini'];

    private const TEACHERS = [
        'Drs. Hendra Wijaya', 'Sri Wahyuni, S.Pd', 'Agus Salim, S.Pd', 'Rina Marlina, S.Pd', 'Bambang Susilo, S.Kom',
        'Dewi Anggraini, S.Pd', 'Taufik Hidayat, S.Kom', 'Lilis Suryani, S.Pd', 'Rudi Hartono, S.T', 'Nur Aini, S.Sn',
    ];

    public function run(): void
    {
        $pw = array_map(fn ($p) => Hash::make($p), self::PASSWORDS);
        $roles = Role::pluck('id', 'name');
        $ay = AcademicYear::where('is_active', true)->firstOrFail();

        // Admin
        User::updateOrCreate(['username' => 'admin'], [
            'name' => 'Administrator SIMA', 'email' => 'admin@sima.test', 'password' => $pw['admin'],
            'role_id' => $roles['admin'], 'is_active' => true,
        ]);

        // 10 guru (5 pertama menjadi wali kelas) + 2 guru BK
        $teachers = [];
        foreach (self::TEACHERS as $i => $name) {
            $n = $i + 1;
            $u = User::updateOrCreate(['username' => sprintf('guru%02d', $n)], [
                'name' => $name, 'email' => sprintf('guru%02d@sima.test', $n), 'password' => $pw['guru'],
                'role_id' => $n <= 5 ? $roles['wali_kelas'] : $roles['guru'], 'is_active' => true,
            ]);
            $teachers[$n] = Teacher::updateOrCreate(['user_id' => $u->id], [
                'nip' => sprintf('1980010120100%03d', $n), 'name' => $name, 'gender' => in_array($n, [2, 4, 6, 8, 10]) ? 'P' : 'L',
                'phone' => '0812000000'.sprintf('%02d', $n), 'address' => 'Alamat demo', 'is_bk' => false,
            ]);
        }
        foreach ([1 => 'Ratna Dewi, S.Psi', 2 => 'Imam Syafii, S.Pd.I'] as $n => $name) {
            $u = User::updateOrCreate(['username' => sprintf('bk%02d', $n)], [
                'name' => $name, 'email' => sprintf('bk%02d@sima.test', $n), 'password' => $pw['bk'],
                'role_id' => $roles['guru_bk'], 'is_active' => true,
            ]);
            Teacher::updateOrCreate(['user_id' => $u->id], [
                'nip' => sprintf('1985050120150%03d', $n), 'name' => $name, 'gender' => $n === 1 ? 'P' : 'L',
                'phone' => '0813000000'.sprintf('%02d', $n), 'address' => 'Alamat demo', 'is_bk' => true,
            ]);
        }

        // Wali kelas: guru 1-5 untuk 5 kelas pertama (XII RPL 2 belum memiliki wali kelas)
        $classes = SchoolClass::orderBy('id')->get()->values();
        foreach ($classes->take(5) as $i => $class) {
            HomeroomAssignment::updateOrCreate(
                ['class_id' => $class->id, 'academic_year_id' => $ay->id],
                ['teacher_id' => $teachers[$i + 1]->id]
            );
        }

        // 100 siswa: 17,17,17,17,16,16
        $sizes = [17, 17, 17, 17, 16, 16];
        $idx = 0;
        foreach ($classes as $ci => $class) {
            for ($k = 0; $k < $sizes[$ci]; $k++, $idx++) {
                $nis = sprintf('2026%04d', $idx + 1);
                $name = self::FIRST[$idx % count(self::FIRST)].' '.self::LAST[intdiv($idx, 2) % count(self::LAST)];
                $u = User::updateOrCreate(['username' => $nis], [
                    'name' => $name, 'email' => null, 'password' => $pw['siswa'], 'role_id' => $roles['siswa'], 'is_active' => true,
                ]);
                $student = Student::updateOrCreate(['user_id' => $u->id], [
                    'nis' => $nis, 'nisn' => sprintf('00%08d', $idx + 1), 'name' => $name,
                    'gender' => $idx % 2 === 0 ? 'L' : 'P', 'birth_date' => (2008 - ($class->grade_level - 10) * 1).'-'.sprintf('%02d', ($idx % 12) + 1).'-'.sprintf('%02d', ($idx % 27) + 1),
                    'parent_name' => 'Orang Tua '.$name, 'parent_phone' => '0857'.sprintf('%08d', $idx + 1), 'address' => 'Alamat demo',
                ]);
                ClassMembership::updateOrCreate(
                    ['student_id' => $student->id, 'academic_year_id' => $ay->id],
                    ['class_id' => $class->id]
                );
            }
        }
    }
}
