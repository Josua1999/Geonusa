<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('expedition_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expedition_id')->constrained('expeditions')->cascadeOnDelete();
            $table->string('name');
            $table->integer('order_num')->default(1);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->date('observation_date')->nullable();
            $table->string('manifestation_type')->nullable(); // hot_spring, fumarole, solfatara, altered_ground, crater
            $table->decimal('temperature_c', 6, 2)->nullable();
            $table->decimal('ph', 4, 2)->nullable();
            $table->text('observation_notes')->nullable();
            $table->timestamps();

            $table->index('expedition_id');
            $table->index('order_num');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expedition_stops');
    }
};

