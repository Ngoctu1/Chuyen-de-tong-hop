<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_code', 50)->unique();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('previous_contract_id')->nullable()->constrained('contracts')->nullOnDelete();
            $table->enum('contract_type', ['probation', 'fixed_term', 'indefinite']);
            $table->date('signed_date')->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->decimal('base_salary', 15, 2);
            $table->decimal('kpi_base_amount', 15, 2)->default(0.00);
            $table->decimal('insurance_salary', 15, 2)->default(0.00);
            $table->decimal('lunch_allowance', 15, 2)->default(500000.00);
            $table->decimal('other_allowance', 15, 2)->default(0.00);
            $table->string('file_path', 255)->nullable();
            $table->enum('status', [
                'draft',
                'pending_hr_review',
                'hr_returned',
                'pending_approval',
                'rejected',
                'approved',
                'terminated',
            ])->default('draft');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_reviewed_at')->nullable();
            $table->text('hr_review_note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['employee_id', 'status', 'effective_from']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
