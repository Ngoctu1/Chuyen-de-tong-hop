<?php

namespace App\Policies;

use App\Models\{Employee, Role, User};

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->isAdmin() || $user->isDirector() || $user->isHrManager() || $user->isHR()) {
            return true;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $employee->id) {
            return true;
        }

        return $user->isDepartmentManager((int) $employee->department_id);
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager() || $user->isDirector();
    }

    /**
     * Mục 4.1 & 6.2:
     * - Không cá nhân nào tự sửa hồ sơ nhân sự/thuế/BHXH của chính mình.
     * - Hồ sơ của HR Manager và Director chỉ do HR Manager hoặc Director cập nhật (HR thường không sửa).
     * - Admin kỹ thuật không can thiệp sửa dữ liệu nhân sự nghiệp vụ.
     */
    public function update(User $user, Employee $employee): bool
    {
        if (!($user->isHR() || $user->isHrManager() || $user->isDirector())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $employee->id) {
            return false;
        }

        $targetRole = strtolower((string) $employee->user?->role?->name);
        if (in_array($targetRole, [Role::DIRECTOR, Role::HR_MANAGER], true)) {
            return $user->isDirector() || $user->isHrManager();
        }

        return true;
    }

    /**
     * Mục 4.1 & Quy tắc 1: Không xóa cứng nhân viên đã phát sinh dữ liệu lịch sử.
     */
    public function delete(User $user, Employee $employee): bool
    {
        if (!($user->isHrManager() || $user->isDirector())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $employee->id) {
            return false;
        }

        if (
            $employee->contracts()->exists()
            || $employee->attendances()->exists()
            || $employee->leaveRequests()->exists()
            || $employee->overtimeRequests()->exists()
            || $employee->kpiEvaluations()->exists()
            || $employee->payrollDetails()->exists()
            || $employee->managedDepartments()->exists()
        ) {
            return false;
        }

        return true;
    }
}
