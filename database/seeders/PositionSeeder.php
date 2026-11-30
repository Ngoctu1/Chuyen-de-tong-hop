<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            ['code' => 'CV-GD', 'name' => 'Giám đốc', 'description' => 'Giám đốc điều hành công ty'],
            ['code' => 'CV-TP', 'name' => 'Trưởng phòng', 'description' => 'Quản lý điều hành cấp phòng ban'],
            ['code' => 'CV-HR', 'name' => 'Chuyên viên Nhân sự', 'description' => 'Thực hiện nghiệp vụ hành chính nhân sự'],
            ['code' => 'CV-DEV', 'name' => 'Lập trình viên', 'description' => 'Phát triển và bảo trì phần mềm'],
            ['code' => 'CV-SALE', 'name' => 'Nhân viên kinh doanh', 'description' => 'Tư vấn khách hàng và phát triển doanh số'],
            ['code' => 'CV-ACC', 'name' => 'Kế toán viên', 'description' => 'Nghiệp vụ kế toán tổng hợp và thanh toán'],
        ];

        foreach ($positions as $pos) {
            Position::updateOrCreate(
                ['code' => $pos['code']],
                [
                    'name' => $pos['name'],
                    'description' => $pos['description'],
                    'status' => 'active',
                ]
            );
        }
    }
}
