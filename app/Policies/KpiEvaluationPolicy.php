<?php

namespace App\Policies;

use App\Models\{Department, KpiEvaluation, KpiPeriod, User};

class KpiEvaluationPolicy
{
    public function view(User $user, KpiEvaluation $evaluation): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($evaluation->employee_id && (int) $user->employee_id === (int) $evaluation->employee_id) {
            return true;
        }

        return $user->isDepartmentManager((int) $evaluation->department_id);
    }

    /**
     * Nhân sự tự đánh giá KPI trên phiếu của chính mình khi kỳ chưa khóa và chưa sang bước kiểm toán/khóa.
     */
    public function selfAssess(User $user, KpiEvaluation $evaluation): bool
    {
        if ($user->isAdmin() || !$evaluation->employee_id) {
            return false;
        }

        if ((int) $user->employee_id !== (int) $evaluation->employee_id) {
            return false;
        }

        $periodStatus = $evaluation->period?->status;

        return in_array($periodStatus, [KpiPeriod::STATUS_OPEN, KpiPeriod::STATUS_SCORING], true);
    }

    /**
     * Chấm điểm thẩm định chính thức (Bảng 6 - Mục 4.6 & Quy tắc 2):
     * - Không cá nhân nào tự chấm điểm chính thức cho chính mình.
     * - Không sửa khi kỳ đã locked.
     * - Phiếu cấp Phòng ban ('department') & cấp Trưởng phòng ('manager'): CHỈ Ban Giám đốc (Director) chấm.
     * - Phiếu cấp Cá nhân ('individual'): Trưởng phòng trực tiếp của phòng ban đó chấm (theo departments.manager_employee_id).
     */
    public function officialEvaluate(User $user, KpiEvaluation $evaluation): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        $periodStatus = $evaluation->period?->status;
        if ($periodStatus === KpiPeriod::STATUS_LOCKED) {
            return false;
        }

        if ($evaluation->employee_id !== null && (int) $user->employee_id === (int) $evaluation->employee_id) {
            return false;
        }

        if (in_array($evaluation->evaluation_type, [KpiEvaluation::TYPE_DEPARTMENT, KpiEvaluation::TYPE_MANAGER], true)) {
            return $user->isDirector() && in_array($periodStatus, [
                KpiPeriod::STATUS_OPEN,
                KpiPeriod::STATUS_SCORING,
                KpiPeriod::STATUS_PENDING_MANAGER_REVIEW,
                KpiPeriod::STATUS_PENDING_HR_AUDIT,
            ], true);
        }

        // evaluation_type === 'individual'
        if (!in_array($periodStatus, [
            KpiPeriod::STATUS_SCORING,
            KpiPeriod::STATUS_PENDING_MANAGER_REVIEW,
            KpiPeriod::STATUS_PENDING_HR_AUDIT,
        ], true)) {
            return false;
        }

        $dept = Department::find($evaluation->department_id);
        if ($dept && $user->employee_id && (int) $dept->manager_employee_id === (int) $user->employee_id) {
            return true;
        }

        return false;
    }
}
