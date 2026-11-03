<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Geothermal fields table — individual geothermal resource areas within a WKP.
     */
    public function up(): void
    {
        Schema::create('geothermal_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('GeoJSON. PostGIS: geometry(Polygon, 4326)');
            $table->decimal('area_km2', 12, 4)->nullable();
            $table->string('field_type')->nullable()->comment('volcanic, non_volcanic, hybrid');
            $table->string('status')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('wkp_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geothermal_fields');
    }
};
