<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherEvaluation extends Model
{
    protected $table = 'teacher_evaluations';

    protected $fillable = ['teacher_id', 'semester_id', 'performance_score', 'admin_completeness', 'notes', 'evaluator_id'];

    protected function casts(): array
    {
        return [
            'performance_score' => 'float',
            'admin_completeness' => 'float',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
