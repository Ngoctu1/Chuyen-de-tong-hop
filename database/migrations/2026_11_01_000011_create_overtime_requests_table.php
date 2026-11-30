<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->date('ot_date');
            $table->enum('day_type', ['weekday', 'weekend', 'holiday']);
            $table->time('start_time')->default('17:00:00');
            $table->time('end_time');
            $table->decimal('registered_hours', 5, 2);
            $table->decimal('approved_hours', 5, 2)->default(0.00);
            $table->decimal('actual_payable_hours', 5, 2)->default(0.00);
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'expired', 'cancelled'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_hr_retro_added')->default(false);
            $table->text('hr_retro_note')->nullable();
            $table->index(['employee_id', 'ot_date']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
