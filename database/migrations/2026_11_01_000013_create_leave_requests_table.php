<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('leave_type', ['annual', 'sick_bhxh', 'personal_paid', 'unpaid']);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('day_session', ['full_day', 'morning', 'afternoon'])->default('full_day');
            $table->decimal('total_days', 5, 2);
            $table->text('reason');
            $table->string('attachment_path', 255)->nullable();
            $table->boolean('bhxh_verified')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'expired'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['employee_id', 'status', 'start_date']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
