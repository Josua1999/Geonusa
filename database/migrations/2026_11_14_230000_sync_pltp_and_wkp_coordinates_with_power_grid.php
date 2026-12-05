<?php

use Database\Seeders\SyncPltpPowerGridCoordinatesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        SyncPltpPowerGridCoordinatesSeeder::sync();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data synchronization migration; no destructive schema rollback required.
    }
};
