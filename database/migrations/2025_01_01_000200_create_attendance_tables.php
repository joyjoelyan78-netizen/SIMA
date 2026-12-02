<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kehadiran guru di sekolah (GPS + kamera)
        Schema::create('teacher_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->foreignId('teaching_schedule_id')->constrained('teaching_schedules');
            $t->date('date');
            $t->dateTime('checked_in_at');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->decimal('gps_accuracy_m', 8, 2)->nullable();
            $t->decimal('distance_m', 10, 2);
            $t->string('photo_path');
            $t->enum('status', ['hadir', 'terlambat', 'izin', 'sakit', 'alfa'])->default('hadir');
            $t->unsignedSmallInteger('late_minutes')->default(0);
            $t->boolean('is_demo')->default(false);
            $t->timestamps();
            $t->unique(['teacher_id', 'teaching_schedule_id', 'date'], 'uq_teacher_att_schedule_date');
            $t->index('date');
        });

        // Konfirmasi mulai & selesai mengajar (terpisah dari absensi datang)
        Schema::create('teaching_confirmations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teaching_schedule_id')->constrained('teaching_schedules');
            $t->foreignId('teacher_id')->constrained();
            $t->date('date');
            $t->dateTime('started_at')->nullable();
            $t->dateTime('finished_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['teaching_schedule_id', 'date'], 'uq_confirm_schedule_date');
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->enum('type', ['izin', 'sakit']);
            $t->date('start_date');
            $t->date('end_date');
            $t->text('reason');
            $t->string('attachment_path')->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->index(['teacher_id', 'status']);
        });

        // Absensi siswa diinput oleh guru
        Schema::create('student_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teaching_schedule_id')->constrained('teaching_schedules');
            $t->foreignId('student_id')->constrained();
            $t->date('date');
            $t->enum('status', ['hadir', 'sakit', 'izin', 'alfa']);
            $t->boolean('is_late')->default(false);
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->dateTime('recorded_at');
            $t->timestamps();
            $t->unique(['teaching_schedule_id', 'student_id', 'date'], 'uq_student_att');
            $t->index(['student_id', 'date']);
            $t->index('date');
        });

        Schema::create('student_attendance_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_attendance_id')->constrained('student_attendances')->cascadeOnDelete();
            $t->string('old_status', 20)->nullable();
            $t->string('new_status', 20);
            $t->foreignId('changed_by')->constrained('users');
            $t->dateTime('changed_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['student_attendance_changes','student_attendances','leave_requests','teaching_confirmations','teacher_attendances'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
