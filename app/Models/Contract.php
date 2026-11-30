<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_HR_REVIEW = 'pending_hr_review';
    public const STATUS_HR_RETURNED = 'hr_returned';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_TERMINATED = 'terminated';

    protected $fillable = [
        'contract_code',
        'employee_id',
        'previous_contract_id',
        'contract_type',
        'signed_date',
        'effective_from',
        'effective_to',
        'base_salary',
        'kpi_base_amount',
        'insurance_salary',
        'lunch_allowance',
        'other_allowance',
        'file_path',
        'status',
        'submitted_by',
        'hr_reviewed_by',
        'hr_reviewed_at',
        'hr_review_note',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'signed_date' => 'date',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'base_salary' => 'decimal:2',
            'kpi_base_amount' => 'decimal:2',
            'insurance_salary' => 'decimal:2',
            'lunch_allowance' => 'decimal:2',
            'other_allowance' => 'decimal:2',
            'hr_reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function scopeEffectiveOn($query, $date)
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date));
    }

    public function isEffectiveOn(CarbonInterface|string|null $date = null): bool
    {
        if ($this->status !== self::STATUS_APPROVED || !$this->effective_from) {
            return false;
        }

        $target = $date ? \Illuminate\Support\Carbon::parse($date)->startOfDay() : today();
        $from = $this->effective_from->copy()->startOfDay();
        $to = $this->effective_to?->copy()->startOfDay();

        return $target->greaterThanOrEqualTo($from) && ($to === null || $target->lessThanOrEqualTo($to));
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function previousContract()
    {
        return $this->belongsTo(Contract::class, 'previous_contract_id');
    }

    public function amendments()
    {
        return $this->hasMany(Contract::class, 'previous_contract_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function hrReviewer()
    {
        return $this->belongsTo(User::class, 'hr_reviewed_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payrollDetails()
    {
        return $this->hasMany(PayrollDetail::class);
    }
}
