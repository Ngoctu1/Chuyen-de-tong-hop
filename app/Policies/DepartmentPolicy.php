<?php

namespace App\Policies;

use App\Models\{Department, User};

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, Department $department): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        return $user->isDepartmentManager($department->id);
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function update(User $user, Department $department): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    public function delete(User $user, Department $department): bool
    {
        if (!($user->isHR() || $user->isHrManager() || $user->isDirector())) {
            return false;
        }

        return $department->employees()->count() === 0;
    }
}
