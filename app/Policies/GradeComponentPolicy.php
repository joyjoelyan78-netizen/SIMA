<?php

namespace App\Policies;

use App\Models\GradeComponent;
use App\Models\User;

class GradeComponentPolicy extends BasePolicy
{
    public function manage(User $user, GradeComponent $component): bool
    {
        return $user->canTeach() && $this->teacherId($user) === $component->teacher_id;
    }

    public function view(User $user, GradeComponent $component): bool
    {
        if ($this->manage($user, $component)) {
            return true;
        }

        return $user->hasRole(User::ROLE_WALI) && in_array($component->class_id, $user->homeroomClassIds(), true);
    }
}
