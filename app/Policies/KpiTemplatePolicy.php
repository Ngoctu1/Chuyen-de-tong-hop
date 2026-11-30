<?php

namespace App\Policies;

use App\Models\{KpiTemplate, User};

class KpiTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, KpiTemplate $template): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager();
    }

    public function update(User $user, KpiTemplate $template): bool
    {
        return $user->isHR() || $user->isHrManager();
    }
}
