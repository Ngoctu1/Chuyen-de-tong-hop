<?php

namespace Database\Seeders;

use App\Models\{Contract, Department, Employee, EmployeeDocument, LeaveBalance, Position, Role, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $roles = Role::pluck('id', 'name');
            $depts = Department::pluck('id', 'code');
            $positions = Position::pluck('id', 'code');

            // 1. Tài khoản Admin kỹ thuật (employee_id = NULL)
            User::updateOrCreate(
                ['email' => 'admin@company.com'],
                [
                    'employee_id' => null,
                    'role_id' => $roles[Role::ADMIN],
                    'password' => Hash::make('password'),
                    'status' => 'active',
                    'activation_token' => null,
                    'token_expires_at' => null,
                ]
            );

            // Bước 2/3: Khởi tạo hồ sơ nhân sự (Director, HR Manager, HR, Trưởng phòng chuyên môn & Nhân viên)
            $staffSeed = [
                [
                    'code' => 'NV001',
                    'full_name' => 'Nguyễn Văn Giám Đốc',
                    'gender' => 'Nam',
                    'dob' => '1980-05-15',
                    'citizen_id' => '001080000001',
                    'tax_code' => '8000000001',
                    'bhxh' => '0120000001',
                    'dependents' => 2,
                    'bank_no' => '1010000001',
                    'bank_name' => 'Vietcombank - CN Sở Giao Dịch',
                    'phone' => '0901000001',
                    'personal_email' => 'director.personal@gmail.com',
                    'work_email' => 'director@company.com',
                    'address' => 'Quận Ba Đình, Hà Nội',
                    'dept_code' => 'PB-BGD',
                    'pos_code' => 'CV-GD',
                    'hire_date' => '2020-01-01',
                    'emp_status' => 'working',
                    'role' => Role::DIRECTOR,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD001',
                        'type' => 'indefinite',
                        'from' => '2020-01-01',
                        'to' => null,
                        'base' => 40000000,
                        'kpi' => 0,
                        'bhxh_sal' => 36000000,
                        'lunch' => 500000,
                        'other' => 3000000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV002',
                    'full_name' => 'Trần Thị Trưởng Phòng NS',
                    'gender' => 'Nữ',
                    'dob' => '1988-08-20',
                    'citizen_id' => '001088000002',
                    'tax_code' => '8000000002',
                    'bhxh' => '0120000002',
                    'dependents' => 1,
                    'bank_no' => '1010000002',
                    'bank_name' => 'Vietcombank - CN Cầu Giấy',
                    'phone' => '0901000002',
                    'personal_email' => 'hrmanager.personal@gmail.com',
                    'work_email' => 'hrmanager@company.com',
                    'address' => 'Quận Cầu Giấy, Hà Nội',
                    'dept_code' => 'PB-HCNS',
                    'pos_code' => 'CV-TP',
                    'hire_date' => '2021-03-01',
                    'emp_status' => 'working',
                    'role' => Role::HR_MANAGER,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD002',
                        'type' => 'indefinite',
                        'from' => '2021-03-01',
                        'to' => null,
                        'base' => 22000000,
                        'kpi' => 5000000,
                        'bhxh_sal' => 22000000,
                        'lunch' => 500000,
                        'other' => 1500000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV003',
                    'full_name' => 'Nguyễn Minh Anh',
                    'gender' => 'Nữ',
                    'dob' => '1996-02-14',
                    'citizen_id' => '001096000003',
                    'tax_code' => '8000000003',
                    'bhxh' => '0120000003',
                    'dependents' => 0,
                    'bank_no' => '1010000003',
                    'bank_name' => 'Vietcombank - CN Ba Đình',
                    'phone' => '0905000003',
                    'personal_email' => 'minhanh.personal@gmail.com',
                    'work_email' => 'hr@company.com',
                    'address' => 'Quận Ba Đình, Hà Nội',
                    'dept_code' => 'PB-HCNS',
                    'pos_code' => 'CV-HR',
                    'hire_date' => '2023-01-15',
                    'emp_status' => 'working',
                    'role' => Role::HR,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD003',
                        'type' => 'fixed_term',
                        'from' => '2025-01-15',
                        'to' => '2027-01-14',
                        'base' => 13000000,
                        'kpi' => 3000000,
                        'bhxh_sal' => 13000000,
                        'lunch' => 500000,
                        'other' => 500000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV004',
                    'full_name' => 'Đỗ Gia Hân',
                    'gender' => 'Nữ',
                    'dob' => '1991-12-18',
                    'citizen_id' => '001091000004',
                    'tax_code' => '8000000004',
                    'bhxh' => '0120000004',
                    'dependents' => 1,
                    'bank_no' => '1010000004',
                    'bank_name' => 'Techcombank - CN Thanh Xuân',
                    'phone' => '0905000004',
                    'personal_email' => 'giahan.personal@gmail.com',
                    'work_email' => 'it.manager@company.com',
                    'address' => 'Quận Thanh Xuân, Hà Nội',
                    'dept_code' => 'PB-CNTT',
                    'pos_code' => 'CV-TP',
                    'hire_date' => '2021-09-01',
                    'emp_status' => 'working',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD004',
                        'type' => 'indefinite',
                        'from' => '2023-09-01',
                        'to' => null,
                        'base' => 25000000,
                        'kpi' => 6000000,
                        'bhxh_sal' => 25000000,
                        'lunch' => 500000,
                        'other' => 1500000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV005',
                    'full_name' => 'Lê Thu Cẩm',
                    'gender' => 'Nữ',
                    'dob' => '1992-11-22',
                    'citizen_id' => '001092000005',
                    'tax_code' => '8000000005',
                    'bhxh' => '0120000005',
                    'dependents' => 1,
                    'bank_no' => '1010000005',
                    'bank_name' => 'MB Bank - CN Hoàn Kiếm',
                    'phone' => '0905000005',
                    'personal_email' => 'thucam.personal@gmail.com',
                    'work_email' => 'sales.manager@company.com',
                    'address' => 'Quận Hoàn Kiếm, Hà Nội',
                    'dept_code' => 'PB-KD',
                    'pos_code' => 'CV-TP',
                    'hire_date' => '2022-04-01',
                    'emp_status' => 'working',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD005',
                        'type' => 'indefinite',
                        'from' => '2024-04-01',
                        'to' => null,
                        'base' => 20000000,
                        'kpi' => 6000000,
                        'bhxh_sal' => 20000000,
                        'lunch' => 500000,
                        'other' => 1200000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV006',
                    'full_name' => 'Phạm Đức Duy',
                    'gender' => 'Nam',
                    'dob' => '1990-09-05',
                    'citizen_id' => '001090000006',
                    'tax_code' => '8000000006',
                    'bhxh' => '0120000006',
                    'dependents' => 2,
                    'bank_no' => '1010000006',
                    'bank_name' => 'BIDV - CN Đống Đa',
                    'phone' => '0905000006',
                    'personal_email' => 'ducduy.personal@gmail.com',
                    'work_email' => 'acc.manager@company.com',
                    'address' => 'Quận Đống Đa, Hà Nội',
                    'dept_code' => 'PB-KT',
                    'pos_code' => 'CV-TP',
                    'hire_date' => '2021-10-01',
                    'emp_status' => 'working',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD006',
                        'type' => 'indefinite',
                        'from' => '2023-10-01',
                        'to' => null,
                        'base' => 21000000,
                        'kpi' => 4000000,
                        'bhxh_sal' => 21000000,
                        'lunch' => 500000,
                        'other' => 1000000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV007',
                    'full_name' => 'Trần Quốc Bảo',
                    'gender' => 'Nam',
                    'dob' => '1997-06-10',
                    'citizen_id' => '001097000007',
                    'tax_code' => '8000000007',
                    'bhxh' => '0120000007',
                    'dependents' => 0,
                    'bank_no' => '1010000007',
                    'bank_name' => 'Techcombank - CN Cầu Giấy',
                    'phone' => '0905000007',
                    'personal_email' => 'quocbao.personal@gmail.com',
                    'work_email' => 'quocbao@company.com',
                    'address' => 'Quận Cầu Giấy, Hà Nội',
                    'dept_code' => 'PB-CNTT',
                    'pos_code' => 'CV-DEV',
                    'hire_date' => '2023-07-01',
                    'emp_status' => 'working',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD007',
                        'type' => 'fixed_term',
                        'from' => '2025-07-01',
                        'to' => '2027-06-30',
                        'base' => 16000000,
                        'kpi' => 4000000,
                        'bhxh_sal' => 16000000,
                        'lunch' => 500000,
                        'other' => 800000,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV008',
                    'full_name' => 'Trần Văn B',
                    'gender' => 'Nam',
                    'dob' => '1998-03-18',
                    'citizen_id' => '001098000008',
                    'tax_code' => '8000000008',
                    'bhxh' => '0120000008',
                    'dependents' => 0,
                    'bank_no' => '1010000008',
                    'bank_name' => 'VietinBank - CN Hai Bà Trưng',
                    'phone' => '0905000008',
                    'personal_email' => 'tranb.personal@gmail.com',
                    'work_email' => 'tranb@company.com',
                    'address' => 'Quận Hai Bà Trưng, Hà Nội',
                    'dept_code' => 'PB-KD',
                    'pos_code' => 'CV-SALE',
                    'hire_date' => '2024-02-01',
                    'emp_status' => 'working',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'active',
                    'contract' => [
                        'code' => 'HD008',
                        'type' => 'fixed_term',
                        'from' => '2025-02-01',
                        'to' => '2027-01-31',
                        'base' => 10000000,
                        'kpi' => 0,
                        'bhxh_sal' => 10000000,
                        'lunch' => 500000,
                        'other' => 0,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV009',
                    'full_name' => 'Cao Bảo Yến',
                    'gender' => 'Nữ',
                    'dob' => '2001-04-12',
                    'citizen_id' => '001201000009',
                    'tax_code' => '8000000009',
                    'bhxh' => null,
                    'dependents' => 0,
                    'bank_no' => '1010000009',
                    'bank_name' => 'VPBank - CN Tây Hồ',
                    'phone' => '0905000009',
                    'personal_email' => 'baoyen.personal@gmail.com',
                    'work_email' => 'baoyen@company.com',
                    'address' => 'Quận Tây Hồ, Hà Nội',
                    'dept_code' => 'PB-CNTT',
                    'pos_code' => 'CV-DEV',
                    'hire_date' => '2026-10-01',
                    'emp_status' => 'pending',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'pending_reset',
                    'contract' => [
                        'code' => 'HD009',
                        'type' => 'probation',
                        'from' => '2026-10-01',
                        'to' => '2026-11-30',
                        'base' => 10000000,
                        'kpi' => 0,
                        'bhxh_sal' => 0,
                        'lunch' => 500000,
                        'other' => 0,
                        'status' => Contract::STATUS_APPROVED,
                    ],
                ],
                [
                    'code' => 'NV010',
                    'full_name' => 'Vũ Ngọc Em',
                    'gender' => 'Nữ',
                    'dob' => '1995-03-30',
                    'citizen_id' => '001095000010',
                    'tax_code' => '8000000010',
                    'bhxh' => '0120000010',
                    'dependents' => 0,
                    'bank_no' => '1010000010',
                    'bank_name' => 'BIDV - CN Cầu Giấy',
                    'phone' => '0905000010',
                    'personal_email' => 'ngocem.personal@gmail.com',
                    'work_email' => 'ngocem@company.com',
                    'address' => 'Quận Nam Từ Liêm, Hà Nội',
                    'dept_code' => 'PB-KT',
                    'pos_code' => 'CV-ACC',
                    'hire_date' => '2021-06-01',
                    'emp_status' => 'resigned',
                    'resignation_date' => '2026-09-30',
                    'resignation_reason' => 'Chuyển nơi cư trú theo gia đình',
                    'role' => Role::EMPLOYEE,
                    'user_status' => 'locked',
                    'contract' => [
                        'code' => 'HD010',
                        'type' => 'fixed_term',
                        'from' => '2024-06-01',
                        'to' => '2026-09-30',
                        'base' => 14000000,
                        'kpi' => 2000000,
                        'bhxh_sal' => 14000000,
                        'lunch' => 500000,
                        'other' => 500000,
                        'status' => Contract::STATUS_TERMINATED,
                    ],
                ],
            ];

            $createdEmployees = [];
            $createdUsers = [];

            foreach ($staffSeed as $row) {
                $emp = Employee::updateOrCreate(
                    ['employee_code' => $row['code']],
                    [
                        'full_name' => $row['full_name'],
                        'gender' => $row['gender'],
                        'date_of_birth' => $row['dob'],
                        'citizen_id' => $row['citizen_id'],
                        'tax_code' => $row['tax_code'],
                        'social_insurance_no' => $row['bhxh'],
                        'dependents_count' => $row['dependents'],
                        'bank_account_number' => $row['bank_no'],
                        'bank_name' => $row['bank_name'],
                        'phone' => $row['phone'],
                        'personal_email' => $row['personal_email'],
                        'work_email' => $row['work_email'],
                        'address' => $row['address'],
                        'department_id' => $depts[$row['dept_code']],
                        'position_id' => $positions[$row['pos_code']],
                        'hire_date' => $row['hire_date'],
                        'employment_status' => $row['emp_status'],
                        'resignation_date' => $row['resignation_date'] ?? null,
                        'resignation_reason' => $row['resignation_reason'] ?? null,
                    ]
                );

                $isPending = $row['user_status'] === 'pending_reset';
                $user = User::updateOrCreate(
                    ['email' => $row['work_email']],
                    [
                        'employee_id' => $emp->id,
                        'role_id' => $roles[$row['role']],
                        'password' => $isPending ? null : Hash::make('password'),
                        'status' => $row['user_status'],
                        'activation_token' => $isPending ? hash('sha256', 'sample-activation-token-' . strtolower($row['code'])) : null,
                        'token_expires_at' => $isPending ? now()->addHours(48) : null,
                    ]
                );

                $createdEmployees[$row['code']] = $emp;
                $createdUsers[$row['code']] = $user;
            }

            // Bước 3/3: Cập nhật manager_employee_id cho toàn bộ phòng ban active (Single Source of Truth)
            $managerMapping = [
                'PB-BGD' => 'NV001',
                'PB-HCNS' => 'NV002',
                'PB-CNTT' => 'NV004',
                'PB-KD' => 'NV005',
                'PB-KT' => 'NV006',
            ];

            foreach ($managerMapping as $deptCode => $empCode) {
                Department::where('code', $deptCode)->update([
                    'manager_employee_id' => $createdEmployees[$empCode]->id,
                ]);
            }

            $directorUser = $createdUsers['NV001'];
            $hrManagerUser = $createdUsers['NV002'];
            $hrUser = $createdUsers['NV003'];

            // Tạo Hợp đồng lao động (duyệt 2 cấp), Tài liệu hồ sơ & Quỹ phép năm (leave_balances)
            $currentYear = (int) now()->year;
            foreach ($staffSeed as $row) {
                $emp = $createdEmployees[$row['code']];
                $c = $row['contract'];

                Contract::updateOrCreate(
                    ['contract_code' => $c['code']],
                    [
                        'employee_id' => $emp->id,
                        'previous_contract_id' => null,
                        'contract_type' => $c['type'],
                        'signed_date' => $c['from'],
                        'effective_from' => $c['from'],
                        'effective_to' => $c['to'],
                        'base_salary' => $c['base'],
                        'kpi_base_amount' => $c['kpi'],
                        'insurance_salary' => $c['bhxh_sal'],
                        'lunch_allowance' => $c['lunch'],
                        'other_allowance' => $c['other'],
                        'file_path' => 'contracts/' . $c['code'] . '.pdf',
                        'status' => $c['status'],
                        'submitted_by' => $hrUser->id,
                        'hr_reviewed_by' => $hrManagerUser->id,
                        'hr_reviewed_at' => $c['from'] . ' 08:30:00',
                        'hr_review_note' => 'Đã đối soát mức lương, phụ cấp và BHXH hợp lệ.',
                        'approved_by' => $directorUser->id,
                        'approved_at' => $c['from'] . ' 09:00:00',
                        'rejection_reason' => null,
                    ]
                );

                EmployeeDocument::updateOrCreate(
                    ['employee_id' => $emp->id, 'doc_type' => EmployeeDocument::TYPE_CCCD],
                    [
                        'title' => 'Bản scan CCCD 2 mặt - ' . $emp->full_name,
                        'file_path' => 'documents/' . strtolower($row['code']) . '_cccd.pdf',
                        'uploaded_by' => $hrUser->id,
                        'created_at' => now(),
                    ]
                );

                $yearsWorked = max(0, $currentYear - (int) substr($row['hire_date'], 0, 4));
                $seniorityDays = intdiv($yearsWorked, 5);
                $entitledDays = $c['type'] === 'probation' ? 2.00 : 12.00;

                LeaveBalance::updateOrCreate(
                    ['employee_id' => $emp->id, 'year' => $currentYear],
                    [
                        'entitled_days' => $entitledDays,
                        'seniority_days' => $seniorityDays,
                        'pending_days' => 0.00,
                        'used_days' => 0.00,
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }
}
