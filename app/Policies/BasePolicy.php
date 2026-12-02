<?php

namespace App\Policies;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\Semester;
use App\Models\TeachingSchedule;
use App\Models\User;

abstract class BasePolicy
{
    /** Admin lolos semua pemeriksaan kecuali method yang sengaja tidak memakai before(). */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    protected function teacherId(User $user): ?int
    {
        return $user->teacher?->id;
    }

    /** Apakah guru mengajar kelas tertentu pada semester aktif. */
    protected function teachesClass(User $user, int $classId): bool
    {
        $tid = $this->teacherId($user);
        $sem = Semester::where('is_active', true)->first();
        if (! $tid || ! $sem) {
            return false;
        }

        return TeachingSchedule::where('teacher_id', $tid)->where('class_id', $classId)->where('semester_id', $sem->id)->exists();
    }

    /** ID kelas siswa pada tahun ajaran aktif. */
    protected function classIdOfStudent(int $studentId): ?int
    {
        $ay = AcademicYear::active();

        return $ay ? ClassMembership::where('student_id', $studentId)->where('academic_year_id', $ay->id)->value('class_id') : null;
    }
}
