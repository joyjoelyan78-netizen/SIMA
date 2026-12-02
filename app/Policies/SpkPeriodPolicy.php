<?php

namespace App\Policies;

use App\Models\SpkPeriod;
use App\Models\User;

class SpkPeriodPolicy extends BasePolicy
{
    public function view(User $user, SpkPeriod $p): bool
    {
        // Admin lolos via before(). Guru BK hanya SPK konseling.
        return $user->isBk() && $p->scheme->code === 'counseling';
    }

    public function manage(User $user, SpkPeriod $p): bool
    {
        return $this->view($user, $p);
    }
}
