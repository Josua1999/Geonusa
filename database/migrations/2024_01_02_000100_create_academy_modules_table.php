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
        Schema::create('academy_modules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category'); // fundamentals, geology, geophysics, reservoir, drilling, power_plant, policy, economics
            $table->text('summary');
            $table->longText('content')->nullable(); // Educational markdown content
            $table->string('level')->default('beginner'); // beginner, intermediate, advanced
            $table->integer('estimated_minutes')->default(20);
            $table->integer('order_num')->default(1);
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete(); // Case study WKP
            $table->foreignId('dataset_id')->nullable()->constrained('datasets')->nullOnDelete(); // Case study Dataset
            $table->foreignId('research_publication_id')->nullable()->constrained('research_publications')->nullOnDelete(); // Associated paper
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('category');
            $table->index('level');
            $table->index('order_num');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academy_modules');
    }
};

