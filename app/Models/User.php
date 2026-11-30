<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'employee_id',
        'role_id',
        'email',
        'password',
        'status',
        'activation_token',
        'token_expires_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'activation_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'token_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function isAdmin(): bool
    {
        return strtolower((string) $this->role?->name) === Role::ADMIN;
    }

    public function isDirector(): bool
    {
        return strtolower((string) $this->role?->name) === Role::DIRECTOR;
    }

    public function isHrManager(): bool
    {
        return strtolower((string) $this->role?->name) === Role::HR_MANAGER;
    }

    public function isHR(): bool
    {
        return strtolower((string) $this->role?->name) === Role::HR;
    }

    public function isEmployee(): bool
    {
        return strtolower((string) $this->role?->name) === Role::EMPLOYEE;
    }

    /**
     * Nhận diện động Trưởng phòng qua một nguồn sự thật duy nhất: departments.manager_employee_id.
     */
    public function isDepartmentManager(?int $departmentId = null): bool
    {
        if (!$this->employee_id) {
            return false;
        }

        $query = Department::where('manager_employee_id', $this->employee_id)
            ->where('status', 'active');

        if ($departmentId !== null) {
            $query->where('id', $departmentId);
        }

        return $query->exists();
    }

    /**
     * Danh sách ID các phòng ban active mà tài khoản này đang làm Trưởng phòng.
     *
     * @return array<int>
     */
    public function managedDepartmentIds(): array
    {
        if (!$this->employee_id) {
            return [];
        }

        return Department::where('manager_employee_id', $this->employee_id)
            ->where('status', 'active')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function hasRole(string ...$roles): bool
    {
        $current = strtolower((string) $this->role?->name);
        if ($current === '') {
            return false;
        }

        $normalized = array_map(fn (string $r) => strtolower(trim($r)), $roles);

        return in_array($current, $normalized, true);
    }

    public function hasManagementAccess(): bool
    {
        return $this->isAdmin() || $this->isDirector() || $this->isHrManager() || $this->isHR();
    }

    public function homePath(): string
    {
        return $this->hasManagementAccess() ? '/admin' : '/user';
    }

    public function canManageHrm(): bool
    {
        return $this->hasManagementAccess();
    }

    public function canApprove(): bool
    {
        return $this->isDirector() || $this->isHrManager();
    }

    public function approvedContracts()
    {
        return $this->hasMany(Contract::class, 'approved_by');
    }

    public function hrReviewedContracts()
    {
        return $this->hasMany(Contract::class, 'hr_reviewed_by');
    }

    public function reviewedLeaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'reviewed_by');
    }

    public function reviewedOvertimeRequests()
    {
        return $this->hasMany(OvertimeRequest::class, 'reviewed_by');
    }

    public function reviewedAttendanceExplanations()
    {
        return $this->hasMany(AttendanceExplanation::class, 'reviewed_by');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
