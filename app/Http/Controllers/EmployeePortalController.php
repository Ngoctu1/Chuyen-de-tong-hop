<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use Illuminate\Http\Request;

class EmployeePortalController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user()->load([
            'role',
            'employee.department.manager',
            'employee.managedDepartments',
            'employee.position',
            'employee.employeeDocuments',
            'employee.activeContract',
            'employee.leaveBalances' => fn ($q) => $q->where('year', now()->year),
        ]);

        return view('user.profile.index', [
            'user' => $user,
            'employee' => $user->employee,
            'documents' => $user->employee?->employeeDocuments ?? collect(),
            'leaveBalance' => $user->employee?->leaveBalances->first(),
        ]);
    }

    public function contracts(Request $request)
    {
        $employee = $request->user()->employee;

        $contracts = $employee
            ? $employee->contracts()
                ->whereIn('status', [Contract::STATUS_APPROVED, Contract::STATUS_TERMINATED])
                ->latest('effective_from')
                ->paginate(15)
            : collect();

        return view('user.contract.index', compact('contracts'));
    }
}
