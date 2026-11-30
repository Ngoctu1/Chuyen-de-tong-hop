<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->foreignId('kpi_template_id')->constrained('kpi_templates')->restrictOnDelete();
            $table->enum('evaluation_type', ['department', 'manager', 'individual']);
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $table->longText('self_score_details')->nullable();
            $table->longText('official_score_details')->nullable();
            $table->decimal('raw_score', 6, 2)->default(0.00);
            $table->decimal('department_score_snapshot', 6, 2)->default(0.00);
            $table->decimal('final_combined_kpi', 6, 2)->default(0.00);
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->enum('status', ['draft', 'self_submitted', 'evaluated'])->default('draft');
            $table->timestamps();
        });

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX uq_kpi_evaluations_scope ON kpi_evaluations (kpi_period_id, evaluation_type, department_id, IFNULL(employee_id, 0))');
        } elseif ($driver === 'mysql') {
            $serverVersion = (string) DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);
            if (!stripos($serverVersion, 'mariadb')) {
                DB::statement('CREATE UNIQUE INDEX uq_kpi_evaluations_scope ON kpi_evaluations (kpi_period_id, evaluation_type, department_id, (IFNULL(employee_id, 0)))');
            } else {
                Schema::table('kpi_evaluations', function (Blueprint $table) {
                    $table->unique(['kpi_period_id', 'evaluation_type', 'department_id', 'employee_id'], 'uq_kpi_evaluations_scope');
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_evaluations');
    }
};
