<?php

namespace App\Policies;

use App\Models\{PayrollPeriod, User};

class PayrollPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess();
    }

    public function view(User $user, PayrollPeriod $period): bool
    {
        return $user->hasManagementAccess();
    }

    /**
     * Xuất tệp Excel (.xlsx) Bảng lương tổng toàn công ty để Giám đốc / Quản lý NS xem.
     */
    public function exportSummary(User $user, PayrollPeriod $period): bool
    {
        return $user->isDirector() || $user->isHrManager() || $user->isHR();
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager();
    }

    public function manageDraft(User $user, PayrollPeriod $period): bool
    {
        if (!($user->isHR() || $user->isHrManager())) {
            return false;
        }

        return in_array($period->status, [
            PayrollPeriod::STATUS_DRAFT,
            PayrollPeriod::STATUS_HR_RETURNED,
            PayrollPeriod::STATUS_REJECTED,
        ], true);
    }

    public function submit(User $user, PayrollPeriod $period): bool
    {
        return $this->manageDraft($user, $period);
    }

    /**
     * Kiểm soát cấp 1: Trưởng phòng NS kiểm tra bảng lương do HR trình (chặn tự kiểm tra bảng lương do chính mình trình).
     */
    public function hrReview(User $user, PayrollPeriod $period): bool
    {
        if (!$user->isHrManager()) {
            return false;
        }

        if ($period->submitted_by !== null && (int) $period->submitted_by === (int) $user->id) {
            return false;
        }

        return $period->status === PayrollPeriod::STATUS_PENDING_HR_REVIEW;
    }

    /**
     * Phê duyệt cấp 2 & Tự động công bố: Ban Giám đốc (Director).
     */
    public function directorApprove(User $user, PayrollPeriod $period): bool
    {
        return $user->isDirector() && $period->status === PayrollPeriod::STATUS_PENDING_APPROVAL;
    }
}
