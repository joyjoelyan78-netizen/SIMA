<?php

namespace Database\Seeders;

use App\Models\ClassMembership;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingSchedule;
use App\Services\GeoService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(112602);
        $sem = Semester::where('is_active', true)->firstOrFail();
        $school = SchoolSetting::current();
        $end = Carbon::today()->min($sem->end_date->copy());
        $start = $end->copy()->subDays(55)->max($sem->start_date->copy());
        if ($start->gt($end)) {
            return;
        }

        $studentIdx = Student::orderBy('id')->pluck('id')->flip()->all();
        $members = ClassMembership::where('academic_year_id', $sem->academic_year_id)->get()->groupBy('class_id');
        $schedules = TeachingSchedule::where('semester_id', $sem->id)->with('teacher')->get();
        $problem = [3, 12, 27, 41, 66, 88];   // banyak alfa/sakit/izin
        $lateHeavy = [9, 50];                 // sering terlambat
        $now = now();

        $sBatch = [];
        $tBatch = [];
        $cBatch = [];
        $teacherNumber = $schedules->pluck('teacher_id')->unique()->sort()->values()->flip()->all();

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if ($d->dayOfWeekIso > 6) {
                continue;
            }
            foreach ($schedules->where('day_of_week', $d->dayOfWeekIso) as $sch) {
                $date = $d->toDateString();
                $tn = $teacherNumber[$sch->teacher_id] + 1; // 1..10

                // ---- absensi guru (DEMO)
                $r = mt_rand(1, 1000) / 10;
                $lateProb = in_array($tn, [3, 7], true) ? 30 : 6;
                $status = match (true) {
                    $r <= 2 => 'alfa',
                    $r <= 4 => 'sakit',
                    $r <= 6 => 'izin',
                    $r <= 6 + $lateProb => 'terlambat',
                    default => 'hadir',
                };
                $startAt = Carbon::parse($date.' '.$sch->start_time);
                if (in_array($status, ['hadir', 'terlambat'], true)) {
                    $lateMin = $status === 'terlambat' ? mt_rand(16, 40) : 0;
                    $checkIn = $status === 'terlambat' ? $startAt->copy()->addMinutes($lateMin) : $startAt->copy()->subMinutes(mt_rand(2, 25));
                    $lat = (float) $school->latitude + mt_rand(-300, 300) / 1000000;
                    $lng = (float) $school->longitude + mt_rand(-300, 300) / 1000000;
                    $tBatch[] = [
                        'teacher_id' => $sch->teacher_id, 'teaching_schedule_id' => $sch->id, 'date' => $date,
                        'checked_in_at' => $checkIn, 'latitude' => $lat, 'longitude' => $lng,
                        'gps_accuracy_m' => mt_rand(5, 40), 'distance_m' => round(GeoService::haversine($lat, $lng, (float) $school->latitude, (float) $school->longitude), 2),
                        'photo_path' => 'demo/DEMO.svg', 'status' => $status, 'late_minutes' => $lateMin, 'is_demo' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                    // konfirmasi mulai/selesai mengajar (terpisah dari absensi datang)
                    $okProb = in_array($tn, [4, 9], true) ? 60 : 95;
                    if (mt_rand(1, 100) <= $okProb) {
                        $cBatch[] = [
                            'teaching_schedule_id' => $sch->id, 'teacher_id' => $sch->teacher_id, 'date' => $date,
                            'started_at' => $startAt->copy()->addMinutes($lateMin + mt_rand(0, 5)), 'finished_at' => Carbon::parse($date.' '.$sch->end_time),
                            'notes' => 'DEMO', 'created_at' => $now, 'updated_at' => $now,
                        ];
                    } elseif (mt_rand(0, 1)) {
                        $cBatch[] = [
                            'teaching_schedule_id' => $sch->id, 'teacher_id' => $sch->teacher_id, 'date' => $date,
                            'started_at' => $startAt->copy()->addMinutes($lateMin), 'finished_at' => null,
                            'notes' => 'DEMO — belum konfirmasi selesai', 'created_at' => $now, 'updated_at' => $now,
                        ];
                    }
                } else {
                    $tBatch[] = [
                        'teacher_id' => $sch->teacher_id, 'teaching_schedule_id' => $sch->id, 'date' => $date,
                        'checked_in_at' => $startAt, 'latitude' => $school->latitude, 'longitude' => $school->longitude,
                        'gps_accuracy_m' => null, 'distance_m' => 0, 'photo_path' => 'demo/DEMO.svg', 'status' => $status,
                        'late_minutes' => 0, 'is_demo' => 1, 'created_at' => $now, 'updated_at' => $now,
                    ];
                }

                // ---- absensi siswa (diinput guru)
                foreach ($members[$sch->class_id] ?? [] as $m) {
                    $idx = $studentIdx[$m->student_id];
                    $x = mt_rand(1, 1000) / 10;
                    if (in_array($idx, $problem, true)) {
                        $st = $x <= 20 ? 'alfa' : ($x <= 26 ? 'sakit' : ($x <= 32 ? 'izin' : 'hadir'));
                    } else {
                        $st = $x <= 2 ? 'alfa' : ($x <= 4 ? 'sakit' : ($x <= 6 ? 'izin' : 'hadir'));
                    }
                    $late = $st === 'hadir' && mt_rand(1, 100) <= (in_array($idx, $lateHeavy, true) ? 30 : 4);
                    $sBatch[] = [
                        'teaching_schedule_id' => $sch->id, 'student_id' => $m->student_id, 'date' => $date, 'status' => $st,
                        'is_late' => $late ? 1 : 0, 'note' => null, 'recorded_by' => $sch->teacher->user_id,
                        'recorded_at' => $startAt->copy()->addMinutes(10), 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
            // flush per hari agar memori terkendali
            $this->flush($tBatch, $cBatch, $sBatch);
            $tBatch = $cBatch = $sBatch = [];
        }
    }

    private function flush(array $t, array $c, array $s): void
    {
        // insertOrIgnore + unique key => seeder aman diulang tanpa duplikat
        foreach (array_chunk($t, 500) as $ch) {
            DB::table('teacher_attendances')->insertOrIgnore($ch);
        }
        foreach (array_chunk($c, 500) as $ch) {
            DB::table('teaching_confirmations')->insertOrIgnore($ch);
        }
        foreach (array_chunk($s, 500) as $ch) {
            DB::table('student_attendances')->insertOrIgnore($ch);
        }
    }
}
