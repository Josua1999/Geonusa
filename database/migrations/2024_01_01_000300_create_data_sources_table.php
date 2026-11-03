<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data sources table — tracks the provenance and reliability of geothermal data
     * (official, research, verified, estimated, conceptual, unverified).
     */
    public function up(): void
    {
        Schema::create('data_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->comment('official, research, verified, estimated, conceptual, unverified');
            $table->string('organization')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->string('license')->nullable();
            $table->timestamps();

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_sources');
    }
};
