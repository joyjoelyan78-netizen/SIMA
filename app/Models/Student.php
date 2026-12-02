<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $table = 'students';

    protected $fillable = ['user_id', 'nis', 'nisn', 'name', 'gender', 'birth_date', 'parent_name', 'parent_phone', 'address'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ClassMembership::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class);
    }

    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class);
    }

    public function counselingRecords(): HasMany
    {
        return $this->hasMany(CounselingRecord::class);
    }

    public function behaviorScores(): HasMany
    {
        return $this->hasMany(BehaviorScore::class);
    }

    public function currentClass(?int $academicYearId = null): ?SchoolClass
    {
        $academicYearId ??= AcademicYear::active()?->id;
        $m = $this->memberships()->where('academic_year_id', $academicYearId)->with('schoolClass')->first();
        return $m?->schoolClass;
    }
}
