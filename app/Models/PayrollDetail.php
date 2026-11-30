<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'contract_id',
        'department_name_snapshot',
        'position_name_snapshot',
        'bank_info_snapshot',
        'actual_worked_days',
        'paid_leave_days',
        'payable_days',
        'unpaid_leave_days',
        'sick_bhxh_days',
        'late_count',
        'late_minutes',
        'ot_weekday_hours',
        'ot_weekend_hours',
        'ot_holiday_hours',
        'ot_hourly_rate',
        'kpi_individual_pct',
        'kpi_department_pct',
        'kpi_combined_pct',
        'base_salary_snapshot',
        'kpi_base_snapshot',
        'insurance_salary_snapshot',
        'dependents_snapshot',
        'attendance_salary',
        'kpi_salary',
        'lunch_allowance_pay',
        'other_allowance_pay',
        'overtime_pay',
        'bonus_pay',
        'gross_income',
        'tax_exempt_income',
        'taxable_income',
        'insurance_deduction',
        'pit_tax_deduction',
        'late_deduction',
        'advance_deduction',
        'total_deductions',
        'net_salary',
    ];

    protected function casts(): array
    {
        return [
            'actual_worked_days' => 'decimal:2',
            'paid_leave_days' => 'decimal:2',
            'payable_days' => 'decimal:2',
            'unpaid_leave_days' => 'decimal:2',
            'sick_bhxh_days' => 'decimal:2',
            'late_count' => 'integer',
            'late_minutes' => 'integer',
            'ot_weekday_hours' => 'decimal:2',
            'ot_weekend_hours' => 'decimal:2',
            'ot_holiday_hours' => 'decimal:2',
            'ot_hourly_rate' => 'decimal:2',
            'kpi_individual_pct' => 'decimal:2',
            'kpi_department_pct' => 'decimal:2',
            'kpi_combined_pct' => 'decimal:2',
            'base_salary_snapshot' => 'integer',
            'kpi_base_snapshot' => 'integer',
            'insurance_salary_snapshot' => 'integer',
            'dependents_snapshot' => 'integer',
            'attendance_salary' => 'integer',
            'kpi_salary' => 'integer',
            'lunch_allowance_pay' => 'integer',
            'other_allowance_pay' => 'integer',
            'overtime_pay' => 'integer',
            'bonus_pay' => 'integer',
            'gross_income' => 'integer',
            'tax_exempt_income' => 'integer',
            'taxable_income' => 'integer',
            'insurance_deduction' => 'integer',
            'pit_tax_deduction' => 'integer',
            'late_deduction' => 'integer',
            'advance_deduction' => 'integer',
            'total_deductions' => 'integer',
            'net_salary' => 'integer',
        ];
    }

    public function payrollPeriod()
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }
}
