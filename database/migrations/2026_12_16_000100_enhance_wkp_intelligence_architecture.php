<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend existing WKP intelligence architecture to support:
     * - Interactive historical/expansion timeline per WKP
     * - Legal basis, designation date, permit holder vs developer vs operator
     * - Separated SNI resource/reserve classifications & annual energy production
     * - Toggleable GIS spatial feature layers (faults, structures, conservation, etc.)
     * - Unit-level ownership/location, project stage/target COD, and document repository metadata
     */
    public function up(): void
    {
        Schema::table('wkp', function (Blueprint $table) {
            $table->string('legal_basis')->nullable()->after('project_phase');
            $table->date('designation_date')->nullable()->after('legal_basis');
            $table->string('permit_holder')->nullable()->after('operator_id');
            $table->string('concession_scheme')->nullable()->after('permit_holder');
            $table->string('partners_info')->nullable()->after('concession_scheme');

            // Resource & Reserve Classification (SNI / ESDM / PSDMBP — never conflated)
            $table->string('resource_classification_standard')->nullable()->after('proven_potential_mwe');
            $table->decimal('speculative_resource_mwe', 10, 2)->nullable()->after('resource_classification_standard');
            $table->decimal('hypothetical_resource_mwe', 10, 2)->nullable()->after('speculative_resource_mwe');
            $table->decimal('possible_reserve_mwe', 10, 2)->nullable()->after('hypothetical_resource_mwe');
            $table->decimal('probable_reserve_mwe', 10, 2)->nullable()->after('possible_reserve_mwe');
            $table->decimal('proven_reserve_mwe', 10, 2)->nullable()->after('probable_reserve_mwe');
            $table->decimal('expansion_potential_mwe', 10, 2)->nullable()->after('proven_reserve_mwe');
            $table->unsignedSmallInteger('resource_data_year')->nullable()->after('expansion_potential_mwe');
            $table->text('resource_source_note')->nullable()->after('resource_data_year');

            // Structured Geological & Energy Production Profiles
            $table->json('geology_profile')->nullable()->after('resource_source_note');
            $table->json('production_profile')->nullable()->after('geology_profile');
        });

        Schema::table('power_plant_units', function (Blueprint $table) {
            $table->string('owner_name')->nullable()->after('type');
            $table->string('location_name')->nullable()->after('owner_name');
            $table->string('photo_url')->nullable()->after('commercial_operation_date');
            $table->string('verification_status')->default('official')->after('photo_url');
            $table->string('source_url')->nullable()->after('verification_status');
        });

        Schema::table('geothermal_wells', function (Blueprint $table) {
            $table->unsignedSmallInteger('drilled_year')->nullable()->after('spud_date');
            $table->string('verification_status')->default('verified')->after('data_source_id');
            $table->string('source_note')->nullable()->after('verification_status');
        });

        Schema::table('geothermal_projects', function (Blueprint $table) {
            $table->decimal('capacity_mw', 10, 2)->nullable()->after('status');
            $table->unsignedSmallInteger('target_cod_year')->nullable()->after('capacity_mw');
            $table->unsignedSmallInteger('info_year')->nullable()->after('target_cod_year');
            $table->string('project_stage')->nullable()->after('info_year');
            $table->string('location')->nullable()->after('project_stage');
            $table->string('source_url')->nullable()->after('data_source_id');
            $table->string('verification_status')->default('company_publication')->after('source_url');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->string('category')->nullable()->after('type');
            $table->string('publisher')->nullable()->after('category');
            $table->unsignedSmallInteger('publication_year')->nullable()->after('publisher');
            $table->date('published_date')->nullable()->after('publication_year');
            $table->string('source_url', 600)->nullable()->after('file_path');
            $table->string('access_status')->default('open')->after('access_level');
            $table->string('verification_status')->default('official')->after('data_source_id');

            $table->index('category');
            $table->index('publication_year');
        });

        Schema::table('community_profiles', function (Blueprint $table) {
            $table->json('population_stats')->nullable()->after('population_context');
            $table->text('land_use_context')->nullable()->after('local_economic_activities');
            $table->text('grievance_channel')->nullable()->after('community_engagement_mechanisms');
            $table->text('public_consultation_notes')->nullable()->after('grievance_channel');
            $table->text('production_bonus_notes')->nullable()->after('public_consultation_notes');
            $table->string('verification_status')->default('verified')->after('source');
            $table->string('source_url', 600)->nullable()->after('verification_status');
        });

        Schema::table('environmental_records', function (Blueprint $table) {
            $table->string('amdal_document')->nullable()->after('wkp_id');
            $table->string('proper_rating')->nullable()->after('amdal_document');
            $table->text('air_quality_monitoring')->nullable()->after('water_management');
            $table->text('noise_monitoring')->nullable()->after('air_quality_monitoring');
            $table->text('waste_management')->nullable()->after('noise_monitoring');
            $table->text('geothermal_fluid_management')->nullable()->after('waste_management');
            $table->text('land_rehabilitation')->nullable()->after('biodiversity_conservation');
            $table->text('public_monitoring_access')->nullable()->after('mitigation_programs');
            $table->text('public_grievance_followup')->nullable()->after('public_monitoring_access');
            $table->string('verification_status')->default('company_publication')->after('source');
            $table->string('source_url', 600)->nullable()->after('verification_status');
        });

        Schema::create('wkp_timeline_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->unsignedSmallInteger('event_year');
            $table->date('event_date')->nullable();
            $table->string('date_display');
            $table->string('title');
            $table->text('description');
            $table->string('phase')->comment('survey, exploration, legal, field_development, infrastructure, commercial_operation, expansion');
            $table->string('event_status')->default('completed')->comment('completed, ongoing, planned');
            $table->decimal('capacity_mw', 10, 2)->nullable();
            $table->string('photo_url')->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url', 600)->nullable();
            $table->string('document_slug')->nullable();
            $table->string('verification_status')->default('official');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['wkp_id', 'event_year', 'sort_order']);
            $table->index('phase');
            $table->index('event_status');
        });

        Schema::create('wkp_spatial_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wkp_id')->constrained('wkp')->cascadeOnDelete();
            $table->string('layer_key')->comment('admin_boundary, geology_structure, fault, conservation_zone');
            $table->string('name');
            $table->string('feature_type')->nullable();
            $table->text('geometry');
            $table->json('properties')->nullable();
            $table->string('source_name')->nullable();
            $table->string('verification_status')->default('scientific_publication');
            $table->timestamps();

            $table->index(['wkp_id', 'layer_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wkp_spatial_features');
        Schema::dropIfExists('wkp_timeline_events');

        Schema::table('environmental_records', function (Blueprint $table) {
            $table->dropColumn([
                'amdal_document', 'proper_rating', 'air_quality_monitoring', 'noise_monitoring',
                'waste_management', 'geothermal_fluid_management', 'land_rehabilitation',
                'public_monitoring_access', 'public_grievance_followup', 'verification_status', 'source_url',
            ]);
        });

        Schema::table('community_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'population_stats', 'land_use_context', 'grievance_channel',
                'public_consultation_notes', 'production_bonus_notes', 'verification_status', 'source_url',
            ]);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['publication_year']);
            $table->dropColumn([
                'category', 'publisher', 'publication_year', 'published_date',
                'source_url', 'access_status', 'verification_status',
            ]);
        });

        Schema::table('geothermal_projects', function (Blueprint $table) {
            $table->dropColumn([
                'capacity_mw', 'target_cod_year', 'info_year', 'project_stage',
                'location', 'source_url', 'verification_status',
            ]);
        });

        Schema::table('geothermal_wells', function (Blueprint $table) {
            $table->dropColumn(['drilled_year', 'verification_status', 'source_note']);
        });

        Schema::table('power_plant_units', function (Blueprint $table) {
            $table->dropColumn(['owner_name', 'location_name', 'photo_url', 'verification_status', 'source_url']);
        });

        Schema::table('wkp', function (Blueprint $table) {
            $table->dropColumn([
                'legal_basis', 'designation_date', 'permit_holder', 'concession_scheme', 'partners_info',
                'resource_classification_standard', 'speculative_resource_mwe', 'hypothetical_resource_mwe',
                'possible_reserve_mwe', 'probable_reserve_mwe', 'proven_reserve_mwe', 'expansion_potential_mwe',
                'resource_data_year', 'resource_source_note', 'geology_profile', 'production_profile',
            ]);
        });
    }
};
