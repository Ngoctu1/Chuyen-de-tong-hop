<?php

namespace App\Policies;

use App\Models\{Holiday, User};

class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function update(User $user, Holiday $holiday): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }
}
