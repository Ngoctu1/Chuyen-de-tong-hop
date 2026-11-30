<?php

namespace App\Policies;

use App\Models\{Position, User};

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess();
    }

    public function view(User $user, Position $position): bool
    {
        return $user->hasManagementAccess();
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function update(User $user, Position $position): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function delete(User $user, Position $position): bool
    {
        if (!($user->isHR() || $user->isHrManager() || $user->isDirector())) {
            return false;
        }

        return $position->employees()->count() === 0;
    }
}
