<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Geothermal projects table — exploration, development, expansion, and rehabilitation
     * projects associated with geothermal working areas.
     */
    public function up(): void
    {
        Schema::create('geothermal_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->nullable()->comment('exploration, development, expansion, rehabilitation');
            $table->string('status')->nullable()->comment('planned, active, completed, cancelled, suspended');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget_usd', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('wkp_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geothermal_projects');
    }
};
