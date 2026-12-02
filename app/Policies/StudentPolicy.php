<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy extends BasePolicy
{
    /** Melihat data akademik seorang siswa. Siswa hanya miliknya sendiri (cegah IDOR). */
    public function view(User $user, Student $student): bool
    {
        if ($user->hasRole(User::ROLE_SISWA)) {
            return $user->student?->id === $student->id;
        }
        if ($user->isBk()) {
            return true;
        }
        $classId = $this->classIdOfStudent($student->id);
        if (! $classId) {
            return false;
        }
        if ($user->hasRole(User::ROLE_WALI) && in_array($classId, $user->homeroomClassIds(), true)) {
            return true;
        }

        return $user->canTeach() && $this->teachesClass($user, $classId);
    }

    public function viewViolations(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    public function viewAny(User $user): bool
    {
        return ! $user->hasRole(User::ROLE_SISWA);
    }
}
