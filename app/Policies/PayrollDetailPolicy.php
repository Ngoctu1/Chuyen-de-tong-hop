<?php

namespace App\Policies;

use App\Models\{PayrollDetail, PayrollPeriod, User};

class PayrollDetailPolicy
{
    public function view(User $user, PayrollDetail $detail): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        $detail->loadMissing('payrollPeriod');

        return $user->employee_id !== null
            && (int) $user->employee_id === (int) $detail->employee_id
            && $detail->payrollPeriod?->status === PayrollPeriod::STATUS_PUBLISHED;
    }

    /**
     * Xuất tệp Excel (.xlsx) Phiếu lương cá nhân:
     * - Director, HR Manager, HR có thể xuất phiếu lương của bất kỳ nhân viên nào để kiểm tra/lưu trữ.
     * - Nhân viên tự tải tệp Excel phiếu lương của chính mình khi kỳ lương đã công bố (published).
     */
    public function export(User $user, PayrollDetail $detail): bool
    {
        if ($user->isDirector() || $user->isHrManager() || $user->isHR()) {
            return true;
        }

        $detail->loadMissing('payrollPeriod');

        return $user->employee_id !== null
            && (int) $user->employee_id === (int) $detail->employee_id
            && $detail->payrollPeriod?->status === PayrollPeriod::STATUS_PUBLISHED;
    }
}
