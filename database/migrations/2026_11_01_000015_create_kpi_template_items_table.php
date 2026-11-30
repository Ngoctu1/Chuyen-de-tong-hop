<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $table->string('criterion_name', 255);
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_template_items');
    }
};
