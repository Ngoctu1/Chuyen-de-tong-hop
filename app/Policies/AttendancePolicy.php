<?php

namespace App\Policies;

use App\Models\{Attendance, Department, Employee, User};

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess() || $user->isDepartmentManager();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $attendance->employee_id) {
            return true;
        }

        return $attendance->employee && $user->isDepartmentManager((int) $attendance->employee->department_id);
    }

    /**
     * Trang Quản lý Ca làm chuyên biệt:
     * - Trưởng phòng thao tác trên nhân sự thuộc phòng mình (không tự sửa ca làm của chính mình).
     * - HR / HR Manager thao tác hỗ trợ/điều chỉnh kèm lưu vết Audit Log (không tự sửa ca làm của chính mình).
     */
    public function manageShiftForEmployee(User $user, Employee $targetEmployee): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $targetEmployee->id) {
            return false;
        }

        if ($user->isHR() || $user->isHrManager()) {
            return true;
        }

        return $user->isDepartmentManager((int) $targetEmployee->department_id);
    }

    public function accessShiftBoard(User $user, ?Department $department = null): bool
    {
        if ($user->hasManagementAccess()) {
            return true;
        }

        if ($department !== null) {
            return $user->isDepartmentManager((int) $department->id);
        }

        return $user->isDepartmentManager();
    }
}
