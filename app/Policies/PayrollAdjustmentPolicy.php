<?php

namespace App\Policies;

use App\Models\{PayrollAdjustment, User};

class PayrollAdjustmentPolicy
{
    public function reviewAdjustment(User $user, PayrollAdjustment $adjustment): bool
    {
        if ($adjustment->status !== 'pending') {
            return false;
        }

        if ($adjustment->created_by !== null && (int) $adjustment->created_by === (int) $user->id) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $adjustment->employee_id) {
            return false;
        }

        if ($adjustment->adjustment_type === PayrollAdjustment::TYPE_BONUS) {
            return $user->isDirector();
        }

        return $user->isHrManager() || $user->isDirector();
    }
}
