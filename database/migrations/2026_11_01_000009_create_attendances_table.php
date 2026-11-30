<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->enum('morning_status', ['present', 'late', 'absent', 'paid_leave', 'unpaid_leave', 'sick_bhxh'])->default('absent');
            $table->enum('afternoon_status', ['present', 'late', 'absent', 'paid_leave', 'unpaid_leave', 'sick_bhxh'])->default('absent');
            $table->unsignedSmallInteger('morning_late_minutes')->default(0);
            $table->unsignedSmallInteger('afternoon_late_minutes')->default(0);
            $table->decimal('morning_work_units', 4, 3)->default(0.000);
            $table->decimal('afternoon_work_units', 4, 3)->default(0.000);
            $table->enum('record_status', ['open', 'completed', 'missing_checkout', 'adjusted'])->default('open');
            $table->foreignId('manager_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('manager_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unique(['employee_id', 'work_date']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
