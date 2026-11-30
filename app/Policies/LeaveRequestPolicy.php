<?php

namespace App\Policies;

use App\Models\{Department, LeaveRequest, User};

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, LeaveRequest $leave): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $leave->employee_id) {
            return true;
        }

        return $leave->employee && $user->isDepartmentManager((int) $leave->employee->department_id);
    }

    public function create(User $user): bool
    {
        return !$user->isAdmin() && $user->employee_id !== null;
    }

    public function cancel(User $user, LeaveRequest $leave): bool
    {
        return $user->employee_id !== null
            && (int) $user->employee_id === (int) $leave->employee_id
            && $leave->status === 'pending';
    }

    /**
     * Chuỗi duyệt đơn thống nhất (Mục 2 & Bảng 5):
     * - Nhân viên phòng ban -> Trưởng phòng của phòng đó
     * - Trưởng phòng chuyên môn & nhân viên phòng HR -> HR Manager
     * - HR Manager -> Director
     * - Không cá nhân nào tự duyệt đơn của chính mình.
     */
    public function approveOrReject(User $user, LeaveRequest $leave): bool
    {
        if ($user->isAdmin() || $leave->status !== 'pending') {
            return false;
        }

        $applicant = $leave->employee;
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
