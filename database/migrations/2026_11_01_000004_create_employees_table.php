<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 20)->unique();
            $table->string('full_name', 150);
            $table->string('gender', 10)->nullable();
            $table->date('date_of_birth');
            $table->string('citizen_id', 12)->unique();
            $table->string('tax_code', 20)->nullable()->unique();
            $table->string('social_insurance_no', 20)->nullable()->unique();
            $table->unsignedTinyInteger('dependents_count')->default(0);
            $table->string('bank_account_number', 30)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('personal_email', 150)->nullable()->unique();
            $table->string('work_email', 150)->unique();
            $table->string('address', 255)->nullable();
            $table->string('avatar', 255)->nullable();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->date('hire_date');
            $table->enum('employment_status', ['pending', 'working', 'on_leave', 'resigned'])->default('pending')->index();
            $table->date('resignation_date')->nullable();
            $table->text('resignation_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('manager_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['manager_employee_id']);
        });

        Schema::dropIfExists('employees');
    }
};
