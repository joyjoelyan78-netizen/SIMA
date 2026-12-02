<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingSchedule;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    // 4 blok waktu per hari (masing-masing 2 jam pelajaran), Senin–Sabtu
    public const SLOTS = [['07:00', '08:30'], ['08:45', '10:15'], ['10:30', '12:00'], ['12:45', '14:15']];

    public function run(): void
    {
        $sem = Semester::where('is_active', true)->firstOrFail();
        $classes = SchoolClass::orderBy('id')->get();
        $subjects = Subject::orderBy('id')->get()->values();
        $teachers = Teacher::where('is_bk', false)->orderBy('id')->get()->values(); // guru ke-i mengampu mapel ke-i

        $busyTeacher = [];
        $busyClass = [];
        $rows = [];
        foreach ($classes as $ci => $class) {
            foreach ($subjects as $si => $subject) {
                $teacher = $teachers[$si];
                for ($session = 0; $session < 2; $session++) {
                    $placed = false;
                    // mulai dari posisi berbeda per kelas/mapel agar sebaran merata
                    $start = ($ci * 5 + $si * 7 + $session * 12) % 24;
                    for ($try = 0; $try < 24 && ! $placed; $try++) {
                        $pos = ($start + $try) % 24;
                        $day = intdiv($pos, 4) + 1;
                        $slot = $pos % 4;
                        $kT = "{$teacher->id}-{$day}-{$slot}";
                        $kC = "{$class->id}-{$day}-{$slot}";
                        // sesi kedua mapel yang sama tidak di hari yang sama
                        $kD = "{$class->id}-{$subject->id}-{$day}";
                        if (isset($busyTeacher[$kT]) || isset($busyClass[$kC]) || isset($busyClass[$kD])) {
                            continue;
                        }
                        $busyTeacher[$kT] = $busyClass[$kC] = $busyClass[$kD] = true;
                        $rows[] = [$teacher->id, $subject->id, $class->id, $day, self::SLOTS[$slot][0], self::SLOTS[$slot][1]];
                        $placed = true;
                    }
                    if (! $placed) {
                        throw new \RuntimeException("Gagal menempatkan jadwal {$class->name} / {$subject->name}");
                    }
                }
            }
        }

        foreach ($rows as [$t, $s, $c, $d, $st, $en]) {
            TeachingSchedule::updateOrCreate(
                ['teacher_id' => $t, 'class_id' => $c, 'subject_id' => $s, 'semester_id' => $sem->id, 'day_of_week' => $d, 'start_time' => $st.':00'],
                ['end_time' => $en.':00', 'room' => 'R-'.sprintf('%02d', $c)]
            );
        }
    }
}
