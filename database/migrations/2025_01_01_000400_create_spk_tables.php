<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_schemes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();        // best_student, best_teacher, counseling
            $t->string('name');
            $t->enum('subject_type', ['student', 'teacher']);
            $t->text('description')->nullable();
            $t->string('approver_role', 40)->default('admin');
            $t->timestamps();
        });

        Schema::create('spk_criteria', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_scheme_id')->constrained('spk_schemes')->cascadeOnDelete();
            $t->string('code', 40);
            $t->string('name');
            $t->decimal('weight', 6, 4);
            $t->enum('type', ['benefit', 'cost'])->default('benefit');
            $t->text('formula_note')->nullable();
            $t->unsignedTinyInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['spk_scheme_id', 'code']);
        });

        Schema::create('spk_periods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_scheme_id')->constrained('spk_schemes');
            $t->foreignId('semester_id')->constrained();
            $t->string('name');
            $t->enum('status', ['draft', 'calculated', 'pending_approval', 'approved', 'rejected'])->default('draft');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->unique(['spk_scheme_id', 'semester_id']);
        });

        Schema::create('spk_alternatives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_period_id')->constrained('spk_periods')->cascadeOnDelete();
            $t->enum('subject_type', ['student', 'teacher']);
            $t->unsignedBigInteger('subject_id');
            $t->string('label');
            $t->timestamps();
            $t->unique(['spk_period_id', 'subject_type', 'subject_id'], 'uq_spk_alt');
        });

        Schema::create('spk_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_period_id')->constrained('spk_periods')->cascadeOnDelete();
            $t->unsignedInteger('run_number');
            $t->foreignId('calculated_by')->constrained('users');
            $t->dateTime('calculated_at');
            $t->enum('status', ['calculated', 'pending_approval', 'approved', 'rejected'])->default('calculated');
            $t->unsignedInteger('complete_count')->default(0);
            $t->unsignedInteger('incomplete_count')->default(0);
            $t->string('tie_policy')->default('Nilai seri diberi peringkat sama (competition ranking: 1,2,2,4).');
            $t->timestamps();
            $t->unique(['spk_period_id', 'run_number']);
        });

        // Snapshot kriteria & bobot saat perhitungan
        Schema::create('spk_run_criteria', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_run_id')->constrained('spk_runs')->cascadeOnDelete();
            $t->unsignedBigInteger('spk_criterion_id')->nullable();
            $t->string('code', 40);
            $t->string('name');
            $t->decimal('weight', 6, 4);
            $t->enum('type', ['benefit', 'cost']);
            $t->unsignedTinyInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['spk_run_id', 'code']);
        });

        // Nilai mentah kriteria per kandidat (hasil konversi dari data database, snapshot per run)
        Schema::create('spk_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_run_id')->constrained('spk_runs')->cascadeOnDelete();
            $t->foreignId('spk_alternative_id')->constrained('spk_alternatives')->cascadeOnDelete();
            $t->foreignId('spk_run_criterion_id')->constrained('spk_run_criteria')->cascadeOnDelete();
            $t->decimal('value', 12, 4)->nullable();   // NULL = data tidak ada (bukan nol)
            $t->string('source_note')->nullable();
            $t->timestamps();
            $t->unique(['spk_run_id', 'spk_alternative_id', 'spk_run_criterion_id'], 'uq_spk_assess');
        });

        Schema::create('spk_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_run_id')->constrained('spk_runs')->cascadeOnDelete();
            $t->foreignId('spk_alternative_id')->constrained('spk_alternatives')->cascadeOnDelete();
            $t->boolean('is_complete')->default(true);
            $t->string('missing_note')->nullable();
            $t->decimal('preference', 10, 6)->nullable();
            $t->unsignedInteger('rank')->nullable();
            $t->boolean('is_tied')->default(false);
            $t->timestamps();
            $t->unique(['spk_run_id', 'spk_alternative_id']);
        });

        Schema::create('spk_result_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_result_id')->constrained('spk_results')->cascadeOnDelete();
            $t->foreignId('spk_run_criterion_id')->constrained('spk_run_criteria')->cascadeOnDelete();
            $t->decimal('raw_value', 12, 4);
            $t->decimal('normalized', 10, 6);
            $t->decimal('weighted', 10, 6);
            $t->timestamps();
            $t->unique(['spk_result_id', 'spk_run_criterion_id'], 'uq_spk_detail');
        });

        Schema::create('spk_approvals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spk_run_id')->constrained('spk_runs')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->enum('decision', ['submitted', 'approved', 'rejected']);
            $t->text('note')->nullable();
            $t->dateTime('decided_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['spk_approvals','spk_result_details','spk_results','spk_assessments','spk_run_criteria','spk_runs','spk_alternatives','spk_periods','spk_criteria','spk_schemes'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
