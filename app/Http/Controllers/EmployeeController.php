<?php

namespace App\Http\Controllers;

use App\Http\Requests\{FilterEmployeesRequest, SaveEmployeeRequest};
use App\Models\{Contract, Department, Employee, LeaveBalance, Position, Role, User};
use App\Services\{AuditLogger, RecordCodeService};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(FilterEmployeesRequest $request)
    {
        $this->authorize('viewAny', Employee::class);

        $viewer = $request->user();
        $filters = $request->validated();

        $employees = Employee::visibleTo($viewer)
            ->with(['department.manager', 'position', 'user.role', 'activeContract'])
            ->when(isset($filters['q']), function ($q) use ($filters) {
                $q->where(function ($sub) use ($filters) {
                    foreach (['employee_code', 'full_name', 'personal_email', 'work_email', 'phone', 'citizen_id', 'tax_code', 'social_insurance_no'] as $field) {
                        $sub->orWhere($field, 'like', '%' . $filters['q'] . '%');
                    }
                });
            });

        foreach (['department_id', 'position_id', 'employment_status'] as $field) {
            if (!empty($filters[$field])) {
                $employees->where($field, $filters[$field]);
            }
        }

        $employees = $employees->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.employee.index', [
            'employees' => $employees,
            'filters' => $filters,
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Employee::class);

        return view('admin.employee.create', $this->options());
    }

    public function store(SaveEmployeeRequest $request, RecordCodeService $codes)
    {
        $this->authorize('create', Employee::class);

        $data = $request->payload();
        $reason = $request->input('reason');
        $uploadedAvatar = $request->file('avatar') ?? $request->file('profile_photo');
        $avatarPath = $uploadedAvatar?->store('employee-profiles', 'local');

        $data['employment_status'] = 'pending';

        try {
            $createCallback = function (string $code) use ($data, $avatarPath, $reason) {
                $employee = Employee::create([
                    ...$data,
                    'employee_code' => $code,
                    'avatar' => $avatarPath,
                ]);

                $employeeRole = Role::where('name', Role::EMPLOYEE)->firstOrFail();

                $user = User::create([
                    'employee_id' => $employee->id,
                    'role_id' => $employeeRole->id,
                    'email' => $employee->work_email,
                    'password' => null,
                    'status' => 'pending_reset',
                ]);

                // Mục 6.2: Tự động khởi tạo quỹ phép năm (leave_balances) theo tỷ lệ tháng làm việc trong năm
                $hireDate = Carbon::parse($employee->hire_date);
                $currentYear = (int) now()->year;
                $targetYear = max($currentYear, (int) $hireDate->year);
                $monthsInYear = (int) $hireDate->year === $targetYear
                    ? max(1, 13 - (int) $hireDate->month)
                    : 12;
                $entitledDays = round((12.0 / 12.0) * $monthsInYear, 2);
                $yearsWorked = max(0, $targetYear - (int) $hireDate->year);
                $seniorityDays = (float) intdiv($yearsWorked, (int) config('attendance.seniority_years_per_extra_day', 5));

                LeaveBalance::create([
                    'employee_id' => $employee->id,
                    'year' => $targetYear,
                    'entitled_days' => $entitledDays,
                    'seniority_days' => $seniorityDays,
                    'pending_days' => 0.00,
                    'used_days' => 0.00,
                    'updated_at' => now(),
                ]);

                AuditLogger::log('create', 'Employee', $employee->id, null, $employee->toArray(), null, $reason);
                AuditLogger::log('create', 'User', $user->id, null, [
                    'employee_id' => $employee->id,
                    'email' => $user->email,
                    'role_id' => $user->role_id,
                    'status' => $user->status,
                ]);

                return $employee;
            };

            if (!empty($data['employee_code'])) {
                $employee = DB::transaction(fn () => $createCallback(strtoupper(trim($data['employee_code']))), 3);
            } else {
                $employee = $codes->employee($createCallback);
            }
        } catch (\Throwable $e) {
            if ($avatarPath) {
                Storage::disk('local')->delete($avatarPath);
            }
            throw $e;
        }

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Đã tạo hồ sơ nhân sự, tài khoản chờ kích hoạt và khởi tạo quỹ phép năm. Hãy tạo hợp đồng lao động để gửi liên kết kích hoạt.');
    }

    public function show(Request $request, Employee $employee)
    {
        $employee = Employee::visibleTo($request->user())
            ->with([
                'department.manager',
                'managedDepartments',
                'position',
                'user.role',
                'employeeDocuments.uploader',
                'contracts' => fn ($q) => $q->with(['hrReviewer.employee', 'approver.employee'])->latest('id'),
                'activeContract',
                'leaveBalances' => fn ($q) => $q->orderByDesc('year'),
            ])
            ->findOrFail($employee->id);

        $this->authorize('view', $employee);

        $hasApprovedContract = $employee->contracts->contains('status', Contract::STATUS_APPROVED);

        return view('admin.employee.show', compact('employee', 'hasApprovedContract'));
    }

    public function edit(Request $request, Employee $employee)
    {
        $employee = Employee::visibleTo($request->user())->with('user.role')->findOrFail($employee->id);
        $this->authorize('update', $employee);

        return view('admin.employee.edit', ['employee' => $employee, ...$this->options($employee)]);
    }

    public function update(SaveEmployeeRequest $request, Employee $employee)
    {
        $actor = $request->user();
        $employee = Employee::visibleTo($actor)->with('user.role')->findOrFail($employee->id);
        $this->authorize('update', $employee);

        $uploadedAvatar = $request->file('avatar') ?? $request->file('profile_photo');
        $newAvatarPath = $uploadedAvatar?->store('employee-profiles', 'local');
        $payload = $request->payload();
        $reason = $request->input('reason');
        unset($payload['employee_code']);

        if ($newAvatarPath) {
            $payload['avatar'] = $newAvatarPath;
        }

        $oldAvatarPath = null;
        try {
            DB::transaction(function () use ($employee, $payload, $reason, &$oldAvatarPath) {
                $employee = Employee::lockForUpdate()->findOrFail($employee->id);

                // Nếu nhân sự đang làm Trưởng phòng của phòng hiện tại thì không cho đổi sang phòng khác khi chưa bổ nhiệm Trưởng phòng thay thế
                if (
                    isset($payload['department_id'])
                    && (int) $payload['department_id'] !== (int) $employee->department_id
                    && Department::where('manager_employee_id', $employee->id)->where('status', 'active')->exists()
                ) {
                    throw ValidationException::withMessages([
                        'department_id' => 'Nhân sự này đang là Trưởng phòng. Vui lòng bổ nhiệm Trưởng phòng mới cho phòng ban hiện tại trước khi điều chuyển phòng.',
                    ]);
                }

                $old = $employee->only(array_keys($payload));
                $oldAvatarPath = $employee->avatar;
                $oldWorkEmail = $employee->work_email;

                $employee->fill($payload);
                if ($employee->isDirty()) {
                    $dirtyKeys = array_keys($employee->getDirty());
                    $oldDiff = array_intersect_key($old, array_flip($dirtyKeys));
                    $newDiff = $employee->only($dirtyKeys);

                    $employee->save();

                    if (isset($payload['work_email']) && $payload['work_email'] !== $oldWorkEmail) {
                        $employee->user()?->update(['email' => $payload['work_email']]);
                    }

                    AuditLogger::log('update', 'Employee', $employee->id, $oldDiff, $newDiff, null, $reason);
                }
            }, 3);
        } catch (\Throwable $e) {
            if ($newAvatarPath) {
                Storage::disk('local')->delete($newAvatarPath);
            }
            throw $e;
        }

        if (
            $newAvatarPath
            && $oldAvatarPath
            && $oldAvatarPath !== $newAvatarPath
            && !Employee::where('avatar', $oldAvatarPath)->exists()
        ) {
            Storage::disk('local')->delete($oldAvatarPath);
        }

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Đã cập nhật hồ sơ nhân sự và lưu vết nhật ký hệ thống.');
    }

    public function resign(Request $request, Employee $employee)
    {
        $actor = $request->user();
        $employee = Employee::visibleTo($actor)->with('user.role')->findOrFail($employee->id);
        $this->authorize('update', $employee);

        $data = $request->validate([
            'resignation_date' => ['required', 'date_format:Y-m-d'],
            'resignation_reason' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);

            if (Department::where('manager_employee_id', $employee->id)->where('status', 'active')->exists()) {
                throw ValidationException::withMessages([
                    'resignation_reason' => 'Nhân sự này đang là Trưởng phòng của phòng ban hoạt động. Vui lòng bổ nhiệm Trưởng phòng thay thế trước khi xác nhận nghỉ việc.',
                ]);
            }

            $oldData = $employee->only(['employment_status', 'resignation_date', 'resignation_reason']);
            $newData = [
                'employment_status' => 'resigned',
                'resignation_date' => $data['resignation_date'],
                'resignation_reason' => $data['resignation_reason'],
            ];

            $employee->update($newData);

            // Chấm dứt hợp đồng đang hiệu lực và khóa quyền đăng nhập nhưng giữ nguyên lịch sử
            $employee->contracts()
                ->where('status', Contract::STATUS_APPROVED)
                ->update([
                    'status' => Contract::STATUS_TERMINATED,
                    'effective_to' => $data['resignation_date'],
                ]);

            $employee->user()?->update([
                'status' => 'locked',
                'activation_token' => null,
                'token_expires_at' => null,
                'remember_token' => null,
            ]);

            AuditLogger::log('resign', 'Employee', $employee->id, $oldData, $newData, null, $data['resignation_reason']);
        }, 3);

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Đã xác nhận nhân sự nghỉ việc, chấm dứt hợp đồng hiện hành và khóa tài khoản đăng nhập.');
    }

    public function photo(Request $request, Employee $employee): StreamedResponse
    {
        $this->authorize('view', $employee);
        abort_unless($employee->avatar && Storage::disk('local')->exists($employee->avatar), 404);

        return Storage::disk('local')->response($employee->avatar);
    }

    public function destroy(Request $request, Employee $employee)
    {
        $actor = $request->user();
        $employee = Employee::visibleTo($actor)->findOrFail($employee->id);

        if (!$actor->can('delete', $employee)) {
            return back()->withErrors([
                'employee' => 'Không được xóa cứng hồ sơ nhân sự đã phát sinh hợp đồng, chấm công, KPI, bảng lương hoặc đang làm Trưởng phòng.',
            ]);
        }

        DB::transaction(function () use ($employee) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);
            $old = $employee->toArray();
            $employee->user()?->delete();
            $employee->delete();
            AuditLogger::log('delete', 'Employee', $employee->id, $old, null);
        });

        return redirect()->route('employees.index')->with('success', 'Đã xóa hồ sơ nhân sự nháp chưa phát sinh lịch sử.');
    }

    private function options(?Employee $employee = null): array
    {
        return [
            'departments' => Department::where('status', 'active')
                ->when($employee, fn ($q) => $q->orWhere('id', $employee->department_id))
                ->orderBy('name')
                ->get(),
            'positions' => Position::where('status', 'active')
                ->when($employee, fn ($q) => $q->orWhere('id', $employee->position_id))
                ->orderBy('name')
                ->get(),
        ];
    }
}
