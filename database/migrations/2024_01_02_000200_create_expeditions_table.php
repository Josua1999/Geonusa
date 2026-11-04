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
        Schema::create('expeditions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('theme')->default('Mendekatkan Potensi Panas Bumi pada Pemiliknya');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('province');
            $table->string('island');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('summary');
            $table->longText('field_notes')->nullable();
            $table->longText('scientific_findings')->nullable();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete();
            $table->json('participants')->nullable(); // Team members and researchers
            $table->string('status')->default('completed'); // completed, ongoing, planned
            $table->string('cover_image')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('province');
            $table->index('island');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expeditions');
    }
};

