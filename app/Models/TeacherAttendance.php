<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAttendance extends Model
{
    protected $table = 'teacher_attendances';

    protected $fillable = [
        'teacher_id',
        'teaching_schedule_id',
        'date',
        'checked_in_at',
        'latitude',
        'longitude',
        'gps_accuracy_m',
        'distance_m',
        'photo_path',
        'status',
        'late_minutes',
        'is_demo',

        // Data pencatatan manual admin
        'is_manual',
        'recorded_by',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'checked_in_at' => 'datetime',
            'is_demo' => 'boolean',
            'is_manual' => 'boolean',
            'distance_m' => 'float',
            'gps_accuracy_m' => 'float',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(
            TeachingSchedule::class,
            'teaching_schedule_id'
        );
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'recorded_by'
        );
    }
}
