<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->restrictOnDelete();
            $table->string('department_name_snapshot', 100);
            $table->string('position_name_snapshot', 100);
            $table->string('bank_info_snapshot', 150)->nullable();
            $table->decimal('actual_worked_days', 5, 2)->default(0.00);
            $table->decimal('paid_leave_days', 5, 2)->default(0.00);
            $table->decimal('payable_days', 5, 2)->default(0.00);
            $table->decimal('unpaid_leave_days', 5, 2)->default(0.00);
            $table->decimal('sick_bhxh_days', 5, 2)->default(0.00);
            $table->unsignedSmallInteger('late_count')->default(0);
            $table->integer('late_minutes')->default(0);
            $table->decimal('ot_weekday_hours', 5, 2)->default(0.00);
            $table->decimal('ot_weekend_hours', 5, 2)->default(0.00);
            $table->decimal('ot_holiday_hours', 5, 2)->default(0.00);
            $table->decimal('ot_hourly_rate', 15, 2)->default(0.00);
            $table->decimal('kpi_individual_pct', 6, 2)->default(0.00);
            $table->decimal('kpi_department_pct', 6, 2)->default(0.00);
            $table->decimal('kpi_combined_pct', 6, 2)->default(0.00);
            $table->decimal('base_salary_snapshot', 15, 0)->default(0);
            $table->decimal('kpi_base_snapshot', 15, 0)->default(0);
            $table->decimal('insurance_salary_snapshot', 15, 0)->default(0);
            $table->unsignedTinyInteger('dependents_snapshot')->default(0);
            $table->decimal('attendance_salary', 15, 0)->default(0);
            $table->decimal('kpi_salary', 15, 0)->default(0);
            $table->decimal('lunch_allowance_pay', 15, 0)->default(0);
            $table->decimal('other_allowance_pay', 15, 0)->default(0);
            $table->decimal('overtime_pay', 15, 0)->default(0);
            $table->decimal('bonus_pay', 15, 0)->default(0);
            $table->decimal('gross_income', 15, 0)->default(0);
            $table->decimal('tax_exempt_income', 15, 0)->default(0);
            $table->decimal('taxable_income', 15, 0)->default(0);
            $table->decimal('insurance_deduction', 15, 0)->default(0);
            $table->decimal('pit_tax_deduction', 15, 0)->default(0);
            $table->decimal('late_deduction', 15, 0)->default(0);
            $table->decimal('advance_deduction', 15, 0)->default(0);
            $table->decimal('total_deductions', 15, 0)->default(0);
            $table->decimal('net_salary', 15, 0)->default(0);
            $table->unique(['payroll_period_id', 'employee_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_details');
    }
};
