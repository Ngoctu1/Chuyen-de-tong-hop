<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'work_date',
        'check_in',
        'check_out',
        'morning_status',
        'afternoon_status',
        'morning_late_minutes',
        'afternoon_late_minutes',
        'morning_work_units',
        'afternoon_work_units',
        'record_status',
        'manager_updated_by',
        'manager_note',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in' => 'datetime',
            'check_out' => 'datetime',
            'morning_late_minutes' => 'integer',
            'afternoon_late_minutes' => 'integer',
            'morning_work_units' => 'decimal:3',
            'afternoon_work_units' => 'decimal:3',
        ];
    }

    /**
     * Thuộc tính dẫn xuất: Công ngày = Công sáng + Công chiều (0.000 – 1.000).
     */
    protected function dailyWorkUnits(): Attribute
    {
        return Attribute::get(fn (): float => round(
            (float) $this->morning_work_units + (float) $this->afternoon_work_units,
            3
        ));
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function managerUpdater()
    {
        return $this->belongsTo(User::class, 'manager_updated_by');
    }

    public function explanations()
    {
        return $this->hasMany(AttendanceExplanation::class);
    }

    public function overtimeRequests()
    {
        return $this->hasMany(OvertimeRequest::class);
    }
}
