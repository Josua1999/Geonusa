<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Geothermal wells table — exploration, production, injection, and monitoring wells
     * drilled within geothermal working areas.
     */
    public function up(): void
    {
        Schema::create('geothermal_wells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->foreignId('field_id')->nullable()->constrained('geothermal_fields')->nullOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('well_type')->comment('exploration, delineation, production, injection, monitoring');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('GeoJSON point. PostGIS: geometry(Point, 4326)');
            $table->decimal('depth_m', 8, 2)->nullable();
            $table->string('status')->nullable()->comment('active, inactive, abandoned, planned, drilling');
            $table->date('spud_date')->nullable();
            $table->date('completion_date')->nullable();
            $table->decimal('temperature_c', 6, 2)->nullable();
            $table->decimal('pressure_bar', 8, 2)->nullable();
            $table->decimal('flow_rate_tph', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('wkp_id');
            $table->index('field_id');
            $table->index('well_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geothermal_wells');
    }
};
