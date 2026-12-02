<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentAttendance extends Model
{
    protected $table = 'student_attendances';

    protected $fillable = ['teaching_schedule_id', 'student_id', 'date', 'status', 'is_late', 'note', 'recorded_by', 'recorded_at'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_late' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TeachingSchedule::class, 'teaching_schedule_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(StudentAttendanceChange::class);
    }
}
