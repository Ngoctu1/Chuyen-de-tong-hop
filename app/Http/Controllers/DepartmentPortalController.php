<?php

namespace App\Http\Controllers;

use App\Models\{
    Attendance,
    AttendanceExplanation,
    Department,
    Employee,
    KpiEvaluation,
    KpiPeriod,
    LeaveRequest,
    OvertimeRequest
};
use App\Services\{
    AttendanceService,
    AuditLogger,
    KpiEvaluationService,
    LeaveOvertimeService,
    LeaveValidationService
};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\{Rule, ValidationException};

class DepartmentPortalController extends Controller
{
    private function assertDepartmentManager(Request $request): array
    {
        $user = $request->user();
        $managedDeptIds = $user->managedDepartmentIds();

        abort_if(
            empty($managedDeptIds),
            403,
            'Chức năng này chỉ dành riêng cho Trưởng phòng quản lý phòng ban.'
        );

        return [$user, $managedDeptIds];
    }

    /**
     * Tab Quản lý ca làm việc phòng ban dành riêng cho Trưởng phòng tại Cổng User.
     */
    public function shiftBoard(Request $request, AttendanceService $attendanceService)
    {
        [$user, $managedDeptIds] = $this->assertDepartmentManager($request);

        $managedDepartments = Department::whereIn('id', $managedDeptIds)
            ->where('status', 'active')
            ->orderBy('code')
            ->get();

        abort_if($managedDepartments->isEmpty(), 403, 'Phòng ban quản lý hiện không hoạt động.');

        $selectedDeptId = (int) ($request->query('department_id') ?: $managedDepartments->first()->id);
        $department = $managedDepartments->firstWhere('id', $selectedDeptId) ?? $managedDepartments->first();

        Gate::forUser($user)->authorize('accessShiftBoard', [Attendance::class, $department]);

        $workDate = $request->query('work_date', today()->toDateString());
        try {
            $parsedDate = Carbon::parse($workDate)->toDateString();
        } catch (\Throwable) {
            $parsedDate = today()->toDateString();
        }

        $employees = Employee::with('position')
            ->where('department_id', $department->id)
            ->where('employment_status', '!=', 'resigned')
            ->orderBy('employee_code')
            ->get();

        $attendancesByEmployee = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereDate('work_date', $parsedDate)
            ->get()
            ->keyBy('employee_id');

        $isDateLocked = $attendanceService->isDateLocked($parsedDate);

        return view('user.department.shift-board', compact(
            'managedDepartments',
            'department',
            'parsedDate',
            'employees',
            'attendancesByEmployee',
            'isDateLocked'
        ));
    }

    public function updateShift(Request $request, Employee $employee, AttendanceService $attendanceService)
    {
        [$user, $managedDeptIds] = $this->assertDepartmentManager($request);

        abort_unless(
            in_array((int) $employee->department_id, $managedDeptIds, true),
            403,
            'Bạn chỉ được cập nhật ca làm cho nhân viên thuộc phòng ban mình quản lý.'
        );

        $data = $request->validate([
            'work_date' => ['required', 'date_format:Y-m-d'],
            'morning_status' => ['nullable', Rule::in(['present', 'late', 'absent'])],
            'afternoon_status' => ['nullable', Rule::in(['present', 'late', 'absent'])],
            'afternoon_late_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'manager_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $attendanceService->updateShiftException($user, $employee, $data['work_date'], $data);

        return back()->with('success', "Đã cập nhật ca làm ngày {$data['work_date']} cho {$employee->full_name} và lưu Audit Log.");
    }

    /**
     * Xét duyệt đơn từ cấp phòng ban (Nghỉ phép, Làm thêm giờ OT, Giải trình thiếu Check-out) ngay trên Cổng User.
     */
    public function requests(Request $request)
    {
        [$user, $managedDeptIds] = $this->assertDepartmentManager($request);

        $tab = $request->query('tab', 'leaves');
        $statusFilter = $request->query('status', 'pending');

        $leaves = LeaveRequest::with(['employee.position', 'employee.department', 'reviewer.employee'])
            ->whereHas('employee', fn ($q) => $q->whereIn('department_id', $managedDeptIds))
            ->where('employee_id', '!=', (int) $user->employee_id)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->get();

        $overtimes = OvertimeRequest::with(['employee.position', 'employee.department', 'attendance', 'reviewer.employee'])
            ->whereHas('employee', fn ($q) => $q->whereIn('department_id', $managedDeptIds))
            ->where('employee_id', '!=', (int) $user->employee_id)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest('ot_date')
            ->get();

        $explanations = AttendanceExplanation::with(['attendance', 'employee.position', 'employee.department', 'reviewer.employee'])
            ->whereHas('employee', fn ($q) => $q->whereIn('department_id', $managedDeptIds))
            ->where('employee_id', '!=', (int) $user->employee_id)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->get();

        return view('user.department.requests', compact(
            'tab',
            'statusFilter',
            'leaves',
            'overtimes',
            'explanations'
        ));
    }

    public function approveLeave(Request $request, LeaveRequest $leaveRequest, LeaveValidationService $validationService)
    {
        [$user] = $this->assertDepartmentManager($request);
        $this->reviewDepartmentLeave($user, $leaveRequest, 'approved', null, $validationService);

        return back()->with('success', 'Đã phê duyệt đơn nghỉ phép của nhân viên trong phòng.');
    }

    public function rejectLeave(Request $request, LeaveRequest $leaveRequest, LeaveValidationService $validationService)
    {
        [$user] = $this->assertDepartmentManager($request);
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3', 'max:1000']]);
        $this->reviewDepartmentLeave($user, $leaveRequest, 'rejected', $data['rejection_reason'], $validationService);

        return back()->with('success', 'Đã từ chối đơn nghỉ phép và hoàn trả số ngày phép tạm giữ.');
    }

    public function approveOvertime(Request $request, OvertimeRequest $overtimeRequest, LeaveOvertimeService $service)
    {
        [$user] = $this->assertDepartmentManager($request);
        $data = $request->validate(['approved_hours' => ['nullable', 'numeric', 'min:0.5', 'max:16']]);

        $service->reviewOvertime(
            $user,
            $overtimeRequest,
            'approved',
            isset($data['approved_hours']) ? (float) $data['approved_hours'] : null
        );

        return back()->with('success', 'Đã phê duyệt phiếu OT của nhân viên trong phòng.');
    }

    public function rejectOvertime(Request $request, OvertimeRequest $overtimeRequest, LeaveOvertimeService $service)
    {
        [$user] = $this->assertDepartmentManager($request);
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        $service->reviewOvertime($user, $overtimeRequest, 'rejected', null, $data['note']);

        return back()->with('success', 'Đã từ chối phiếu OT.');
    }

    public function approveExplanation(Request $request, AttendanceExplanation $explanation, AttendanceService $attendanceService)
    {
        [$user] = $this->assertDepartmentManager($request);
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);

        $attendanceService->reviewExplanation($user, $explanation, 'approved', $data['review_note'] ?? null);

        return back()->with('success', 'Đã phê duyệt giải trình thiếu Check-out và tự động tính lại công.');
    }

    public function rejectExplanation(Request $request, AttendanceExplanation $explanation, AttendanceService $attendanceService)
    {
        [$user] = $this->assertDepartmentManager($request);
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);

        $attendanceService->reviewExplanation($user, $explanation, 'rejected', $data['review_note']);

        return back()->with('success', 'Đã từ chối đơn giải trình thiếu Check-out.');
    }

    /**
     * Chấm điểm KPI nhân viên dưới quyền dành cho Trưởng phòng trên Cổng User.
     */
    public function kpiIndex(Request $request)
    {
        [$user, $managedDeptIds] = $this->assertDepartmentManager($request);

        $periods = KpiPeriod::orderByDesc('year')->orderByDesc('month')->get();
        $selectedPeriodId = (int) ($request->query('period_id') ?: ($periods->first()?->id ?? 0));
        $selectedPeriod = $periods->firstWhere('id', $selectedPeriodId) ?? $periods->first();

        $evaluations = $selectedPeriod
            ? KpiEvaluation::with(['employee.position', 'department', 'template', 'evaluator'])
                ->where('kpi_period_id', $selectedPeriod->id)
                ->whereIn('department_id', $managedDeptIds)
                ->where('evaluation_type', KpiEvaluation::TYPE_INDIVIDUAL)
                ->where('employee_id', '!=', (int) $user->employee_id)
                ->orderBy('employee_id')
                ->get()
            : collect();

        return view('user.department.kpi-index', compact('periods', 'selectedPeriod', 'evaluations'));
    }

    public function kpiShow(Request $request, KpiEvaluation $evaluation)
    {
        [$user, $managedDeptIds] = $this->assertDepartmentManager($request);

        abort_unless(
            in_array((int) $evaluation->department_id, $managedDeptIds, true)
                && $evaluation->evaluation_type === KpiEvaluation::TYPE_INDIVIDUAL,
            403
        );

        Gate::forUser($user)->authorize('view', $evaluation);
        $evaluation->load(['period', 'template.items', 'department', 'employee.position', 'evaluator']);

        $deptEvaluation = KpiEvaluation::where('kpi_period_id', $evaluation->kpi_period_id)
            ->where('evaluation_type', KpiEvaluation::TYPE_DEPARTMENT)
            ->where('department_id', $evaluation->department_id)
            ->first();

        return view('user.department.kpi-show', compact('evaluation', 'deptEvaluation'));
    }

    public function kpiEvaluate(Request $request, KpiEvaluation $evaluation, KpiEvaluationService $kpiService)
    {
        [$user] = $this->assertDepartmentManager($request);
        Gate::forUser($user)->authorize('officialEvaluate', $evaluation);

        $validated = $request->validate(['scores' => ['required', 'array']]);
        $updated = $kpiService->submitOfficialEvaluation($user, $evaluation, $validated['scores']);

        return redirect()
            ->route('user.dept.kpi.show', $updated)
            ->with('success', "Đã chốt điểm KPI chính thức cho {$updated->employee?->full_name}: {$updated->raw_score}% (Tổng hợp: {$updated->final_combined_kpi}%).");
    }

    private function reviewDepartmentLeave(
        $actor,
        LeaveRequest $leaveRequest,
        string $status,
        ?string $reason,
        LeaveValidationService $validationService
    ): void {
        $leaveRequest->load(['employee.user.role']);
        Gate::forUser($actor)->authorize('approveOrReject', $leaveRequest);

        DB::transaction(function () use ($actor, $leaveRequest, $status, $reason, $validationService) {
            $leaveRequest = LeaveRequest::with('employee')->lockForUpdate()->findOrFail($leaveRequest->id);
            if ($leaveRequest->status !== 'pending') {
                throw ValidationException::withMessages(['leave_request' => 'Đơn nghỉ phép không còn ở trạng thái chờ duyệt.']);
            }

            if ($leaveRequest->leave_type === LeaveRequest::TYPE_ANNUAL && $leaveRequest->employee) {
                $bal = $validationService->getOrCreateBalanceRecord($leaveRequest->employee, (int) $leaveRequest->start_date->year, true);
                $days = (float) $leaveRequest->total_days;
                $bal->update([
                    'pending_days' => max(0.0, round((float) $bal->pending_days - $days, 2)),
                    'used_days' => $status === 'approved' ? round((float) $bal->used_days + $days, 2) : (float) $bal->used_days,
                    'updated_at' => now(),
                ]);
            }

            $old = ['status' => $leaveRequest->status];
            $leaveRequest->update([
                'status' => $status,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $status === 'rejected' ? trim((string) $reason) : null,
            ]);

            if ($status === 'approved') {
                app(LeaveOvertimeService::class)->syncApprovedLeaveToAttendance($leaveRequest);
            }

            AuditLogger::log(
                $status === 'approved' ? 'approve' : 'reject',
                'LeaveRequest',
                $leaveRequest->id,
                $old,
                ['status' => $status, 'reviewed_by' => $actor->id],
                $actor->id,
                $status === 'rejected' ? trim((string) $reason) : null
            );
        }, 3);
    }
}
