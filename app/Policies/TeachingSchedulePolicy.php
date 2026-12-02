<?php

namespace App\Policies;

use App\Models\TeachingSchedule;
use App\Models\User;

class TeachingSchedulePolicy extends BasePolicy
{
    /** Guru hanya mengelola jadwal miliknya. */
    public function manage(User $user, TeachingSchedule $schedule): bool
    {
        return $user->canTeach() && $this->teacherId($user) === $schedule->teacher_id;
    }

    public function view(User $user, TeachingSchedule $schedule): bool
    {
        if ($this->manage($user, $schedule)) {
            return true;
        }

        return $user->hasRole(User::ROLE_WALI) && in_array($schedule->class_id, $user->homeroomClassIds(), true);
    }

    public function takeStudentAttendance(User $user, TeachingSchedule $schedule): bool
    {
        return $this->manage($user, $schedule);
    }
}
