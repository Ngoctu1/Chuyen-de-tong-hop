<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KpiPeriod extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_SCORING = 'scoring';
    public const STATUS_PENDING_MANAGER_REVIEW = 'pending_manager_review';
    public const STATUS_PENDING_HR_AUDIT = 'pending_hr_audit';
    public const STATUS_LOCKED = 'locked';

    protected $fillable = [
        'month',
        'year',
        'individual_weight',
        'department_weight',
        'manager_dept_weight',
        'status',
        'locked_by',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'individual_weight' => 'decimal:2',
            'department_weight' => 'decimal:2',
            'manager_dept_weight' => 'decimal:2',
            'locked_at' => 'datetime',
        ];
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED;
    }

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function evaluations()
    {
        return $this->hasMany(KpiEvaluation::class);
    }

    public function payrollPeriod()
    {
        return $this->hasOne(PayrollPeriod::class);
    }
}
