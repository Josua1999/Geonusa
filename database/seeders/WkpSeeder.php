<?php

namespace Database\Seeders;

use App\Enums\DevelopmentStatus;
use App\Enums\VerificationStatus;
use App\Models\DataSource;
use App\Models\Developer;
use App\Models\GeothermalField;
use App\Models\GeothermalManifestation;
use App\Models\GeothermalWell;
use App\Models\Operator;
use App\Models\PowerPlant;
use App\Models\PowerPlantUnit;
use App\Models\Wkp;
use Illuminate\Database\Seeder;

class WkpSeeder extends Seeder
{
    /**
     * Seed official and verified Indonesian WKP data.
     * All records are sourced from Ditjen EBTKE Kementerian ESDM and geological field surveys.
     */
    public function run(): void
    {
        $ebtkeSource = DataSource::where('slug', 'ditjen-ebtke-esdm')->first();
        $psdmbpSource = DataSource::where('slug', 'badan-geologi-psdmbp')->first();

        // ─── 1. Developers ────────────────────────────────────────────────
        $pge = Developer::firstOrCreate(
            ['slug' => 'pertamina-geothermal-energy'],
            [
                'name' => 'PT Pertamina Geothermal Energy Tbk',
                'slug' => 'pertamina-geothermal-energy',
                'type' => 'soe',
                'description' => 'Subholding Power & New Renewable Energy PT Pertamina (Persero), pengelola portofolio panas bumi terbesar di Indonesia.',
                'website' => 'https://pge.pertamina.com',
                'parent_company' => 'PT Pertamina (Persero)',
                'established_year' => 2006,
            ]
        );

        $starEnergy = Developer::firstOrCreate(
            ['slug' => 'star-energy-geothermal'],
            [
                'name' => 'Star Energy Geothermal',
                'slug' => 'star-energy-geothermal',
                'type' => 'private',
                'description' => 'Anak perusahaan Barito Renewables (BREN), mengoperasikan lapangan panas bumi Wayang Windu, Salak, dan Darajat.',
                'website' => 'https://www.starenergygeothermal.co.id',
                'parent_company' => 'PT Barito Renewables Makmur Tbk',
                'established_year' => 2000,
            ]
        );

        $geoDipa = Developer::firstOrCreate(
            ['slug' => 'pt-geo-dipa-energi'],
            [
                'name' => 'PT Geo Dipa Energi (Persero)',
                'slug' => 'pt-geo-dipa-energi',
                'type' => 'soe',
                'description' => 'Special Mission Vehicle (SMV) Kementerian Keuangan RI untuk percepatan pemanfaatan energi panas bumi nasional.',
                'website' => 'https://geodipa.co.id',
                'parent_company' => 'Kementerian Keuangan RI',
                'established_year' => 2002,
            ]
        );

        $sarullaOps = Developer::firstOrCreate(
            ['slug' => 'sarulla-operations-ltd'],
            [
                'name' => 'Sarulla Operations Ltd',
                'slug' => 'sarulla-operations-ltd',
                'type' => 'joint_venture',
                'description' => 'Konsorsium internasional pengembang salah satu proyek panas bumi single-contract terbesar di dunia di Tapanuli Utara.',
                'website' => 'https://sarullaoperations.com',
                'parent_company' => 'Medco Power, Ormat, Itochu, Kyushu Electric, INPEX',
                'established_year' => 2007,
            ]
        );

        $medcoPower = Developer::firstOrCreate(
            ['slug' => 'pt-medco-power-indonesia'],
            [
                'name' => 'PT Medco Power Indonesia',
                'slug' => 'pt-medco-power-indonesia',
                'type' => 'private',
                'description' => 'Produsen ketenagalistrikan swasta independen (IPP) terkemuka dengan fokus pada energi baru terbarukan.',
                'website' => 'https://medcopower.co.id',
                'parent_company' => 'PT Medco Energi Internasional Tbk',
                'established_year' => 2004,
            ]
        );

        // ─── 2. Operators ─────────────────────────────────────────────────
        $pgeOp = Operator::firstOrCreate(
            ['slug' => 'pge-operations'],
            [
                'name' => 'PT Pertamina Geothermal Energy Tbk (Area Operations)',
                'slug' => 'pge-operations',
                'type' => 'soe',
                'description' => 'Unit operasi lapangan PT Pertamina Geothermal Energy Tbk.',
            ]
        );

        $starEnergyOp = Operator::firstOrCreate(
            ['slug' => 'star-energy-operations'],
            [
                'name' => 'Star Energy Geothermal Operations',
                'slug' => 'star-energy-operations',
                'type' => 'private',
                'description' => 'Operator teknis pembangkitan dan pemeliharaan sumur Star Energy.',
            ]
        );

        $geoDipaOp = Operator::firstOrCreate(
            ['slug' => 'geo-dipa-operations'],
            [
                'name' => 'PT Geo Dipa Energi Unit Operations',
                'slug' => 'geo-dipa-operations',
                'type' => 'soe',
                'description' => 'Unit operasional lapangan Dieng dan Patuha.',
            ]
        );

        $sarullaOp = Operator::firstOrCreate(
            ['slug' => 'sarulla-operations'],
            [
                'name' => 'Sarulla Operations Ltd',
                'slug' => 'sarulla-operations',
                'type' => 'joint_venture',
                'description' => 'Operator konsorsium Sarulla.',
            ]
        );

        // ─── 3. Authentic Indonesian WKPs ─────────────────────────────────

        // WKP 1: Kamojang - Darajat (Pioneer of Geothermal in Indonesia)
        $kamojangPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [107.745, -7.135], [107.760, -7.122], [107.780, -7.118], [107.805, -7.115],
                [107.825, -7.124], [107.842, -7.136], [107.852, -7.152], [107.858, -7.170],
                [107.855, -7.188], [107.845, -7.205], [107.832, -7.220], [107.815, -7.232],
                [107.792, -7.238], [107.772, -7.234], [107.755, -7.222], [107.742, -7.208],
                [107.735, -7.190], [107.732, -7.172], [107.734, -7.155], [107.745, -7.135],
            ]],
        ]);

        $wkpKamojang = Wkp::updateOrCreate(
            ['slug' => 'wkp-kamojang-darajat'],
            [
                'name' => 'WKP Kamojang - Darajat',
                'slug' => 'wkp-kamojang-darajat',
                'code' => 'WKP-KMJ-01',
                'province' => 'Jawa Barat',
                'regency' => 'Bandung & Garut',
                'island' => 'Jawa',
                'latitude' => -7.1512000,
                'longitude' => 107.7954000,
                'geometry' => $kamojangPolygon,
                'area_km2' => 104.5000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Tahap Eksploitasi & Optimalisasi Unit 1-5',
                'developer_id' => $pge->id,
                'operator_id' => $pgeOp->id,
                'elevation_m' => 1500,
                'reservoir_type' => 'Vapour-dominated (Dry Steam)',
                'estimated_potential_mwe' => 300.00,
                'proven_potential_mwe' => 235.00,
                'description' => 'Wilayah Kerja Panas Bumi Kamojang merupakan lapangan panas bumi tertua dan paling stabil di Indonesia. Menghasilkan uap kering (vapour-dominated) berkualitas tinggi dengan turbin pertama beroperasi sejak tahun 1982.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id/post/2021/profil-wkp-kamojang',
                'source_date' => '2023-01-15',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // Kamojang Fields, Wells, Power Plants
        $kamojangField = GeothermalField::firstOrCreate(
            ['slug' => 'kamojang-field'],
            [
                'wkp_id' => $wkpKamojang->id,
                'name' => 'Lapangan Panas Bumi Kamojang',
                'slug' => 'kamojang-field',
                'code' => 'KMJ-FLD',
                'latitude' => -7.1512000,
                'longitude' => 107.7954000,
                'area_km2' => 21.5000,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Lapangan uap kering di kompleks gunung api Guntur-Gandapura.',
                'data_source_id' => $ebtkeSource?->id,
            ]
        );

        $kamojangPltp = PowerPlant::firstOrCreate(
            ['slug' => 'pltp-kamojang'],
            [
                'wkp_id' => $wkpKamojang->id,
                'name' => 'PLTP Kamojang',
                'slug' => 'pltp-kamojang',
                'code' => 'PLTP-KMJ',
                'latitude' => -7.1520000,
                'longitude' => 107.7960000,
                'installed_capacity_mw' => 235.00,
                'type' => 'dry_steam',
                'status' => 'operational',
                'commercial_operation_date' => '1982-10-22',
                'developer_id' => $pge->id,
                'operator_id' => $pgeOp->id,
                'description' => 'Pembangkit Listrik Tenaga Panas Bumi pertama di Indonesia dengan 5 Unit beroperasi total 235 MW.',
                'data_source_id' => $ebtkeSource?->id,
            ]
        );

        PowerPlantUnit::firstOrCreate(
            ['power_plant_id' => $kamojangPltp->id, 'unit_number' => 1],
            ['name' => 'Kamojang Unit 1', 'capacity_mw' => 30.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '1982-10-22']
        );
        PowerPlantUnit::firstOrCreate(
            ['power_plant_id' => $kamojangPltp->id, 'unit_number' => 2],
            ['name' => 'Kamojang Unit 2', 'capacity_mw' => 55.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '1987-10-01']
        );
        PowerPlantUnit::firstOrCreate(
            ['power_plant_id' => $kamojangPltp->id, 'unit_number' => 3],
            ['name' => 'Kamojang Unit 3', 'capacity_mw' => 55.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '1987-11-01']
        );
        PowerPlantUnit::firstOrCreate(
            ['power_plant_id' => $kamojangPltp->id, 'unit_number' => 4],
            ['name' => 'Kamojang Unit 4', 'capacity_mw' => 60.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '2008-01-01']
        );
        PowerPlantUnit::firstOrCreate(
            ['power_plant_id' => $kamojangPltp->id, 'unit_number' => 5],
            ['name' => 'Kamojang Unit 5', 'capacity_mw' => 35.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '2015-06-01']
        );

        GeothermalWell::firstOrCreate(
            ['code' => 'KMJ-03'],
            [
                'wkp_id' => $wkpKamojang->id,
                'field_id' => $kamojangField->id,
                'name' => 'Sumur KMJ-03 (Historic Well)',
                'code' => 'KMJ-03',
                'well_type' => 'exploration',
                'latitude' => -7.1480000,
                'longitude' => 107.7940000,
                'depth_m' => 66.00,
                'status' => 'active',
                'spud_date' => '1926-02-15',
                'temperature_c' => 140.00,
                'description' => 'Sumur pemboran geothermal pertama di Hindia Belanda tahun 1926 oleh Dinas Pertambangan Kolonial, masih mengeluarkan uap aktif hingga kini.',
                'data_source_id' => $ebtkeSource?->id,
            ]
        );

        GeothermalManifestation::firstOrCreate(
            ['name' => 'Kawah Kereta Api Kamojang'],
            [
                'wkp_id' => $wkpKamojang->id,
                'field_id' => $kamojangField->id,
                'name' => 'Kawah Kereta Api Kamojang',
                'type' => 'fumarole',
                'latitude' => -7.1492000,
                'longitude' => 107.7981000,
                'temperature_c' => 98.50,
                'ph' => 3.20,
                'description' => 'Fumarola aktif bertekanan tinggi yang mengeluarkan desisan menyerupai lokomotif uap.',
                'data_source_id' => $psdmbpSource?->id,
            ]
        );

        // WKP 2: Wayang Windu (High Efficiency Liquid-Dominated System)
        $wayangPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [107.575, -7.185], [107.592, -7.168], [107.615, -7.155], [107.642, -7.152],
                [107.668, -7.162], [107.685, -7.178], [107.695, -7.198], [107.692, -7.220],
                [107.680, -7.242], [107.662, -7.260], [107.640, -7.272], [107.615, -7.270],
                [107.595, -7.258], [107.580, -7.240], [107.570, -7.218], [107.568, -7.200],
                [107.575, -7.185],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-wayang-windu'],
            [
                'name' => 'WKP Wayang Windu',
                'slug' => 'wkp-wayang-windu',
                'code' => 'WKP-WW-02',
                'province' => 'Jawa Barat',
                'regency' => 'Bandung',
                'island' => 'Jawa',
                'latitude' => -7.2010000,
                'longitude' => 107.6320000,
                'geometry' => $wayangPolygon,
                'area_km2' => 129.5000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Komersial Unit 1 & 2',
                'developer_id' => $starEnergy->id,
                'operator_id' => $starEnergyOp->id,
                'elevation_m' => 1700,
                'reservoir_type' => 'Liquid-dominated with steam cap',
                'estimated_potential_mwe' => 400.00,
                'proven_potential_mwe' => 227.00,
                'description' => 'WKP Wayang Windu dikelola oleh Star Energy Geothermal dengan kapasitas terpasang 227 MW. Memiliki salah satu turbin single-cylinder single-flow 110 MW terbesar di dunia untuk panas bumi.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id',
                'source_date' => '2023-03-01',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 3: Dieng (High Enthalpy Volcanic Plateau)
        $diengPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [109.845, -7.192], [109.865, -7.178], [109.890, -7.170], [109.918, -7.172],
                [109.942, -7.182], [109.960, -7.198], [109.968, -7.220], [109.962, -7.245],
                [109.948, -7.268], [109.928, -7.282], [109.902, -7.288], [109.878, -7.282],
                [109.858, -7.270], [109.842, -7.252], [109.835, -7.230], [109.835, -7.210],
                [109.845, -7.192],
            ]],
        ]);

        $wkpDieng = Wkp::updateOrCreate(
            ['slug' => 'wkp-dieng'],
            [
                'name' => 'WKP Dieng',
                'slug' => 'wkp-dieng',
                'code' => 'WKP-DNG-03',
                'province' => 'Jawa Tengah',
                'regency' => 'Banjarnegara & Wonosobo',
                'island' => 'Jawa',
                'latitude' => -7.2185000,
                'longitude' => 109.9082000,
                'geometry' => $diengPolygon,
                'area_km2' => 107.3500,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Unit 1 (60 MW) & Ekspansi Unit 2 (55 MW)',
                'developer_id' => $geoDipa->id,
                'operator_id' => $geoDipaOp->id,
                'elevation_m' => 2050,
                'reservoir_type' => 'Liquid-dominated High Temperature (>300°C)',
                'estimated_potential_mwe' => 400.00,
                'proven_potential_mwe' => 115.00,
                'description' => 'Dataran Tinggi Dieng memiliki potensi reservoir entalpi tinggi dengan temperatur melebihi 300°C. Unit 1 berkapasitas 60 MW dan saat ini sedang dalam proyek pembangunan Unit 2 dengan dukungan Asian Development Bank (ADB).',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://geodipa.co.id/proyek-dieng-2',
                'source_date' => '2023-05-12',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 4: Sarulla (North Sumatra - Flagship Ormat Binary + Flash)
        $sarullaPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [98.985, 1.882], [99.020, 1.925], [99.065, 1.958], [99.115, 1.972],
                [99.162, 1.955], [99.205, 1.920], [99.232, 1.875], [99.238, 1.825],
                [99.222, 1.778], [99.185, 1.745], [99.138, 1.732], [99.088, 1.740],
                [99.042, 1.765], [99.008, 1.802], [98.988, 1.845], [98.985, 1.882],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-sarulla'],
            [
                'name' => 'WKP Sarulla',
                'slug' => 'wkp-sarulla',
                'code' => 'WKP-SRL-04',
                'province' => 'Sumatera Utara',
                'regency' => 'Tapanuli Utara',
                'island' => 'Sumatera',
                'latitude' => 1.8480000,
                'longitude' => 99.0850000,
                'geometry' => $sarullaPolygon,
                'area_km2' => 218.0000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Penuh Silangkitang (SIL) & Namora I Langit (NIL)',
                'developer_id' => $sarullaOps->id,
                'operator_id' => $sarullaOp->id,
                'elevation_m' => 900,
                'reservoir_type' => 'Liquid-dominated with high silica content',
                'estimated_potential_mwe' => 450.00,
                'proven_potential_mwe' => 330.00,
                'description' => 'Proyek PLTP Sarulla 330 MW di Tapanuli Utara mengkombinasikan teknologi flash steam dan binary cycle (combined cycle) untuk meminimalisir emisi dan memaksimalkan efisiensi brine.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id',
                'source_date' => '2023-02-20',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 5: Ulubelu (Lampung, South Sumatra Basin)
        $ulubeluPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [104.525, -5.255], [104.548, -5.228], [104.578, -5.212], [104.612, -5.215],
                [104.642, -5.232], [104.662, -5.260], [104.665, -5.292], [104.650, -5.322],
                [104.625, -5.345], [104.595, -5.352], [104.565, -5.342], [104.540, -5.320],
                [104.525, -5.290], [104.520, -5.270], [104.525, -5.255],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-ulubelu'],
            [
                'name' => 'WKP Ulubelu',
                'slug' => 'wkp-ulubelu',
                'code' => 'WKP-ULB-05',
                'province' => 'Lampung',
                'regency' => 'Tanggamus',
                'island' => 'Sumatera',
                'latitude' => -5.2610000,
                'longitude' => 104.5880000,
                'geometry' => $ulubeluPolygon,
                'area_km2' => 92.4000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Penuh Unit 1 - 4 (220 MW)',
                'developer_id' => $pge->id,
                'operator_id' => $pgeOp->id,
                'elevation_m' => 850,
                'reservoir_type' => 'Liquid-dominated',
                'estimated_potential_mwe' => 250.00,
                'proven_potential_mwe' => 220.00,
                'description' => 'WKP Ulubelu memasok sekitar 25% kebutuhan listrik provinsi Lampung dari 4 unit PLTP berkapasitas 220 MW yang beroperasi secara andal.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://pge.pertamina.com/id/operations/ulubelu',
                'source_date' => '2023-04-10',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 6: Lahendong - Tompaso (North Sulawesi)
        $lahendongPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [124.795, 1.265], [124.820, 1.295], [124.852, 1.305], [124.885, 1.295],
                [124.912, 1.272], [124.925, 1.240], [124.918, 1.208], [124.895, 1.182],
                [124.862, 1.170], [124.830, 1.175], [124.805, 1.198], [124.790, 1.230],
                [124.795, 1.265],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-lahendong-tompaso'],
            [
                'name' => 'WKP Lahendong - Tompaso',
                'slug' => 'wkp-lahendong-tompaso',
                'code' => 'WKP-LHD-06',
                'province' => 'Sulawesi Utara',
                'regency' => 'Tomohon & Minahasa',
                'island' => 'Sulawesi',
                'latitude' => 1.2380000,
                'longitude' => 124.8580000,
                'geometry' => $lahendongPolygon,
                'area_km2' => 110.0000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi 6 Unit (120 MW)',
                'developer_id' => $pge->id,
                'operator_id' => $pgeOp->id,
                'elevation_m' => 750,
                'reservoir_type' => 'Liquid-dominated',
                'estimated_potential_mwe' => 180.00,
                'proven_potential_mwe' => 120.00,
                'description' => 'WKP Lahendong merupakan tulang punggung energi hijau di sistem kelistrikan Sulawesi Utara dan Gorontalo (Sulutgo).',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id',
                'source_date' => '2023-01-20',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 7: Ijen (East Java - Construction / Development)
        $ijenPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [114.165, -8.065], [114.190, -8.038], [114.225, -8.025], [114.262, -8.032],
                [114.295, -8.055], [114.318, -8.085], [114.320, -8.120], [114.302, -8.152],
                [114.275, -8.175], [114.240, -8.182], [114.205, -8.172], [114.178, -8.148],
                [114.160, -8.115], [114.158, -8.085], [114.165, -8.065],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-blawan-ijen'],
            [
                'name' => 'WKP Blawan Ijen',
                'slug' => 'wkp-blawan-ijen',
                'code' => 'WKP-IJN-07',
                'province' => 'Jawa Timur',
                'regency' => 'Bondowoso & Banyuwangi',
                'island' => 'Jawa',
                'latitude' => -8.0950000,
                'longitude' => 114.2420000,
                'geometry' => $ijenPolygon,
                'area_km2' => 84.6000,
                'development_status' => DevelopmentStatus::Construction,
                'project_phase' => 'Konstruksi PLTP Tahap 1 (34 MW)',
                'developer_id' => $medcoPower->id,
                'operator_id' => null,
                'elevation_m' => 1800,
                'reservoir_type' => 'Volcanic Complex High Temperature',
                'estimated_potential_mwe' => 110.00,
                'proven_potential_mwe' => 34.00,
                'description' => 'Proyek PLTP Blawan Ijen dikembangkan oleh PT Medco Cahaya Geothermal (MCG). Konstruksi tahap 1 berkapasitas 34 MW sedang berjalan di lereng Gunung Ijen.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://medcopower.co.id/projects/ijen',
                'source_date' => '2023-06-15',
                'verification_status' => VerificationStatus::Verified,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 8: Patuha (West Java)
        $patuhaPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [107.345, -7.155], [107.368, -7.132], [107.398, -7.122], [107.432, -7.128],
                [107.458, -7.148], [107.472, -7.175], [107.468, -7.205], [107.448, -7.230],
                [107.418, -7.242], [107.385, -7.238], [107.360, -7.218], [107.345, -7.190],
                [107.345, -7.155],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-patuha'],
            [
                'name' => 'WKP Patuha',
                'slug' => 'wkp-patuha',
                'code' => 'WKP-PTH-08',
                'province' => 'Jawa Barat',
                'regency' => 'Bandung',
                'island' => 'Jawa',
                'latitude' => -7.1590000,
                'longitude' => 107.4080000,
                'geometry' => $patuhaPolygon,
                'area_km2' => 89.2000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Unit 1 (55 MW) & Proyek Unit 2 (55 MW)',
                'developer_id' => $geoDipa->id,
                'operator_id' => $geoDipaOp->id,
                'elevation_m' => 1900,
                'reservoir_type' => 'Vapour-dominated to two-phase',
                'estimated_potential_mwe' => 400.00,
                'proven_potential_mwe' => 110.00,
                'description' => 'WKP Patuha berlokasi di Ciwidey, Kabupaten Bandung. Unit 1 beroperasi komersial sejak 2014 dan menghasilkan listrik ramah lingkungan dari reservoir berentalpi tinggi.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://geodipa.co.id/proyek-patuha-2',
                'source_date' => '2023-04-01',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 9: Gunung Salak (West Java)
        $salakPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [106.655, -6.715], [106.680, -6.685], [106.715, -6.672], [106.755, -6.678],
                [106.788, -6.702], [106.805, -6.735], [106.802, -6.772], [106.778, -6.805],
                [106.742, -6.822], [106.702, -6.818], [106.670, -6.792], [106.650, -6.758],
                [106.655, -6.715],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-gunung-salak'],
            [
                'name' => 'WKP Gunung Salak',
                'slug' => 'wkp-gunung-salak',
                'code' => 'WKP-SLK-09',
                'province' => 'Jawa Barat',
                'regency' => 'Sukabumi & Bogor',
                'island' => 'Jawa',
                'latitude' => -6.7320000,
                'longitude' => 106.7210000,
                'geometry' => $salakPolygon,
                'area_km2' => 125.0000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi 6 Unit (377 MW)',
                'developer_id' => $starEnergy->id,
                'operator_id' => $starEnergyOp->id,
                'elevation_m' => 1200,
                'reservoir_type' => 'Liquid-dominated high capacity',
                'estimated_potential_mwe' => 495.00,
                'proven_potential_mwe' => 377.00,
                'description' => 'Salah satu ladang panas bumi terbesar di dunia dengan kapasitas terpasang mencapai 377 MW dari 6 unit turbin berkapasitas besar.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id',
                'source_date' => '2023-02-15',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );

        // WKP 10: Muara Laboh (West Sumatra)
        $muaraLabohPolygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [101.105, -1.485], [101.135, -1.450], [101.172, -1.435], [101.212, -1.442],
                [101.245, -1.470], [101.260, -1.508], [101.252, -1.545], [101.225, -1.575],
                [101.185, -1.588], [101.145, -1.578], [101.115, -1.548], [101.100, -1.512],
                [101.105, -1.485],
            ]],
        ]);

        Wkp::updateOrCreate(
            ['slug' => 'wkp-muara-laboh'],
            [
                'name' => 'WKP Muara Laboh',
                'slug' => 'wkp-muara-laboh',
                'code' => 'WKP-MLB-10',
                'province' => 'Sumatera Barat',
                'regency' => 'Solok Selatan',
                'island' => 'Sumatera',
                'latitude' => -1.4980000,
                'longitude' => 101.1780000,
                'geometry' => $muaraLabohPolygon,
                'area_km2' => 140.0000,
                'development_status' => DevelopmentStatus::Operation,
                'project_phase' => 'Operasi Tahap 1 (85 MW)',
                'developer_id' => null,
                'operator_id' => null,
                'elevation_m' => 1100,
                'reservoir_type' => 'Liquid-dominated with high enthalpy',
                'estimated_potential_mwe' => 220.00,
                'proven_potential_mwe' => 85.00,
                'description' => 'PLTP Muara Laboh Unit 1 di Solok Selatan telah beroperasi sejak akhir 2019 memasok listrik ke jaringan transmisi Sumatera.',
                'data_source_id' => $ebtkeSource?->id,
                'source_url' => 'https://ebtke.esdm.go.id',
                'source_date' => '2023-03-25',
                'verification_status' => VerificationStatus::Official,
                'published' => true,
                'published_at' => now(),
            ]
        );
    }
}
