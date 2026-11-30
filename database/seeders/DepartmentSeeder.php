<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        // Bước 1/3 khởi tạo DB: Tạo danh mục phòng ban với manager_employee_id = null tạm thời
        $departments = [
            [
                'code' => 'PB-BGD',
                'name' => 'Ban Giám đốc',
                'description' => 'Ban điều hành và phê duyệt chiến lược công ty',
            ],
            [
                'code' => 'PB-HCNS',
                'name' => 'Phòng Hành chính - Nhân sự',
                'description' => 'Quản trị nguồn nhân lực, hợp đồng, chấm công, KPI và tiền lương',
            ],
            [
                'code' => 'PB-CNTT',
                'name' => 'Phòng Công nghệ thông tin',
                'description' => 'Phát triển phần mềm và vận hành hạ tầng kỹ thuật',
            ],
            [
                'code' => 'PB-KD',
                'name' => 'Phòng Kinh doanh',
                'description' => 'Phát triển thị trường, tư vấn và chăm sóc khách hàng',
            ],
            [
                'code' => 'PB-KT',
                'name' => 'Phòng Kế toán',
                'description' => 'Quản lý tài chính, hạch toán chi phí lương và thuế',
            ],
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(
                ['code' => $dept['code']],
                [
                    'name' => $dept['name'],
                    'manager_employee_id' => null,
                    'description' => $dept['description'],
                    'status' => 'active',
                ]
            );
        }
    }
}
