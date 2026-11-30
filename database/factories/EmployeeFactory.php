<?php

namespace Database\Factories;

use App\Models\{Department, Employee, Position};
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        $hireDate = today();

        return [
            'employee_code' => function () {
                for ($attempt = 0; $attempt < 999; $attempt++) {
                    $code = sprintf('NV%03d', fake()->unique()->numberBetween(1, 999));
                    if (!Employee::where('employee_code', $code)->exists()) {
                        return $code;
                    }
                }
                throw new \RuntimeException('Không còn mã nhân viên mẫu NV001–NV999.');
            },
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(['Nam', 'Nữ']),
            'date_of_birth' => fake()->dateTimeBetween('-45 years', '-20 years')->format('Y-m-d'),
            'citizen_id' => fake()->unique()->numerify('############'),
            'tax_code' => fake()->unique()->numerify('8#########'),
            'social_insurance_no' => fake()->unique()->numerify('##########'),
            'dependents_count' => fake()->numberBetween(0, 2),
            'bank_account_number' => fake()->numerify('10########'),
            'bank_name' => 'Vietcombank - CN Hà Nội',
            'phone' => fake()->unique()->numerify('09########'),
            'personal_email' => fake()->unique()->safeEmail(),
            'work_email' => fake()->unique()->companyEmail(),
            'address' => fake()->address(),
            'avatar' => null,
            'department_id' => fn () => Department::firstOrCreate(
                ['code' => 'PB-IT'],
                ['name' => 'Phòng Công nghệ thông tin', 'status' => 'active']
            )->id,
            'position_id' => fn () => Position::firstOrCreate(
                ['code' => 'CV-NV'],
                ['name' => 'Nhân viên', 'status' => 'active']
            )->id,
            'hire_date' => $hireDate->format('Y-m-d'),
            'employment_status' => 'working',
            'resignation_date' => null,
            'resignation_reason' => null,
        ];
    }
}
