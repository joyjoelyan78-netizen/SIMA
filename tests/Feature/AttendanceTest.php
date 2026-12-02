<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_take_attendance_for_another_teachers_schedule(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $schedule = TeachingSchedule::with('teacher')->firstOrFail();
        $other = User::whereHas('teacher', fn ($q) => $q->where('is_bk', false)->where('id', '!=', $schedule->teacher_id))->firstOrFail();

        $this->actingAs($other)->get(route('absensi-siswa.form', $schedule))->assertForbidden();
    }

    public function test_attendance_is_saved_once_per_student_per_schedule_date(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $sem = \App\Models\Semester::where('is_active', true)->firstOrFail();
        $schedule = TeachingSchedule::where('semester_id', $sem->id)->with('teacher.user')->firstOrFail();
        $date = now()->startOfWeek()->addDays($schedule->day_of_week - 1);
        if ($date->isFuture() || $date->lt($sem->start_date)) {
            $this->markTestSkipped('Tanggal jadwal belum/di luar semester pada waktu pengujian.');
        }
        StudentAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $date)->delete();
        $ids = \App\Models\ClassMembership::where('class_id', $schedule->class_id)->pluck('student_id');
        $payload = ['date' => $date->toDateString(), 'status' => $ids->mapWithKeys(fn ($id) => [$id => 'hadir'])->all()];

        $this->actingAs($schedule->teacher->user)->post(route('absensi-siswa.store', $schedule), $payload)->assertRedirect();
        $this->actingAs($schedule->teacher->user)->post(route('absensi-siswa.store', $schedule), $payload)->assertRedirect();

        $this->assertSame($ids->count(), StudentAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $date)->count());
    }

    public function test_teacher_attendance_rejects_location_outside_radius(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $schedule = TeachingSchedule::where('day_of_week', now()->dayOfWeekIso)->with('teacher.user')->first();
        if (! $schedule) {
            $this->markTestSkipped('Tidak ada jadwal pada hari pengujian (hari Minggu).');
        }
        \App\Models\TeacherAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', today())->delete();
        $jpeg = 'data:image/jpeg;base64,'.base64_encode(file_get_contents(__DIR__.'/../fixtures/pixel.jpg'));

        $this->actingAs($schedule->teacher->user)->post(route('absensi-guru.store', $schedule), [
            'latitude' => -6.0, 'longitude' => 107.5, 'accuracy' => 10, 'photo' => $jpeg,
        ])->assertSessionHas('error');
        $this->assertSame(0, \App\Models\TeacherAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', today())->count());
    }
}
