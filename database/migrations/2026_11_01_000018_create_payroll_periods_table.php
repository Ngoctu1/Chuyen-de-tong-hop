<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->decimal('standard_working_days', 4, 1)->default(26.0);
            $table->foreignId('kpi_period_id')->constrained('kpi_periods')->restrictOnDelete();
            $table->foreignId('attendance_locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attendance_locked_at')->nullable();
            $table->longText('config_snapshot')->nullable();
            $table->enum('status', [
                'draft',
                'pending_hr_review',
                'hr_returned',
                'pending_approval',
                'rejected',
                'approved',
                'published',
            ])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_reviewed_at')->nullable();
            $table->text('hr_review_note')->nullable();
            $table->longText('hr_review_snapshot')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unique(['month', 'year']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_periods');
    }
};
