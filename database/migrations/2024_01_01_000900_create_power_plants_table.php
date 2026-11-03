<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Power plants table — geothermal power generation facilities linked to WKP areas.
     */
    public function up(): void
    {
        Schema::create('power_plants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('geometry')->nullable()->comment('PostGIS: geometry(Point, 4326)');
            $table->decimal('installed_capacity_mw', 10, 2)->nullable();
            $table->string('type')->nullable()
                ->comment('single_flash, double_flash, triple_flash, dry_steam, binary, combined_cycle, hybrid');
            $table->string('status')->default('planning')
                ->comment('planning, construction, operational, decommissioned');
            $table->date('commercial_operation_date')->nullable();
            $table->foreignId('developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->text('description')->nullable();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('wkp_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('power_plants');
    }
};
