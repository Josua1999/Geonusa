<?php

namespace Database\Seeders;

use App\Models\DataSource;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Generates initial institute organization, super admin, and verified official data sources.
     */
    public function run(): void
    {
        // 1. Institute Organization
        $institute = Organization::firstOrCreate(
            ['slug' => 'geonusa-institute'],
            [
                'name' => 'Geothermal Energy Nusantara Institute (GEONUSA Institute)',
                'slug' => 'geonusa-institute',
                'type' => 'institute',
                'description' => 'Institusi riset dan pengembangan ekosistem data panas bumi nusantara.',
                'website' => 'https://geonusa.org',
                'contact_email' => 'contact@geonusa.org',
            ]
        );

        // 2. Primary Admin Account
        User::firstOrCreate(
            ['email' => 'admin@geonusa.org'],
            [
                'name' => 'GEONUSA Lead Architect',
                'email' => 'admin@geonusa.org',
                'password' => Hash::make('GeonusaAdmin2026!'),
                'role' => User::ROLE_ADMIN,
                'organization_id' => $institute->id,
                'email_verified_at' => now(),
            ]
        );

        // 3. Official Verified Data Sources (Provenance)
        $sources = [
            [
                'name' => 'Basis Data Geotermal Nasional',
                'slug' => 'ditjen-ebtke-esdm',
                'type' => 'official',
                'organization' => 'Direktorat Panas Bumi & Konsesi Energi Terbarukan',
                'url' => 'https://ebtke.esdm.go.id',
                'description' => 'Data resmi penetapan Wilayah Kerja Panas Bumi (WKP), regulasi lelang, dan kapasitas terpasang PLTP nasional.',
                'license' => 'Open Government Data / Public Record',
            ],
            [
                'name' => 'Badan Geologi — PSDMBP',
                'slug' => 'badan-geologi-psdmbp',
                'type' => 'official',
                'organization' => 'Pusat Sumber Daya Mineral Batubara dan Panas Bumi',
                'url' => 'https://psdg.geologi.esdm.go.id',
                'description' => 'Hasil survei geosains (geologi, geokimia, geofisika) dan neraca sumber daya dan cadangan panas bumi Indonesia.',
                'license' => 'Open Government Data',
            ],
            [
                'name' => 'GEONUSA Field Research Group',
                'slug' => 'geonusa-research',
                'type' => 'verified',
                'organization' => 'GEONUSA Institute',
                'url' => 'https://geonusa.org/research',
                'description' => 'Hasil verifikasi lapangan, survei koordinat GPS mandiri, dan studi pustaka mendalam oleh tim peneliti GEONUSA.',
                'license' => 'Creative Commons Attribution 4.0 International (CC BY 4.0)',
            ],
        ];

        foreach ($sources as $source) {
            DataSource::firstOrCreate(
                ['slug' => $source['slug']],
                $source
            );
        }

        // 4. Authentic Verified WKP Dataset
        $this->call(WkpSeeder::class);
        $this->call(GenesisWkpSeeder::class);

        // 5. Data Intelligence Portfolio (Fields, Wells, PLTP, Infrastructure, Datasets, Research)
        $this->call(DataIntelligenceSeeder::class);

        // 6. Knowledge Platform (Academy, Expeditions, Organizations, Researchers)
        $this->call(KnowledgePlatformSeeder::class);

        // 7. Regional Knowledge Ecosystem (Community, CSR, Environment, 4-Level Learning)
        $this->call(RegionalKnowledgeSeeder::class);

        // 8. Synchronize PLTP & WKP coordinates with kelistrikan dataset
        $this->call(SyncPltpPowerGridCoordinatesSeeder::class);

        // 9. Populate verified timeline, spatial layers, reserves & transparency docs
        $this->call(WkpIntelligenceSeeder::class);
    }
}
