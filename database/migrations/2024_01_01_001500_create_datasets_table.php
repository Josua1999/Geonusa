<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datasets table — downloadable geothermal data packages (geological, geophysical,
     * geochemical, reservoir, spatial, etc.) with access control.
     */
    public function up(): void
    {
        Schema::create('datasets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')
                ->comment('geological, geophysical, geochemical, reservoir, exploration, production, environmental, spatial, other');
            $table->text('description')->nullable();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete();
            $table->string('format')->nullable()
                ->comment('csv, geojson, shapefile, geopackage, pdf, raster, excel, other');
            $table->string('file_path')->nullable();
            $table->bigInteger('file_size_bytes')->nullable();
            $table->json('metadata')->nullable();
            $table->string('access_level')->default('public')
                ->comment('public, registered, researcher, partner, restricted');
            $table->string('version')->nullable();
            $table->integer('download_count')->default(0);
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('type');
            $table->index('access_level');
            $table->index('wkp_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datasets');
    }
};
