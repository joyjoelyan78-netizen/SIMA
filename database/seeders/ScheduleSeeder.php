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
    // 4 blok waktu per hari, Senin-Sabtu.
    public const SLOTS = [
        ['07:00', '08:30'],
        ['08:45', '10:15'],
        ['10:30', '12:00'],
        ['12:45', '14:15'],
    ];

    public function run(): void
    {
        $sem = Semester::where('is_active', true)->firstOrFail();

        $classes = SchoolClass::orderBy('id')->get();
        $subjects = Subject::orderBy('id')->get()->values();

        $teachers = Teacher::where('is_bk', false)
            ->orderBy('id')
            ->get()
            ->values();

        // Pastikan jumlah guru mencukupi.
        if ($teachers->count() < $subjects->count()) {
            throw new \RuntimeException(
                'Jumlah guru non-BK tidak mencukupi untuk semua mata pelajaran.'
            );
        }

        // Penanda jadwal dipisahkan agar tidak terjadi benturan key.
        $busyTeacher = [];
        $busyClassSlot = [];
        $busyClassSubjectDay = [];

        $rows = [];

        foreach ($classes as $ci => $class) {
            foreach ($subjects as $si => $subject) {

                // Guru ke-i mengampu mata pelajaran ke-i.
                $teacher = $teachers[$si];

                for ($session = 0; $session < 2; $session++) {

                    $placed = false;

                    // Posisi awal dibuat berbeda agar jadwal tersebar.
                    $start = ($ci * 5 + $si * 7 + $session * 12) % 24;

                    for ($try = 0; $try < 24 && ! $placed; $try++) {

                        $pos = ($start + $try) % 24;

                        $day = intdiv($pos, 4) + 1;
                        $slot = $pos % 4;

                        // Guru tidak boleh mengajar di dua kelas
                        // pada hari dan slot yang sama.
                        $kT = "{$teacher->id}-{$day}-{$slot}";

                        // Kelas tidak boleh memiliki dua jadwal
                        // pada hari dan slot yang sama.
                        $kC = "{$class->id}-{$day}-{$slot}";

                        // Mata pelajaran yang sama untuk kelas
                        // tersebut harus berada pada hari berbeda.
                        $kD = "{$class->id}-{$subject->id}-{$day}";

                        if (
                            isset($busyTeacher[$kT]) ||
                            isset($busyClassSlot[$kC]) ||
                            isset($busyClassSubjectDay[$kD])
                        ) {
                            continue;
                        }

                        // Tandai ketiga aturan jadwal.
                        $busyTeacher[$kT] = true;
                        $busyClassSlot[$kC] = true;
                        $busyClassSubjectDay[$kD] = true;

                        $rows[] = [
                            $teacher->id,
                            $subject->id,
                            $class->id,
                            $day,
                            self::SLOTS[$slot][0],
                            self::SLOTS[$slot][1],
                        ];

                        $placed = true;
                    }

                    if (! $placed) {
                        throw new \RuntimeException(
                            "Gagal menempatkan jadwal {$class->name} / {$subject->name}"
                        );
                    }
                }
            }
        }

        // Simpan jadwal ke database.
        foreach ($rows as [$t, $s, $c, $d, $st, $en]) {

            TeachingSchedule::updateOrCreate(
                [
                    'teacher_id' => $t,
                    'class_id' => $c,
                    'subject_id' => $s,
                    'semester_id' => $sem->id,
                    'day_of_week' => $d,
                    'start_time' => $st . ':00',
                ],
                [
                    'end_time' => $en . ':00',
                    'room' => 'R-' . sprintf('%02d', $c),
                ]
            );
        }
    }
}
