<?php

namespace App\Policies;

use App\Models\{Department, Employee, OvertimeRequest, User};

class OvertimeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, OvertimeRequest $ot): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $ot->employee_id) {
            return true;
        }

        return $ot->employee && $user->isDepartmentManager((int) $ot->employee->department_id);
    }

    public function create(User $user): bool
    {
        return !$user->isAdmin() && $user->employee_id !== null;
    }

    public function cancel(User $user, OvertimeRequest $ot): bool
    {
        return $user->employee_id !== null
            && (int) $user->employee_id === (int) $ot->employee_id
            && $ot->status === 'pending';
    }

    public function approveOrReject(User $user, OvertimeRequest $ot): bool
    {
        if ($user->isAdmin() || $ot->status !== 'pending') {
            return false;
        }

        $applicant = $ot->employee;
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

    /**
     * Bổ sung OT quá hạn 00:00 từ log Check-out gốc: do HR hoặc HR Manager thực hiện (không tự bổ sung cho chính mình).
     */
    public function retroAdd(User $user, ?Employee $targetEmployee = null): bool
    {
        if (!($user->isHR() || $user->isHrManager())) {
            return false;
        }

        if ($targetEmployee && $user->employee_id !== null && (int) $user->employee_id === (int) $targetEmployee->id) {
            return false;
        }

        return true;
    }
}
