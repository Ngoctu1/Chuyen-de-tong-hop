<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OvertimeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'attendance_id',
        'ot_date',
        'day_type',
        'start_time',
        'end_time',
        'registered_hours',
        'approved_hours',
        'actual_payable_hours',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'is_hr_retro_added',
        'hr_retro_note',
    ];

    protected function casts(): array
    {
        return [
            'ot_date' => 'date',
            'registered_hours' => 'decimal:2',
            'approved_hours' => 'decimal:2',
            'actual_payable_hours' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'is_hr_retro_added' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
