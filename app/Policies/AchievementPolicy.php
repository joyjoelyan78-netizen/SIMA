<?php

namespace App\Policies;

use App\Models\Achievement;
use App\Models\User;

class AchievementPolicy extends BasePolicy
{
    public function create(User $user): bool
    {
        return $user->canTeach() || $user->isBk();
    }

    public function view(User $user, Achievement $a): bool
    {
        return app(StudentPolicy::class)->view($user, $a->student);
    }

    public function update(User $user, Achievement $a): bool
    {
        return $a->recorded_by === $user->id;
    }

    public function delete(User $user, Achievement $a): bool
    {
        return $this->update($user, $a);
    }
}
