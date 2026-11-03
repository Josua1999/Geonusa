<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Power plant units table — individual generating units within a power plant.
     */
    public function up(): void
    {
        Schema::create('power_plant_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('power_plant_id')->constrained('power_plants')->cascadeOnDelete();
            $table->string('name');
            $table->integer('unit_number');
            $table->decimal('capacity_mw', 10, 2)->nullable();
            $table->string('type')->nullable();
            $table->string('status')->nullable()->comment('operational, maintenance, decommissioned, planned');
            $table->date('commercial_operation_date')->nullable();
            $table->timestamps();

            $table->index('power_plant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('power_plant_units');
    }
};
