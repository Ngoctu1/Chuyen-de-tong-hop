<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            1 => ['name' => Role::ADMIN, 'description' => 'Quản trị viên kỹ thuật hệ thống'],
            2 => ['name' => Role::DIRECTOR, 'description' => 'Ban Giám đốc - Phê duyệt cấp 2 & KPI cấp phòng'],
            3 => ['name' => Role::HR_MANAGER, 'description' => 'Trưởng phòng Nhân sự - Kiểm soát nội bộ cấp 1'],
            4 => ['name' => Role::HR, 'description' => 'Chuyên viên Nhân sự - Tác nghiệp hồ sơ, công, KPI & lương'],
            5 => ['name' => Role::EMPLOYEE, 'description' => 'Nhân viên & Trưởng phòng chuyên môn (nhận diện qua phòng ban)'],
        ];

        foreach ($roles as $id => $data) {
            Role::updateOrCreate(['id' => $id], $data);
        }
    }
}
