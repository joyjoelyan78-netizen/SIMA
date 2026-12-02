<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_weights', function (Blueprint $t) {
            $t->id();
            $t->enum('type', ['tugas', 'kuis', 'ulangan_harian', 'uts', 'uas'])->unique();
            $t->decimal('weight', 5, 2);           // persen, total harus 100
            $t->timestamps();
        });

        Schema::create('grade_components', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->foreignId('subject_id')->constrained();
            $t->foreignId('class_id')->constrained('classes');
            $t->foreignId('semester_id')->constrained();
            $t->enum('type', ['tugas', 'kuis', 'ulangan_harian', 'uts', 'uas']);
            $t->string('name');
            $t->date('date')->nullable();
            $t->timestamps();
            $t->unique(['teacher_id', 'subject_id', 'class_id', 'semester_id', 'type', 'name'], 'uq_grade_component');
        });

        Schema::create('grades', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grade_component_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained();
            $t->decimal('score', 5, 2);
            $t->foreignId('input_by')->constrained('users');
            $t->timestamps();
            $t->unique(['grade_component_id', 'student_id']);
            $t->index('student_id');
        });

        Schema::create('achievement_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedSmallInteger('default_points')->default(10);
            $t->timestamps();
        });

        Schema::create('achievements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained();
            $t->foreignId('achievement_type_id')->constrained('achievement_types');
            $t->foreignId('semester_id')->constrained();
            $t->enum('level', ['sekolah', 'kecamatan', 'kabupaten', 'provinsi', 'nasional', 'internasional']);
            $t->string('title');
            $t->date('date');
            $t->unsignedSmallInteger('points');
            $t->text('description')->nullable();
            $t->string('evidence_path')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['student_id', 'semester_id']);
        });

        Schema::create('violation_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->enum('category', ['ringan', 'sedang', 'berat']);
            $t->unsignedSmallInteger('points');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('student_violations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained();
            $t->foreignId('violation_type_id')->constrained('violation_types');
            $t->foreignId('semester_id')->constrained();
            $t->date('date');
            $t->unsignedSmallInteger('points');    // snapshot bobot saat dicatat
            $t->text('description')->nullable();
            $t->string('evidence_path')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['student_id', 'semester_id']);
        });

        Schema::create('behavior_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained();
            $t->foreignId('semester_id')->constrained();
            $t->decimal('score', 5, 2);            // 0-100 dari wali kelas
            $t->text('note')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
            $t->unique(['student_id', 'semester_id']);
        });

        Schema::create('counseling_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained();
            $t->foreignId('counselor_id')->constrained('teachers');
            $t->foreignId('semester_id')->constrained();
            $t->date('date');
            $t->string('issue_type', 80);
            $t->text('summary');
            $t->text('follow_up')->nullable();
            $t->text('recommendation')->nullable();
            $t->text('confidential_notes')->nullable();
            $t->enum('status', ['baru', 'proses', 'selesai'])->default('baru');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['student_id', 'status']);
        });

        Schema::create('teacher_evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained();
            $t->foreignId('semester_id')->constrained();
            $t->decimal('performance_score', 5, 2);       // penilaian kinerja 0-100
            $t->decimal('admin_completeness', 5, 2);      // kelengkapan administrasi 0-100
            $t->text('notes')->nullable();
            $t->foreignId('evaluator_id')->constrained('users');
            $t->timestamps();
            $t->unique(['teacher_id', 'semester_id']);
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40);
            $t->string('module', 60);
            $t->text('description')->nullable();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['module', 'action']);
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['activity_logs','teacher_evaluations','counseling_records','behavior_scores','student_violations','violation_types','achievements','achievement_types','grades','grade_components','grade_weights'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
