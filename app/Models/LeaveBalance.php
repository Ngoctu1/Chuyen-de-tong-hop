<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    use HasFactory;

    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'employee_id',
        'year',
        'entitled_days',
        'seniority_days',
        'pending_days',
        'used_days',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'entitled_days' => 'decimal:2',
            'seniority_days' => 'decimal:2',
            'pending_days' => 'decimal:2',
            'used_days' => 'decimal:2',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Số ngày phép năm khả dụng = entitled_days + seniority_days - pending_days - used_days.
     */
    protected function availableDays(): Attribute
    {
        return Attribute::get(fn (): float => round(
            (float) $this->entitled_days
            + (float) $this->seniority_days
            - (float) $this->pending_days
            - (float) $this->used_days,
            2
        ));
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
