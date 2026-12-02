<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $table = 'school_settings';

    protected $fillable = ['school_name', 'npsn', 'address', 'phone', 'latitude', 'longitude', 'attendance_radius_m', 'max_gps_accuracy_m', 'late_tolerance_min', 'student_edit_window_hours'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static(['school_name' => 'Sekolah', 'attendance_radius_m' => 100, 'max_gps_accuracy_m' => 100, 'late_tolerance_min' => 15, 'student_edit_window_hours' => 24]);
    }
}
