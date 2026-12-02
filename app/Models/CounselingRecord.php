<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CounselingRecord extends Model
{
    use SoftDeletes;

    protected $table = 'counseling_records';

    protected $fillable = ['student_id', 'counselor_id', 'semester_id', 'date', 'issue_type', 'summary', 'follow_up', 'recommendation', 'confidential_notes', 'status'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'counselor_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
