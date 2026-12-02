<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'admin' => 'Admin Sekolah',
            'guru' => 'Guru',
            'siswa' => 'Siswa',
            'wali_kelas' => 'Wali Kelas',
            'guru_bk' => 'Guru BK',
        ] as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }
    }
}
