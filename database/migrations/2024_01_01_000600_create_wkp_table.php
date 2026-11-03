<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WKP (Wilayah Kerja Panas Bumi) table — geothermal working areas defined by
     * the Indonesian government. Central entity linking fields, wells, plants, and projects.
     */
    public function up(): void
    {
        Schema::create('wkp', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->nullable()->unique()->comment('WKP code');
            $table->string('province');
            $table->string('regency')->nullable()->comment('kabupaten/kota');
            $table->string('island')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('GeoJSON. PostGIS: geometry(Polygon, 4326)');
            $table->decimal('area_km2', 12, 4)->nullable();
            $table->string('development_status')->default('unverified')
                ->comment('identification, preliminary_survey, exploration, feasibility_study, development, construction, operation, inactive, unverified');
            $table->string('project_phase')->nullable();
            $table->foreignId('developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->integer('elevation_m')->nullable();
            $table->string('reservoir_type')->nullable();
            $table->decimal('estimated_potential_mwe', 10, 2)->nullable();
            $table->decimal('proven_potential_mwe', 10, 2)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->string('source_url')->nullable();
            $table->date('source_date')->nullable();
            $table->string('verification_status')->default('unverified')
                ->comment('official, verified, reviewed, unverified, estimated, conceptual');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('code');
            $table->index('province');
            $table->index('development_status');
            $table->index('verification_status');
            $table->index('published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wkp');
    }
};
