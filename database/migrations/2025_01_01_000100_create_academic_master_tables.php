<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $t) {
            $t->id();
            $t->string('school_name');
            $t->string('npsn', 20)->nullable();
            $t->text('address')->nullable();
            $t->string('phone', 30)->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('attendance_radius_m')->default(100);
            $t->unsignedInteger('max_gps_accuracy_m')->default(100);
            $t->unsignedSmallInteger('late_tolerance_min')->default(15);
            $t->unsignedSmallInteger('student_edit_window_hours')->default(24);
            $t->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->string('name', 20)->unique();      // 2025/2026
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('semesters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->string('name', 20);                // Ganjil / Genap
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
            $t->unique(['academic_year_id', 'name']);
        });

        Schema::create('majors', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('major_id')->constrained('majors');
            $t->string('name', 40)->unique();      // X RPL 1
            $t->unsignedTinyInteger('grade_level'); // 10,11,12
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->unsignedTinyInteger('kkm')->default(75);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('nip', 30)->unique();
            $t->string('name');
            $t->enum('gender', ['L', 'P']);
            $t->string('phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->boolean('is_bk')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('nis', 20)->unique();
            $t->string('nisn', 20)->nullable()->unique();
            $t->string('name');
            $t->enum('gender', ['L', 'P']);
            $t->date('birth_date')->nullable();
            $t->string('parent_name')->nullable();
            $t->string('parent_phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('class_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained();
            $t->timestamps();
            $t->unique(['student_id', 'academic_year_id']);
        });

        Schema::create('homeroom_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->foreignId('class_id')->constrained('classes');
            $t->foreignId('academic_year_id')->constrained();
            $t->timestamps();
            $t->unique(['class_id', 'academic_year_id']);
            $t->unique(['teacher_id', 'academic_year_id']);
        });

        Schema::create('teaching_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->foreignId('subject_id')->constrained();
            $t->foreignId('class_id')->constrained('classes');
            $t->foreignId('semester_id')->constrained();
            $t->unsignedTinyInteger('day_of_week'); // 1=Senin ... 6=Sabtu
            $t->time('start_time');
            $t->time('end_time');
            $t->string('room', 30)->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['teacher_id', 'day_of_week']);
            $t->index(['class_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        foreach (['teaching_schedules','homeroom_assignments','class_memberships','students','teachers','subjects','classes','majors','semesters','academic_years','school_settings'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
