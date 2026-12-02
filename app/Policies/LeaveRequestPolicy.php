<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy extends BasePolicy
{
    public function view(User $user, LeaveRequest $r): bool
    {
        return $user->teacher?->id === $r->teacher_id;
    }

    public function delete(User $user, LeaveRequest $r): bool
    {
        return $this->view($user, $r) && $r->status === 'pending';
    }

    /** Hanya admin (via before()) yang dapat menyetujui/menolak. */
    public function review(User $user, LeaveRequest $r): bool
    {
        return false;
    }
}
