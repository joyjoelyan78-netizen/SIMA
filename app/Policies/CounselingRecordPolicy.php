<?php

namespace App\Policies;

use App\Models\CounselingRecord;
use App\Models\User;

/** Data konseling sangat sensitif: hanya Admin dan Guru BK; wali kelas hanya ringkasan non-rahasia kelasnya. */
class CounselingRecordPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBk();
    }

    public function view(User $user, CounselingRecord $record): bool
    {
        if ($user->isBk()) {
            return true;
        }

        return $user->hasRole(User::ROLE_WALI)
            && in_array($this->classIdOfStudent($record->student_id), $user->homeroomClassIds(), true);
    }

    public function viewConfidential(User $user, CounselingRecord $record): bool
    {
        return $user->isBk();
    }

    public function create(User $user): bool
    {
        return $user->isBk();
    }

    public function update(User $user, CounselingRecord $record): bool
    {
        return $user->isBk();
    }

    public function delete(User $user, CounselingRecord $record): bool
    {
        return $user->isBk() && $this->teacherId($user) === $record->counselor_id;
    }
}
