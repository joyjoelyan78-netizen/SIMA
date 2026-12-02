<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Urutan penting: setiap seeder bergantung pada data seeder sebelumnya. Aman dijalankan berulang. */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            MasterSeeder::class,
            PeopleSeeder::class,
            ScheduleSeeder::class,
            GradeSeeder::class,
            AttendanceSeeder::class,
            RecordSeeder::class,
            SpkSeeder::class,
        ]);
    }
}
