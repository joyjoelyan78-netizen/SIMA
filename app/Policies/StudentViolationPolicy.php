<?php

namespace App\Policies;

use App\Models\StudentViolation;
use App\Models\User;

class StudentViolationPolicy extends BasePolicy
{
    public function create(User $user): bool
    {
        return $user->canTeach() || $user->isBk();
    }

    public function view(User $user, StudentViolation $v): bool
    {
        return app(StudentPolicy::class)->view($user, $v->student);
    }

    /** Pencatat boleh mengubah/menghapus catatan miliknya; BK boleh mengubah semua. */
    public function update(User $user, StudentViolation $v): bool
    {
        return $user->isBk() || $v->recorded_by === $user->id;
    }

    public function delete(User $user, StudentViolation $v): bool
    {
        return $this->update($user, $v);
    }
}
