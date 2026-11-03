<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Geothermal manifestations table — surface features indicating subsurface geothermal activity
     * (hot springs, fumaroles, mud pools, altered ground, etc.).
     */
    public function up(): void
    {
        Schema::create('geothermal_manifestations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->foreignId('field_id')->nullable()->constrained('geothermal_fields')->nullOnDelete();
            $table->string('name');
            $table->string('type')
                ->comment('hot_spring, fumarole, mud_pool, altered_ground, steaming_ground, geyser, sinter, travertine, other');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('PostGIS: geometry(Point, 4326)');
            $table->decimal('temperature_c', 6, 2)->nullable();
            $table->decimal('ph', 4, 2)->nullable();
            $table->decimal('flow_rate_lps', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('wkp_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geothermal_manifestations');
    }
};
