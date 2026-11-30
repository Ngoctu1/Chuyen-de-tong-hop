<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->decimal('individual_weight', 5, 2)->default(70.00);
            $table->decimal('department_weight', 5, 2)->default(30.00);
            $table->decimal('manager_dept_weight', 5, 2)->default(80.00);
            $table->enum('status', ['open', 'scoring', 'pending_manager_review', 'pending_hr_audit', 'locked'])->default('open');
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->unique(['month', 'year']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_periods');
    }
};
