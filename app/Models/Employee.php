<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_code',
        'full_name',
        'gender',
        'date_of_birth',
        'citizen_id',
        'tax_code',
        'social_insurance_no',
        'dependents_count',
        'bank_account_number',
        'bank_name',
        'phone',
        'personal_email',
        'work_email',
        'address',
        'avatar',
        'department_id',
        'position_id',
        'hire_date',
        'employment_status',
        'resignation_date',
        'resignation_reason',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'hire_date' => 'date',
            'resignation_date' => 'date',
            'dependents_count' => 'integer',
        ];
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function managedDepartments()
    {
        return $this->hasMany(Department::class, 'manager_employee_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function activeContract()
    {
        $today = now()->toDateString();

        return $this->hasOne(Contract::class)
            ->where('status', Contract::STATUS_APPROVED)
            ->whereDate('effective_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today))
            ->latest('effective_from');
    }

    public function employeeDocuments()
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function documents()
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceExplanations()
    {
        return $this->hasMany(AttendanceExplanation::class);
    }

    public function overtimeRequests()
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function kpiEvaluations()
    {
        return $this->hasMany(KpiEvaluation::class);
    }

    public function payrollAdjustments()
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    public function payrollDetails()
    {
        return $this->hasMany(PayrollDetail::class);
    }

    public function isDepartmentManager(?int $departmentId = null): bool
    {
        $query = $this->managedDepartments()->where('status', 'active');
        if ($departmentId !== null) {
            $query->where('id', $departmentId);
        }

        return $query->exists();
    }

    public function isAdminOrDirector(): bool
    {
        $roleName = strtolower((string) $this->user?->role?->name);

        return in_array($roleName, [Role::ADMIN, Role::DIRECTOR], true);
    }

    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        if ($viewer->isAdmin() || $viewer->isDirector() || $viewer->isHrManager() || $viewer->isHR()) {
            return $query;
        }

        $managedIds = $viewer->managedDepartmentIds();
        if (!empty($managedIds)) {
            return $query->where(function (Builder $q) use ($viewer, $managedIds) {
                $q->whereIn('employees.department_id', $managedIds)
                    ->orWhere('employees.id', $viewer->employee_id);
            });
        }

        if ($viewer->employee_id) {
            return $query->where('employees.id', $viewer->employee_id);
        }

        return $query->whereRaw('1 = 0');
    }
}
