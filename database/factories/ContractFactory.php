<?php

namespace Database\Factories;

use App\Models\{Contract, Employee};
use Illuminate\Database\Eloquent\Factories\Factory;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        return [
            'contract_code' => 'HD' . fake()->unique()->numerify('###'),
            'employee_id' => Employee::factory(),
            'previous_contract_id' => null,
            'contract_type' => 'fixed_term',
            'signed_date' => today()->subDays(7),
            'effective_from' => today(),
            'effective_to' => today()->addYears(2)->subDay(),
            'base_salary' => 12000000,
            'kpi_base_amount' => 3000000,
            'insurance_salary' => 12000000,
            'lunch_allowance' => 500000,
            'other_allowance' => 500000,
            'file_path' => null,
            'status' => Contract::STATUS_DRAFT,
            'submitted_by' => null,
            'hr_reviewed_by' => null,
            'hr_reviewed_at' => null,
            'hr_review_note' => null,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];
    }
}
