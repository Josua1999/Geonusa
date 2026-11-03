<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Research publications table — academic papers, reports, theses, and technical documents
     * related to Indonesian geothermal resources.
     */
    public function up(): void
    {
        Schema::create('research_publications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type')
                ->comment('paper, report, thesis, article, conference_paper, technical_report, book_chapter');
            $table->text('abstract')->nullable();
            $table->json('authors')->nullable();
            $table->string('journal')->nullable();
            $table->string('publisher')->nullable();
            $table->string('doi')->nullable()->unique();
            $table->date('publication_date')->nullable();
            $table->json('keywords')->nullable();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('access_level')->default('public')
                ->comment('public, registered, researcher, partner, restricted');
            $table->integer('citation_count')->default(0);
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('type');
            $table->index('access_level');
            $table->index('wkp_id');
            $table->index('publication_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_publications');
    }
};
