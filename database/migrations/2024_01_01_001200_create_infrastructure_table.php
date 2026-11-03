<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Infrastructure table — pipelines, roads, transmission lines, substations, and other
     * supporting infrastructure within geothermal working areas.
     */
    public function up(): void
    {
        Schema::create('infrastructure', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->foreignId('field_id')->nullable()->constrained('geothermal_fields')->nullOnDelete();
            $table->string('name');
            $table->string('type')
                ->comment('pipeline, road, transmission_line, substation, separator, cooling_tower, wellpad, other');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('PostGIS: geometry(Geometry, 4326)');
            $table->string('status')->nullable();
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
        Schema::dropIfExists('infrastructure');
    }
};
