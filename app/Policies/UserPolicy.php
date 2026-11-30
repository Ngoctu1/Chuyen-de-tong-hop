<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess();
    }

    public function view(User $user, User $targetUser): bool
    {
        if ($user->isAdmin() || $user->isDirector() || $user->isHrManager()) {
            return true;
        }

        if ($user->isHR()) {
            return !$targetUser->isAdmin();
        }

        return $user->id === $targetUser->id;
    }

    public function assignRole(User $user, ?User $targetUser = null): bool
    {
        return $user->isAdmin();
    }

    public function updateStatus(User $user, User $targetUser): bool
    {
        if ((int) $user->id === (int) $targetUser->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isDirector() || $user->isHrManager()) {
            return !$targetUser->isAdmin() && !$targetUser->isDirector();
        }

        if ($user->isHR()) {
            return !$targetUser->isAdmin() && !$targetUser->isDirector() && !$targetUser->isHrManager();
        }

        return false;
    }

    public function sendActivationOrResetMail(User $user, User $targetUser): bool
    {
        if (!$user->hasManagementAccess()) {
            return false;
        }

        if ($user->isHR() && ($targetUser->isAdmin() || $targetUser->isDirector() || $targetUser->isHrManager())) {
            return false;
        }

        // Mục 4.2: Chỉ gửi lời mời kích hoạt lần đầu khi nhân viên đã có hợp đồng approved
        if ($targetUser->status === 'pending_reset' && $targetUser->employee_id !== null) {
            return $targetUser->employee()
                ->whereHas('contracts', fn ($q) => $q->where('status', 'approved'))
                ->exists();
        }

        return true;
    }
}
