<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BehaviorScore extends Model
{
    protected $table = 'behavior_scores';

    protected $fillable = ['student_id', 'semester_id', 'score', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'score' => 'float',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
