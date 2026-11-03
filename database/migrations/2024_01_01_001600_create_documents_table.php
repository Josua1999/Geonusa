<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documents table — reports, regulations, permits, maps, photos, and other files
     * associated with geothermal working areas.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->nullable()
                ->comment('report, regulation, permit, map, photo, presentation, other');
            $table->text('description')->nullable();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->bigInteger('file_size_bytes')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('access_level')->default('public');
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
        Schema::dropIfExists('documents');
    }
};
