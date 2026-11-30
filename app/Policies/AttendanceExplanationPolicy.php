<?php

namespace App\Policies;

use App\Models\{AttendanceExplanation, Department, User};

class AttendanceExplanationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, AttendanceExplanation $explanation): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $explanation->employee_id) {
            return true;
        }

        return $explanation->employee && $user->isDepartmentManager((int) $explanation->employee->department_id);
    }

    public function create(User $user): bool
    {
        return !$user->isAdmin() && $user->employee_id !== null;
    }

    /**
     * Chuỗi phê duyệt phân cấp thống nhất (Mục 2 & Bảng 5):
     * Nhân viên -> Trưởng phòng -> HR Manager -> Director. Không tự duyệt đơn của mình.
     */
    public function approveOrReject(User $user, AttendanceExplanation $explanation): bool
    {
        if ($user->isAdmin() || $explanation->status !== 'pending') {
            return false;
        }

        $applicant = $explanation->employee;
        if (!$applicant) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $applicant->id) {
            return false;
        }

        $applicantUser = $applicant->user;
        if ($applicantUser?->isHrManager()) {
            return $user->isDirector();
        }

        $dept = Department::find($applicant->department_id);
        $isApplicantDeptManager = $dept && (int) $dept->manager_employee_id === (int) $applicant->id;

        if ($isApplicantDeptManager || $applicantUser?->isHR()) {
            return $user->isHrManager() || $user->isDirector();
        }

        return ($dept && $user->employee_id && (int) $dept->manager_employee_id === (int) $user->employee_id)
            || $user->isHrManager()
            || $user->isDirector();
    }
}
