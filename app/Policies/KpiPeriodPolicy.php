<?php

namespace App\Policies;

use App\Models\{KpiPeriod, User};

class KpiPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, KpiPeriod $period): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager();
    }

    public function manageLifecycle(User $user, KpiPeriod $period): bool
    {
        return $user->isHR() || $user->isHrManager();
    }
}
