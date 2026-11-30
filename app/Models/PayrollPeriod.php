<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollPeriod extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_HR_REVIEW = 'pending_hr_review';
    public const STATUS_HR_RETURNED = 'hr_returned';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'month',
        'year',
        'standard_working_days',
        'kpi_period_id',
        'attendance_locked_by',
        'attendance_locked_at',
        'config_snapshot',
        'status',
        'created_by',
        'submitted_by',
        'hr_reviewed_by',
        'hr_reviewed_at',
        'hr_review_note',
        'hr_review_snapshot',
        'approved_by',
        'approved_at',
        'published_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'standard_working_days' => 'decimal:1',
            'attendance_locked_at' => 'datetime',
            'config_snapshot' => 'array',
            'hr_reviewed_at' => 'datetime',
            'hr_review_snapshot' => 'array',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function isAttendanceLocked(): bool
    {
        return $this->attendance_locked_at !== null;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function kpiPeriod()
    {
        return $this->belongsTo(KpiPeriod::class, 'kpi_period_id');
    }

    public function attendanceLocker()
    {
        return $this->belongsTo(User::class, 'attendance_locked_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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

    public function adjustments()
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    public function details()
    {
        return $this->hasMany(PayrollDetail::class);
    }
}
