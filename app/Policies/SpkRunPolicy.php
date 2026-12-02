<?php

namespace App\Policies;

use App\Models\SpkRun;
use App\Models\User;

class SpkRunPolicy extends BasePolicy
{
    public function view(User $user, SpkRun $run): bool
    {
        return $user->isBk() && $run->period->scheme->code === 'counseling';
    }

    public function manage(User $user, SpkRun $run): bool
    {
        return $this->view($user, $run);
    }

    /** Persetujuan oleh pejabat berwenang sesuai skema (admin selalu boleh via before()). */
    public function approve(User $user, SpkRun $run): bool
    {
        return $user->hasRole($run->period->scheme->approver_role);
    }
}
