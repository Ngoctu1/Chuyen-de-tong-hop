<?php

namespace Database\Seeders;

use App\Models\{
    Attendance,
    AttendanceExplanation,
    AuditLog,
    Contract,
    Department,
    Employee,
    Holiday,
    KpiEvaluation,
    KpiPeriod,
    KpiTemplate,
    KpiTemplateItem,
    LeaveBalance,
    LeaveRequest,
    OvertimeRequest,
    PayrollAdjustment,
    PayrollDetail,
    PayrollPeriod,
    User
};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HrmWorkflowDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $year = 2026;
            $directorUser = User::where('email', 'director@company.com')->firstOrFail();
            $hrManagerUser = User::where('email', 'hrmanager@company.com')->firstOrFail();
            $hrUser = User::where('email', 'hr@company.com')->firstOrFail();
            $itManagerUser = User::where('email', 'it.manager@company.com')->firstOrFail();
            $salesManagerUser = User::where('email', 'sales.manager@company.com')->firstOrFail();

            $empQuocBao = Employee::where('employee_code', 'NV007')->firstOrFail();
            $empTranB = Employee::where('employee_code', 'NV008')->firstOrFail();
            $deptIt = Department::where('code', 'PB-CNTT')->firstOrFail();
            $deptSales = Department::where('code', 'PB-KD')->firstOrFail();

            // 1. Lịch nghỉ lễ cố định (holidays)
            $holidays = [
                ['date' => "$year-01-01", 'name' => 'Tết Dương lịch'],
                ['date' => "$year-04-26", 'name' => 'Giỗ Tổ Hùng Vương (10/3 Âm lịch)'],
                ['date' => "$year-04-30", 'name' => 'Ngày Giải phóng miền Nam 30/4'],
                ['date' => "$year-05-01", 'name' => 'Ngày Quốc tế Lao động 1/5'],
                ['date' => "$year-09-02", 'name' => 'Ngày Quốc khánh 2/9'],
            ];

            foreach ($holidays as $h) {
                $existingHoliday = Holiday::whereDate('holiday_date', $h['date'])->first();
                if ($existingHoliday) {
                    $existingHoliday->update(['name' => $h['name']]);
                } else {
                    Holiday::create(['holiday_date' => $h['date'], 'name' => $h['name']]);
                }
            }

            // 2. Chấm công 2 buổi (attendances) & Giải trình thiếu Check-out (attendance_explanations)
            $attCompleted = $this->upsertAttendance($empQuocBao->id, "$year-11-16", [
                'check_in' => "$year-11-16 07:52:00",
                'check_out' => "$year-11-16 19:15:00",
                'morning_status' => 'present',
                'afternoon_status' => 'present',
                'morning_late_minutes' => 0,
                'afternoon_late_minutes' => 0,
                'morning_work_units' => 0.500,
                'afternoon_work_units' => 0.500,
                'record_status' => 'completed',
                'ip_address' => '192.168.1.25',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            ]);

            $attMissing = $this->upsertAttendance($empQuocBao->id, "$year-11-17", [
                'check_in' => "$year-11-17 07:55:00",
                'check_out' => null,
                'morning_status' => 'present',
                'afternoon_status' => 'absent',
                'morning_late_minutes' => 0,
                'afternoon_late_minutes' => 0,
                'morning_work_units' => 0.000,
                'afternoon_work_units' => 0.000,
                'record_status' => 'missing_checkout',
                'ip_address' => '192.168.1.25',
            ]);

            AttendanceExplanation::updateOrCreate(
                ['attendance_id' => $attMissing->id, 'employee_id' => $empQuocBao->id],
                [
                    'proposed_check_out' => "$year-11-17 17:10:00",
                    'reason' => 'Đi triển khai nghiệm thu tại văn phòng khách hàng về muộn nên quên bấm Check-out.',
                    'status' => 'pending',
                ]
            );

            // Chấm công mẫu ca chiều đi muộn 20 phút của Trần Văn B (Bảng 3 & Bảng 7 tài liệu)
            $this->upsertAttendance($empTranB->id, "$year-11-18", [
                'check_in' => "$year-11-18 07:50:00",
                'check_out' => "$year-11-18 17:05:00",
                'morning_status' => 'present',
                'afternoon_status' => 'late',
                'morning_late_minutes' => 0,
                'afternoon_late_minutes' => 20,
                'morning_work_units' => 0.500,
                'afternoon_work_units' => 0.500,
                'record_status' => 'adjusted',
                'manager_updated_by' => $salesManagerUser->id,
                'manager_note' => 'Họp khách xong mới vào phòng lúc 13:20',
            ]);

            // 3. Phiếu đăng ký làm thêm giờ (overtime_requests)
            $otExisting = OvertimeRequest::where('employee_id', $empQuocBao->id)
                ->whereDate('ot_date', "$year-11-16")
                ->first();
            $otPayload = [
                'employee_id' => $empQuocBao->id,
                'ot_date' => "$year-11-16",
                'attendance_id' => $attCompleted->id,
                'day_type' => 'weekday',
                'start_time' => '17:00:00',
                'end_time' => '19:00:00',
                'registered_hours' => 2.00,
                'approved_hours' => 2.00,
                'actual_payable_hours' => 2.00,
                'reason' => 'Triển khai bản vá bảo mật hệ thống HRM ngoài giờ hành chính.',
                'status' => 'approved',
                'reviewed_by' => $itManagerUser->id,
                'reviewed_at' => "$year-11-16 18:30:00",
                'is_hr_retro_added' => false,
            ];
            $otExisting ? $otExisting->update($otPayload) : OvertimeRequest::create($otPayload);

            // 4. Đơn xin nghỉ phép & tạm giữ quỹ phép (leave_requests + leave_balances)
            $leaveExisting = LeaveRequest::where('employee_id', $empQuocBao->id)
                ->whereDate('start_date', "$year-11-27")
                ->first();
            $leavePayload = [
                'employee_id' => $empQuocBao->id,
                'start_date' => "$year-11-27",
                'leave_type' => LeaveRequest::TYPE_ANNUAL,
                'end_date' => "$year-11-27",
                'day_session' => LeaveRequest::SESSION_FULL_DAY,
                'total_days' => 1.00,
                'reason' => 'Giải quyết việc gia đình cá nhân.',
                'status' => 'pending',
            ];
            $leaveExisting ? $leaveExisting->update($leavePayload) : LeaveRequest::create($leavePayload);

            LeaveBalance::where('employee_id', $empQuocBao->id)
                ->where('year', $year)
                ->update(['pending_days' => 1.00]);

            // 5. Bộ mẫu biểu mẫu đánh giá KPI 3 cấp (kpi_templates & kpi_template_items, tổng trọng số = 100%)
            $tplDept = KpiTemplate::updateOrCreate(
                ['template_code' => 'KPI-DEPT-GEN', 'version' => 1],
                [
                    'title' => 'Biểu mẫu KPI cấp Phòng ban tiêu chuẩn',
                    'template_level' => KpiTemplate::LEVEL_DEPARTMENT,
                    'department_id' => null,
                    'is_active' => true,
                    'created_by' => $hrUser->id,
                ]
            );

            $this->syncTemplateItems($tplDept->id, [
                ['name' => 'Tỷ lệ hoàn thành mục tiêu kế hoạch tháng của phòng', 'weight' => 50.00, 'order' => 1],
                ['name' => 'Chất lượng phối hợp liên phòng ban & tuân thủ SLA', 'weight' => 30.00, 'order' => 2],
                ['name' => 'Kỷ luật lao động và kiểm soát ngân sách phòng', 'weight' => 20.00, 'order' => 3],
            ]);

            $tplMgr = KpiTemplate::updateOrCreate(
                ['template_code' => 'KPI-MGR-GEN', 'version' => 1],
                [
                    'title' => 'Biểu mẫu KPI năng lực quản lý cấp Trưởng phòng',
                    'template_level' => KpiTemplate::LEVEL_MANAGER,
                    'department_id' => null,
                    'is_active' => true,
                    'created_by' => $hrUser->id,
                ]
            );

            $this->syncTemplateItems($tplMgr->id, [
                ['name' => 'Tổ chức phân công, giám sát ca làm và duyệt đơn đúng hạn', 'weight' => 60.00, 'order' => 1],
                ['name' => 'Đào tạo, đánh giá công bằng và phát triển nhân sự dưới quyền', 'weight' => 40.00, 'order' => 2],
            ]);

            $tplInd = KpiTemplate::updateOrCreate(
                ['template_code' => 'KPI-IND-GEN', 'version' => 1],
                [
                    'title' => 'Biểu mẫu KPI cấp Cá nhân chuyên môn',
                    'template_level' => KpiTemplate::LEVEL_INDIVIDUAL,
                    'department_id' => null,
                    'is_active' => true,
                    'created_by' => $hrUser->id,
                ]
            );

            $this->syncTemplateItems($tplInd->id, [
                ['name' => 'Khối lượng và tiến độ hoàn thành công việc được giao', 'weight' => 50.00, 'order' => 1],
                ['name' => 'Chất lượng chuyên môn và độ chính xác nghiệp vụ', 'weight' => 35.00, 'order' => 2],
                ['name' => 'Ý thức kỷ luật, chủ động phối hợp nhóm', 'weight' => 15.00, 'order' => 3],
            ]);

            // 6. Kỳ đánh giá KPI tháng 10/2026 (đã khóa - locked) & Phiếu chấm điểm mẫu
            $kpiPeriodOct = KpiPeriod::updateOrCreate(
                ['month' => 10, 'year' => $year],
                [
                    'individual_weight' => 70.00,
                    'department_weight' => 30.00,
                    'manager_dept_weight' => 80.00,
                    'status' => KpiPeriod::STATUS_LOCKED,
                    'locked_by' => $hrUser->id,
                    'locked_at' => "$year-11-02 10:00:00",
                ]
            );

            KpiEvaluation::updateOrCreate(
                [
                    'kpi_period_id' => $kpiPeriodOct->id,
                    'evaluation_type' => KpiEvaluation::TYPE_DEPARTMENT,
                    'department_id' => $deptSales->id,
                    'employee_id' => null,
                ],
                [
                    'kpi_template_id' => $tplDept->id,
                    'official_score_details' => [
                        ['criterion' => 'Tỷ lệ hoàn thành mục tiêu kế hoạch tháng của phòng', 'score' => 100, 'weight' => 50],
                        ['criterion' => 'Chất lượng phối hợp liên phòng ban & tuân thủ SLA', 'score' => 100, 'weight' => 30],
                        ['criterion' => 'Kỷ luật lao động và kiểm soát ngân sách phòng', 'score' => 100, 'weight' => 20],
                    ],
                    'raw_score' => 100.00,
                    'department_score_snapshot' => 100.00,
                    'final_combined_kpi' => 100.00,
                    'evaluator_id' => $directorUser->id,
                    'evaluated_at' => "$year-11-01 15:00:00",
                    'status' => KpiEvaluation::STATUS_EVALUATED,
                ]
            );

            KpiEvaluation::updateOrCreate(
                [
                    'kpi_period_id' => $kpiPeriodOct->id,
                    'evaluation_type' => KpiEvaluation::TYPE_INDIVIDUAL,
                    'department_id' => $deptIt->id,
                    'employee_id' => $empQuocBao->id,
                ],
                [
                    'kpi_template_id' => $tplInd->id,
                    'self_score_details' => [
                        ['criterion' => 'Khối lượng và tiến độ hoàn thành công việc được giao', 'score' => 92, 'weight' => 50],
                        ['criterion' => 'Chất lượng chuyên môn và độ chính xác nghiệp vụ', 'score' => 90, 'weight' => 35],
                        ['criterion' => 'Ý thức kỷ luật, chủ động phối hợp nhóm', 'score' => 85, 'weight' => 15],
                    ],
                    'official_score_details' => [
                        ['criterion' => 'Khối lượng và tiến độ hoàn thành công việc được giao', 'score' => 90, 'weight' => 50],
                        ['criterion' => 'Chất lượng chuyên môn và độ chính xác nghiệp vụ', 'score' => 90, 'weight' => 35],
                        ['criterion' => 'Ý thức kỷ luật, chủ động phối hợp nhóm', 'score' => 90, 'weight' => 15],
                    ],
                    'raw_score' => 90.00,
                    'department_score_snapshot' => 85.00,
                    'final_combined_kpi' => 88.50,
                    'evaluator_id' => $itManagerUser->id,
                    'evaluated_at' => "$year-11-01 17:00:00",
                    'status' => KpiEvaluation::STATUS_EVALUATED,
                ]
            );

            // 7. Kỳ lương tháng 10/2026 (published), Thưởng/Tạm ứng & Snapshot Phiếu lương chuẩn (Bảng 7)
            $payrollOct = PayrollPeriod::updateOrCreate(
                ['month' => 10, 'year' => $year],
                [
                    'standard_working_days' => 26.0,
                    'kpi_period_id' => $kpiPeriodOct->id,
                    'attendance_locked_by' => $hrUser->id,
                    'attendance_locked_at' => "$year-11-02 09:00:00",
                    'config_snapshot' => config('payroll'),
                    'status' => PayrollPeriod::STATUS_PUBLISHED,
                    'created_by' => $hrUser->id,
                    'submitted_by' => $hrUser->id,
                    'hr_reviewed_by' => $hrManagerUser->id,
                    'hr_reviewed_at' => "$year-11-03 14:00:00",
                    'hr_review_note' => 'Đã rà soát ngoại lệ chấm công, OT và quỹ lương tháng 10/2026.',
                    'hr_review_snapshot' => ['headcount' => 8, 'status' => 'verified'],
                    'approved_by' => $directorUser->id,
                    'approved_at' => "$year-11-04 09:30:00",
                    'published_at' => "$year-11-04 09:30:00",
                ]
            );

            PayrollAdjustment::updateOrCreate(
                [
                    'payroll_period_id' => $payrollOct->id,
                    'employee_id' => $empQuocBao->id,
                    'adjustment_type' => PayrollAdjustment::TYPE_BONUS,
                ],
                [
                    'amount' => 1000000,
                    'reason' => 'Thưởng hoàn thành vượt tiến độ phân hệ tích hợp dữ liệu.',
                    'status' => 'approved',
                    'created_by' => $hrUser->id,
                    'approved_by' => $directorUser->id,
                    'approved_at' => "$year-11-02 16:00:00",
                ]
            );

            $contractTranB = Contract::where('contract_code', 'HD008')->firstOrFail();
            PayrollDetail::updateOrCreate(
                ['payroll_period_id' => $payrollOct->id, 'employee_id' => $empTranB->id],
                [
                    'contract_id' => $contractTranB->id,
                    'department_name_snapshot' => 'Phòng Kinh doanh',
                    'position_name_snapshot' => 'Nhân viên kinh doanh',
                    'bank_info_snapshot' => '1010000008 - VietinBank - CN Hai Bà Trưng',
                    'actual_worked_days' => 25.50,
                    'paid_leave_days' => 0.00,
                    'payable_days' => 25.50,
                    'unpaid_leave_days' => 0.50,
                    'sick_bhxh_days' => 0.00,
                    'late_count' => 1,
                    'late_minutes' => 20,
                    'ot_weekday_hours' => 0.00,
                    'ot_weekend_hours' => 0.00,
                    'ot_holiday_hours' => 0.00,
                    'ot_hourly_rate' => 48076.92,
                    'kpi_individual_pct' => 100.00,
                    'kpi_department_pct' => 100.00,
                    'kpi_combined_pct' => 100.00,
                    'base_salary_snapshot' => 10000000,
                    'kpi_base_snapshot' => 0,
                    'insurance_salary_snapshot' => 10000000,
                    'dependents_snapshot' => 0,
                    'attendance_salary' => 9807692,
                    'kpi_salary' => 0,
                    'lunch_allowance_pay' => 500000,
                    'other_allowance_pay' => 0,
                    'overtime_pay' => 0,
                    'bonus_pay' => 0,
                    'gross_income' => 10307692,
                    'tax_exempt_income' => 500000,
                    'taxable_income' => 0,
                    'insurance_deduction' => 1050000,
                    'pit_tax_deduction' => 0,
                    'late_deduction' => 50000,
                    'advance_deduction' => 0,
                    'total_deductions' => 1100000,
                    'net_salary' => 9207692,
                ]
            );

            // 8. Nhật ký hệ thống mẫu (audit_logs)
            AuditLog::updateOrCreate(
                [
                    'action' => 'payroll_published',
                    'entity_type' => 'PayrollPeriod',
                    'entity_id' => $payrollOct->id,
                ],
                [
                    'user_id' => $directorUser->id,
                    'old_values' => ['status' => 'pending_approval'],
                    'new_values' => ['status' => 'published'],
                    'reason' => 'Phê duyệt cấp 2 và công bố bảng lương kỳ 10/2026.',
                    'ip_address' => '127.0.0.1',
                    'created_at' => "$year-11-04 09:30:00",
                ]
            );
        });
    }

    private function upsertAttendance(int $employeeId, string $workDate, array $attributes): Attendance
    {
        $existing = Attendance::where('employee_id', $employeeId)
            ->whereDate('work_date', $workDate)
            ->first();

        if ($existing) {
            $existing->update($attributes);

            return $existing;
        }

        return Attendance::create([
            'employee_id' => $employeeId,
            'work_date' => $workDate,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<int, array{name: string, weight: float, order: int}>  $items
     */
    private function syncTemplateItems(int $templateId, array $items): void
    {
        KpiTemplateItem::where('kpi_template_id', $templateId)->delete();
        foreach ($items as $item) {
            KpiTemplateItem::create([
                'kpi_template_id' => $templateId,
                'criterion_name' => $item['name'],
                'description' => null,
                'weight' => $item['weight'],
                'sort_order' => $item['order'],
            ]);
        }
    }
}
