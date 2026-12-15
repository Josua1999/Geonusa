<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Centralized media overrides for WKP & PowerPlant (PLTP) entities.
     * Single source of truth consumed across Home, WKP Explorer, Geothermal Atlas, and Power Plants.
     */
    public function up(): void
    {
        Schema::create('geothermal_media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('entity_type', 32)->default('wkp')->index();
            $table->unsignedBigInteger('entity_id')->nullable()->index();
            $table->string('image_url', 500);
            $table->string('storage_path', 500)->nullable();
            $table->string('caption', 500)->nullable();
            $table->string('source', 255)->nullable();
            $table->string('plant_name', 255)->nullable();
            $table->decimal('capacity_mw', 10, 2)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geothermal_media_assets');
    }
};
