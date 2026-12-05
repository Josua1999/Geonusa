<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regional Knowledge Ecosystem Tables:
     * 1. csr_programs — CSR and community development initiatives
     * 2. community_profiles — People, society, livelihoods, and community dynamics
     * 3. environmental_records — Baseline, water management, biodiversity, and monitoring
     * 4. wkp_learning_modules — Contextual 4-level geothermal learning tied to WKP
     */
    public function up(): void
    {
        // 1. CSR & Community Programs
        Schema::create('csr_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->nullable()->constrained('wkp')->cascadeOnDelete();
            $table->foreignId('developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->string('program_name');
            $table->string('category')->comment('education, health, economic_empowerment, umkm, agriculture, infrastructure, water_access, environmental_conservation, social_cultural');
            $table->string('location_village')->nullable();
            $table->string('location_regency')->nullable();
            $table->string('location_province')->nullable();
            $table->unsignedSmallInteger('implementation_year')->nullable();
            $table->string('target_beneficiaries')->nullable();
            $table->decimal('reported_budget_idr', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('documented_outputs')->nullable();
            $table->text('evaluated_outcomes')->nullable();
            $table->string('evidence_type')->default('company_reported')->comment('company_reported, independently_evaluated, community_perspective');
            $table->string('verification_status')->default('verified')->comment('official, verified, reviewed, unverified');
            $table->string('source')->nullable();
            $table->string('source_url')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('wkp_id');
            $table->index('category');
            $table->index('implementation_year');
            $table->index('evidence_type');
        });

        // 2. People & Society (Community Profiles)
        Schema::create('community_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->text('nearby_villages')->nullable();
            $table->text('administrative_context')->nullable();
            $table->text('population_context')->nullable();
            $table->text('local_economic_activities')->nullable();
            $table->text('stakeholder_relationships')->nullable();
            $table->text('social_dynamics_and_issues')->nullable();
            $table->text('community_engagement_mechanisms')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index('wkp_id');
        });

        // 3. Environmental Records
        Schema::create('environmental_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->text('environmental_baseline')->nullable();
            $table->text('water_management')->nullable();
            $table->text('biodiversity_conservation')->nullable();
            $table->text('land_use_and_zoning')->nullable();
            $table->text('monitoring_findings')->nullable();
            $table->text('mitigation_programs')->nullable();
            $table->unsignedSmallInteger('monitoring_year')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index('wkp_id');
        });

        // 4. WKP Contextual Learning Modules
        Schema::create('wkp_learning_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->comment('1 = Understand, 2 = Explore, 3 = Investigate, 4 = Understand the Impact');
            $table->string('title');
            $table->string('topic')->comment('geology, well, power_plant, csr, environment');
            $table->text('simple_explanation');
            $table->text('deep_explanation')->nullable();
            $table->text('territory_context')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index(['wkp_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wkp_learning_modules');
        Schema::dropIfExists('environmental_records');
        Schema::dropIfExists('community_profiles');
        Schema::dropIfExists('csr_programs');
    }
};
