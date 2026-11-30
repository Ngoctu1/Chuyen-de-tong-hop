<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    use HasFactory;

    public const TYPE_ANNUAL = 'annual';
    public const TYPE_SICK_BHXH = 'sick_bhxh';
    public const TYPE_PERSONAL_PAID = 'personal_paid';
    public const TYPE_UNPAID = 'unpaid';

    public const SESSION_FULL_DAY = 'full_day';
    public const SESSION_MORNING = 'morning';
    public const SESSION_AFTERNOON = 'afternoon';

    protected $fillable = [
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'day_session',
        'total_days',
        'reason',
        'attachment_path',
        'bhxh_verified',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'decimal:2',
            'bhxh_verified' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
