<?php

namespace Database\Seeders;

use App\Enums\AccessLevel;
use App\Enums\WellType;
use App\Models\Dataset;
use App\Models\DataSource;
use App\Models\Developer;
use App\Models\GeothermalField;
use App\Models\GeothermalManifestation;
use App\Models\GeothermalWell;
use App\Models\Infrastructure;
use App\Models\Operator;
use App\Models\PowerPlant;
use App\Models\PowerPlantUnit;
use App\Models\ResearchPublication;
use App\Models\Wkp;
use Illuminate\Database\Seeder;

class DataIntelligenceSeeder extends Seeder
{
    /**
     * Seed technical data intelligence: fields, wells, power plants, infrastructure,
     * datasets, and scientific research publications.
     */
    public function run(): void
    {
        $ebtkeSource = DataSource::where('slug', 'ditjen-ebtke-esdm')->first();
        $psdmbpSource = DataSource::where('slug', 'badan-geologi-psdmbp')->first();
        $geonusaSource = DataSource::where('slug', 'geonusa-research')->first();

        $wkps = Wkp::all()->keyBy('slug');
        $developers = Developer::all()->keyBy('slug');
        $operators = Operator::all()->keyBy('slug');

        // ─── 1. Geothermal Fields ─────────────────────────────────────────
        $fieldsData = [
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'name' => 'Lapangan Wayang Windu',
                'slug' => 'lapangan-wayang-windu',
                'code' => 'WW-FLD',
                'latitude' => -7.2010000,
                'longitude' => 107.6320000,
                'area_km2' => 28.50,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Lapangan panas bumi entalpi tinggi di kompleks vulkanik Wayang-Windu, Jawa Barat.',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Lapangan Sileri - Dieng',
                'slug' => 'lapangan-sileri-dieng',
                'code' => 'DNG-SIL-FLD',
                'latitude' => -7.2150000,
                'longitude' => 109.8950000,
                'area_km2' => 18.20,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Sektor barat laut Dieng dengan reservoir fluida bertemperatur tinggi (>310°C).',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Lapangan Sikidang - Dieng',
                'slug' => 'lapangan-sikidang-dieng',
                'code' => 'DNG-SKD-FLD',
                'latitude' => -7.2250000,
                'longitude' => 109.9150000,
                'area_km2' => 14.80,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Sektor tenggara Dieng dengan manifestasi kawah aktif dan sumur produksi Unit 1.',
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'Lapangan Silangkitang (SIL)',
                'slug' => 'lapangan-silangkitang',
                'code' => 'SRL-SIL-FLD',
                'latitude' => 1.8320000,
                'longitude' => 99.0720000,
                'area_km2' => 35.00,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Blok selatan Sarulla dengan reservoir liquid-dominated suhu tinggi.',
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'Lapangan Namora I Langit (NIL)',
                'slug' => 'lapangan-namora-i-langit',
                'code' => 'SRL-NIL-FLD',
                'latitude' => 1.8650000,
                'longitude' => 99.0980000,
                'area_km2' => 42.00,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Blok utara Sarulla dengan sumur-sumur produksi bertekanan tinggi.',
            ],
            [
                'wkp_slug' => 'wkp-ulubelu',
                'name' => 'Lapangan Ulubelu',
                'slug' => 'lapangan-ulubelu',
                'code' => 'ULB-FLD',
                'latitude' => -5.2610000,
                'longitude' => 104.5880000,
                'area_km2' => 22.00,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Lapangan vulkanik di lereng Gunung Tanggamus dan Gunung Kukusan.',
            ],
            [
                'wkp_slug' => 'wkp-lahendong-tompaso',
                'name' => 'Lapangan Lahendong',
                'slug' => 'lapangan-lahendong',
                'code' => 'LHD-FLD',
                'latitude' => 1.2450000,
                'longitude' => 124.8450000,
                'area_km2' => 15.50,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Lapangan panas bumi tertua di Sulawesi Utara dengan 4 unit pembangkit.',
            ],
            [
                'wkp_slug' => 'wkp-lahendong-tompaso',
                'name' => 'Lapangan Tompaso',
                'slug' => 'lapangan-tompaso',
                'code' => 'TMP-FLD',
                'latitude' => 1.2250000,
                'longitude' => 124.8720000,
                'area_km2' => 19.80,
                'field_type' => 'volcanic',
                'status' => 'operational',
                'description' => 'Sektor ekspansi Lahendong Unit 5 & 6 berkapasitas 2x20 MW.',
            ],
        ];

        $fields = [];
        foreach ($fieldsData as $fd) {
            $wkp = $wkps->get($fd['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            $fields[$fd['slug']] = GeothermalField::firstOrCreate(
                ['slug' => $fd['slug']],
                [
                    'wkp_id' => $wkp->id,
                    'name' => $fd['name'],
                    'slug' => $fd['slug'],
                    'code' => $fd['code'],
                    'latitude' => $fd['latitude'],
                    'longitude' => $fd['longitude'],
                    'area_km2' => $fd['area_km2'],
                    'field_type' => $fd['field_type'],
                    'status' => $fd['status'],
                    'description' => $fd['description'],
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );
        }

        // ─── 2. Additional Power Plants & Units ────────────────────────────
        $pltpData = [
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'name' => 'PLTP Wayang Windu',
                'slug' => 'pltp-wayang-windu',
                'code' => 'PLTP-WW',
                'latitude' => -7.2010000,
                'longitude' => 107.6320000,
                'installed_capacity_mw' => 227.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2000-06-06',
                'developer_slug' => 'star-energy-geothermal',
                'operator_slug' => 'star-energy-operations',
                'units' => [
                    ['name' => 'Wayang Windu Unit 1', 'unit_number' => 1, 'capacity_mw' => 110.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2000-06-06'],
                    ['name' => 'Wayang Windu Unit 2', 'unit_number' => 2, 'capacity_mw' => 117.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2009-03-02'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'PLTP Dieng Unit 1',
                'slug' => 'pltp-dieng',
                'code' => 'PLTP-DNG',
                'latitude' => -7.2185000,
                'longitude' => 109.9082000,
                'installed_capacity_mw' => 60.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2002-07-24',
                'developer_slug' => 'pt-geo-dipa-energi',
                'operator_slug' => 'geo-dipa-operations',
                'units' => [
                    ['name' => 'Dieng Unit 1', 'unit_number' => 1, 'capacity_mw' => 60.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2002-07-24'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'PLTP Sarulla (SIL & NIL)',
                'slug' => 'pltp-sarulla',
                'code' => 'PLTP-SRL',
                'latitude' => 1.8480000,
                'longitude' => 99.0850000,
                'installed_capacity_mw' => 330.00,
                'type' => 'combined_cycle',
                'status' => 'operational',
                'commercial_operation_date' => '2017-03-18',
                'developer_slug' => 'sarulla-operations-ltd',
                'operator_slug' => 'sarulla-operations',
                'units' => [
                    ['name' => 'Silangkitang (SIL) Unit 1', 'unit_number' => 1, 'capacity_mw' => 110.00, 'type' => 'combined_cycle', 'status' => 'operational', 'commercial_operation_date' => '2017-03-18'],
                    ['name' => 'Namora I Langit (NIL) Unit 1', 'unit_number' => 2, 'capacity_mw' => 110.00, 'type' => 'combined_cycle', 'status' => 'operational', 'commercial_operation_date' => '2017-10-02'],
                    ['name' => 'Namora I Langit (NIL) Unit 2', 'unit_number' => 3, 'capacity_mw' => 110.00, 'type' => 'combined_cycle', 'status' => 'operational', 'commercial_operation_date' => '2018-05-23'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-ulubelu',
                'name' => 'PLTP Ulubelu',
                'slug' => 'pltp-ulubelu',
                'code' => 'PLTP-ULB',
                'latitude' => -5.2610000,
                'longitude' => 104.5880000,
                'installed_capacity_mw' => 220.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2012-09-01',
                'developer_slug' => 'pertamina-geothermal-energy',
                'operator_slug' => 'pge-operations',
                'units' => [
                    ['name' => 'Ulubelu Unit 1', 'unit_number' => 1, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2012-09-01'],
                    ['name' => 'Ulubelu Unit 2', 'unit_number' => 2, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2012-10-15'],
                    ['name' => 'Ulubelu Unit 3', 'unit_number' => 3, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2016-08-01'],
                    ['name' => 'Ulubelu Unit 4', 'unit_number' => 4, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2017-03-25'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-lahendong-tompaso',
                'name' => 'PLTP Lahendong & Tompaso',
                'slug' => 'pltp-lahendong',
                'code' => 'PLTP-LHD',
                'latitude' => 1.2380000,
                'longitude' => 124.8580000,
                'installed_capacity_mw' => 120.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2001-10-22',
                'developer_slug' => 'pertamina-geothermal-energy',
                'operator_slug' => 'pge-operations',
                'units' => [
                    ['name' => 'Lahendong Unit 1', 'unit_number' => 1, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2001-10-22'],
                    ['name' => 'Lahendong Unit 2', 'unit_number' => 2, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2007-06-15'],
                    ['name' => 'Lahendong Unit 3', 'unit_number' => 3, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2009-04-10'],
                    ['name' => 'Lahendong Unit 4', 'unit_number' => 4, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2011-12-01'],
                    ['name' => 'Tompaso Unit 5', 'unit_number' => 5, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2016-09-15'],
                    ['name' => 'Tompaso Unit 6', 'unit_number' => 6, 'capacity_mw' => 20.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2017-04-01'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-patuha',
                'name' => 'PLTP Patuha Unit 1',
                'slug' => 'pltp-patuha',
                'code' => 'PLTP-PTH',
                'latitude' => -7.1590000,
                'longitude' => 107.4080000,
                'installed_capacity_mw' => 55.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2014-09-22',
                'developer_slug' => 'pt-geo-dipa-energi',
                'operator_slug' => 'geo-dipa-operations',
                'units' => [
                    ['name' => 'Patuha Unit 1', 'unit_number' => 1, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2014-09-22'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-gunung-salak',
                'name' => 'PLTP Gunung Salak',
                'slug' => 'pltp-gunung-salak',
                'code' => 'PLTP-SLK',
                'latitude' => -6.7320000,
                'longitude' => 106.7210000,
                'installed_capacity_mw' => 377.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '1994-03-01',
                'developer_slug' => 'star-energy-geothermal',
                'operator_slug' => 'star-energy-operations',
                'units' => [
                    ['name' => 'Salak Unit 1', 'unit_number' => 1, 'capacity_mw' => 60.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1994-03-01'],
                    ['name' => 'Salak Unit 2', 'unit_number' => 2, 'capacity_mw' => 60.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1994-03-01'],
                    ['name' => 'Salak Unit 3', 'unit_number' => 3, 'capacity_mw' => 60.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1997-07-01'],
                    ['name' => 'Salak Unit 4', 'unit_number' => 4, 'capacity_mw' => 65.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1997-11-01'],
                    ['name' => 'Salak Unit 5', 'unit_number' => 5, 'capacity_mw' => 65.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1997-11-01'],
                    ['name' => 'Salak Unit 6', 'unit_number' => 6, 'capacity_mw' => 67.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1997-12-01'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-muara-laboh',
                'name' => 'PLTP Muara Laboh Unit 1',
                'slug' => 'pltp-muara-laboh',
                'code' => 'PLTP-MLB',
                'latitude' => -1.5500000,
                'longitude' => 101.1300000,
                'installed_capacity_mw' => 85.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2019-12-16',
                'developer_slug' => null,
                'operator_slug' => null,
                'units' => [
                    ['name' => 'Muara Laboh Unit 1', 'unit_number' => 1, 'capacity_mw' => 85.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2019-12-16'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'PLTP Darajat',
                'slug' => 'pltp-darajat',
                'code' => 'PLTP-DRJ',
                'latitude' => -7.2280000,
                'longitude' => 107.7420000,
                'installed_capacity_mw' => 271.00,
                'type' => 'dry_steam',
                'status' => 'operational',
                'commercial_operation_date' => '1994-11-01',
                'developer_slug' => 'star-energy-geothermal',
                'operator_slug' => 'star-energy-operations',
                'units' => [
                    ['name' => 'Darajat Unit 1', 'unit_number' => 1, 'capacity_mw' => 55.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '1994-11-01'],
                    ['name' => 'Darajat Unit 2', 'unit_number' => 2, 'capacity_mw' => 95.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '2000-06-01'],
                    ['name' => 'Darajat Unit 3', 'unit_number' => 3, 'capacity_mw' => 121.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '2007-07-01'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-karaha-bodas',
                'name' => 'PLTP Karaha Unit 1',
                'slug' => 'pltp-karaha',
                'code' => 'PLTP-KRH',
                'latitude' => -7.1260000,
                'longitude' => 108.1380000,
                'installed_capacity_mw' => 30.00,
                'type' => 'dry_steam',
                'status' => 'operational',
                'commercial_operation_date' => '2018-04-06',
                'developer_slug' => 'pertamina-geothermal-energy',
                'operator_slug' => 'pge-operations',
                'units' => [
                    ['name' => 'Karaha Unit 1', 'unit_number' => 1, 'capacity_mw' => 30.00, 'type' => 'dry_steam', 'status' => 'operational', 'commercial_operation_date' => '2018-04-06'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-lumut-balai',
                'name' => 'PLTP Lumut Balai Unit 1',
                'slug' => 'pltp-lumut-balai',
                'code' => 'PLTP-LMB',
                'latitude' => -4.2330000,
                'longitude' => 103.6460000,
                'installed_capacity_mw' => 55.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2019-12-18',
                'developer_slug' => 'pertamina-geothermal-energy',
                'operator_slug' => 'pge-operations',
                'units' => [
                    ['name' => 'Lumut Balai Unit 1', 'unit_number' => 1, 'capacity_mw' => 55.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2019-12-18'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-rantau-dedap',
                'name' => 'PLTP Rantau Dedap Phase 1',
                'slug' => 'pltp-rantau-dedap',
                'code' => 'PLTP-RDD',
                'latitude' => -4.2559900,
                'longitude' => 103.3428020,
                'installed_capacity_mw' => 91.20,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2021-12-26',
                'developer_slug' => null,
                'operator_slug' => null,
                'units' => [
                    ['name' => 'Rantau Dedap Unit 1', 'unit_number' => 1, 'capacity_mw' => 91.20, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2021-12-26'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-sorik-marapi',
                'name' => 'PLTP Sorik Marapi',
                'slug' => 'pltp-sorik-marapi',
                'code' => 'PLTP-SMP',
                'latitude' => 0.6930000,
                'longitude' => 99.5540000,
                'installed_capacity_mw' => 140.00,
                'type' => 'combined_cycle',
                'status' => 'operational',
                'commercial_operation_date' => '2019-10-01',
                'developer_slug' => null,
                'operator_slug' => null,
                'units' => [
                    ['name' => 'Sorik Marapi Unit 1-4', 'unit_number' => 1, 'capacity_mw' => 140.00, 'type' => 'combined_cycle', 'status' => 'operational', 'commercial_operation_date' => '2019-10-01'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-ulumbu',
                'name' => 'PLTP Ulumbu',
                'slug' => 'pltp-ulumbu',
                'code' => 'PLTP-ULM',
                'latitude' => -8.7095000,
                'longitude' => 120.4229000,
                'installed_capacity_mw' => 10.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '2011-01-01',
                'developer_slug' => null,
                'operator_slug' => null,
                'units' => [
                    ['name' => 'Ulumbu Unit 1-4', 'unit_number' => 1, 'capacity_mw' => 10.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '2011-01-01'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-sokoria',
                'name' => 'PLTP Sokoria Unit 1',
                'slug' => 'pltp-sokoria',
                'code' => 'PLTP-SKR',
                'latitude' => -8.7520000,
                'longitude' => 121.7850000,
                'installed_capacity_mw' => 5.00,
                'type' => 'binary_cycle',
                'status' => 'operational',
                'commercial_operation_date' => '2022-03-28',
                'developer_slug' => null,
                'operator_slug' => null,
                'units' => [
                    ['name' => 'Sokoria Unit 1', 'unit_number' => 1, 'capacity_mw' => 5.00, 'type' => 'binary_cycle', 'status' => 'operational', 'commercial_operation_date' => '2022-03-28'],
                ],
            ],
            [
                'wkp_slug' => 'wkp-gunung-sibayak-gunung-sinabung',
                'name' => 'PLTP Sibayak',
                'slug' => 'pltp-sibayak',
                'code' => 'PLTP-SBY',
                'latitude' => 3.2380000,
                'longitude' => 98.5120000,
                'installed_capacity_mw' => 12.00,
                'type' => 'single_flash',
                'status' => 'operational',
                'commercial_operation_date' => '1996-01-01',
                'developer_slug' => 'pertamina-geothermal-energy',
                'operator_slug' => 'pge-operations',
                'units' => [
                    ['name' => 'Sibayak Unit 1-3', 'unit_number' => 1, 'capacity_mw' => 12.00, 'type' => 'single_flash', 'status' => 'operational', 'commercial_operation_date' => '1996-01-01'],
                ],
            ],
        ];

        foreach ($pltpData as $pd) {
            $wkp = $wkps->get($pd['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            $dev = $pd['developer_slug'] ? $developers->get($pd['developer_slug']) : null;
            $op = $pd['operator_slug'] ? $operators->get($pd['operator_slug']) : null;

            $pltp = PowerPlant::firstOrCreate(
                ['slug' => $pd['slug']],
                [
                    'wkp_id' => $wkp->id,
                    'name' => $pd['name'],
                    'slug' => $pd['slug'],
                    'code' => $pd['code'],
                    'latitude' => $pd['latitude'],
                    'longitude' => $pd['longitude'],
                    'installed_capacity_mw' => $pd['installed_capacity_mw'],
                    'type' => $pd['type'],
                    'status' => $pd['status'],
                    'commercial_operation_date' => $pd['commercial_operation_date'],
                    'developer_id' => $dev?->id,
                    'operator_id' => $op?->id,
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );

            foreach ($pd['units'] as $u) {
                PowerPlantUnit::firstOrCreate(
                    ['power_plant_id' => $pltp->id, 'unit_number' => $u['unit_number']],
                    [
                        'name' => $u['name'],
                        'capacity_mw' => $u['capacity_mw'],
                        'type' => $u['type'],
                        'status' => $u['status'],
                        'commercial_operation_date' => $u['commercial_operation_date'],
                    ]
                );
            }
        }

        // ─── 3. Geothermal Wells Portfolio ────────────────────────────────
        $wellsData = [
            // Kamojang Production & Injection Wells
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'field_slug' => 'kamojang-field',
                'name' => 'Sumur Produksi KMJ-11',
                'code' => 'KMJ-11',
                'well_type' => WellType::Production,
                'latitude' => -7.1530000,
                'longitude' => 107.7965000,
                'depth_m' => 1650.00,
                'status' => 'active',
                'spud_date' => '1979-05-10',
                'temperature_c' => 242.00,
                'pressure_bar' => 38.00,
                'flow_rate_tph' => 85.00,
                'description' => 'Sumur penghasil uap kering utama untuk menyuplai turbin Kamojang Unit 1 & 2.',
            ],
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'field_slug' => 'kamojang-field',
                'name' => 'Sumur Produksi KMJ-14',
                'code' => 'KMJ-14',
                'well_type' => WellType::Production,
                'latitude' => -7.1510000,
                'longitude' => 107.7980000,
                'depth_m' => 1400.00,
                'status' => 'active',
                'spud_date' => '1981-08-12',
                'temperature_c' => 245.00,
                'pressure_bar' => 40.00,
                'flow_rate_tph' => 110.00,
                'description' => 'Salah satu sumur dengan laju produksi uap paling konsisten dan stabil di Kamojang.',
            ],
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'field_slug' => 'kamojang-field',
                'name' => 'Sumur Injeksi Kondensat KMJ-15',
                'code' => 'KMJ-15',
                'well_type' => WellType::Injection,
                'latitude' => -7.1580000,
                'longitude' => 107.7920000,
                'depth_m' => 1150.00,
                'status' => 'active',
                'spud_date' => '1983-02-14',
                'temperature_c' => 180.00,
                'pressure_bar' => 25.00,
                'flow_rate_tph' => 60.00,
                'description' => 'Menginjeksikan kembali kondensat air dingin ke tepi reservoir untuk menjaga tekanan hidrostatik.',
            ],
            // Dieng Wells
            [
                'wkp_slug' => 'wkp-dieng',
                'field_slug' => 'lapangan-sileri-dieng',
                'name' => 'Sumur Eksplorasi HCE-9A',
                'code' => 'HCE-9A',
                'well_type' => WellType::Production,
                'latitude' => -7.2140000,
                'longitude' => 109.8960000,
                'depth_m' => 2541.00,
                'status' => 'active',
                'spud_date' => '1995-11-20',
                'temperature_c' => 312.00,
                'pressure_bar' => 78.00,
                'flow_rate_tph' => 125.00,
                'description' => 'Sumur reservoir dalam di sektor Sileri dengan temperatur reservoir mencapai 312°C.',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'field_slug' => 'lapangan-sikidang-dieng',
                'name' => 'Sumur DNG-01',
                'code' => 'DNG-01',
                'well_type' => WellType::Exploration,
                'latitude' => -7.2260000,
                'longitude' => 109.9160000,
                'depth_m' => 1950.00,
                'status' => 'active',
                'spud_date' => '1977-03-15',
                'temperature_c' => 280.00,
                'pressure_bar' => 52.00,
                'flow_rate_tph' => 70.00,
                'description' => 'Sumur penemu (discovery well) sistem panas bumi di Dataran Tinggi Dieng.',
            ],
            // Wayang Windu Wells
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'field_slug' => 'lapangan-wayang-windu',
                'name' => 'Sumur Produksi MBD-01',
                'code' => 'MBD-01',
                'well_type' => WellType::Production,
                'latitude' => -7.2025000,
                'longitude' => 107.6335000,
                'depth_m' => 2120.00,
                'status' => 'active',
                'spud_date' => '1997-09-04',
                'temperature_c' => 268.00,
                'pressure_bar' => 45.00,
                'flow_rate_tph' => 140.00,
                'description' => 'Sumur produksi kapasitas jumbo yang menyuplai turbin 110 MW Unit 1 Wayang Windu.',
            ],
            // Sarulla Wells
            [
                'wkp_slug' => 'wkp-sarulla',
                'field_slug' => 'lapangan-silangkitang',
                'name' => 'Sumur SIL-1A',
                'code' => 'SIL-1A',
                'well_type' => WellType::Production,
                'latitude' => 1.8315000,
                'longitude' => 99.0718000,
                'depth_m' => 2200.00,
                'status' => 'active',
                'spud_date' => '2015-01-20',
                'temperature_c' => 275.00,
                'pressure_bar' => 55.00,
                'flow_rate_tph' => 130.00,
                'description' => 'Sumur produksi Silangkitang dengan brine dialirkan ke pembangkit biner Ormat.',
            ],
            // Ulubelu Wells
            [
                'wkp_slug' => 'wkp-ulubelu',
                'field_slug' => 'lapangan-ulubelu',
                'name' => 'Sumur UBL-04',
                'code' => 'UBL-04',
                'well_type' => WellType::Production,
                'latitude' => -5.2605000,
                'longitude' => 104.5875000,
                'depth_m' => 1890.00,
                'status' => 'active',
                'spud_date' => '2011-04-12',
                'temperature_c' => 252.00,
                'pressure_bar' => 42.00,
                'flow_rate_tph' => 95.00,
                'description' => 'Sumur dua fasa (two-phase) dengan sistem pemisahan separator di wellpad.',
            ],
        ];

        foreach ($wellsData as $wd) {
            $wkp = $wkps->get($wd['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            $field = $fields[$wd['field_slug']] ?? null;

            GeothermalWell::firstOrCreate(
                ['code' => $wd['code']],
                [
                    'wkp_id' => $wkp->id,
                    'field_id' => $field?->id,
                    'name' => $wd['name'],
                    'code' => $wd['code'],
                    'well_type' => $wd['well_type'],
                    'latitude' => $wd['latitude'],
                    'longitude' => $wd['longitude'],
                    'depth_m' => $wd['depth_m'],
                    'status' => $wd['status'],
                    'spud_date' => $wd['spud_date'],
                    'temperature_c' => $wd['temperature_c'],
                    'pressure_bar' => $wd['pressure_bar'],
                    'flow_rate_tph' => $wd['flow_rate_tph'],
                    'description' => $wd['description'],
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );
        }

        // ─── 4. Infrastructure ────────────────────────────────────────────
        $infraData = [
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'Steam Gathering System Kamojang Main Trunkline',
                'type' => 'pipeline',
                'latitude' => -7.1515000,
                'longitude' => 107.7958000,
                'status' => 'operational',
                'description' => 'Jaringan perpipaan insulasi uap bertekanan menghubungkan sumur-sumur klaster ke turbin PLTP.',
            ],
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'Gardu Induk 150 kV Kamojang Interconnection',
                'type' => 'substation',
                'latitude' => -7.1525000,
                'longitude' => 107.7948000,
                'status' => 'operational',
                'description' => 'Gardu induk penyalur daya listrik 235 MW ke jaringan transmisi Jawa-Bali.',
            ],
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'name' => 'Wayang Windu 24-inch Main Steam Trunkline',
                'type' => 'pipeline',
                'latitude' => -7.2018000,
                'longitude' => 107.6328000,
                'status' => 'operational',
                'description' => 'Pipa uap utama menghubungkan sumur MBD-01 dan klaster wellpad ke separator sentral.',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Sileri High Pressure Cyclonic Separator',
                'type' => 'separator',
                'latitude' => -7.2145000,
                'longitude' => 109.8955000,
                'status' => 'operational',
                'description' => 'Stasiun pemisah fluida dua fasa untuk memisahkan uap kering dari air garam (brine).',
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'Sarulla Substation & 150 kV Transmission Interconnection',
                'type' => 'substation',
                'latitude' => 1.8490000,
                'longitude' => 99.0860000,
                'status' => 'operational',
                'description' => 'Gardu induk penaik tegangan ke grid 150 kV interkoneksi Sumatera PLN.',
            ],
            [
                'wkp_slug' => 'wkp-ulubelu',
                'name' => 'Ulubelu Brine Reinjection Piping Network',
                'type' => 'pipeline',
                'latitude' => -5.2612000,
                'longitude' => 104.5885000,
                'status' => 'operational',
                'description' => 'Sistem perpipaan pengalir brine pekat kembali ke formasi reservoir bawah permukaan.',
            ],
            [
                'wkp_slug' => 'wkp-gunung-salak',
                'name' => 'Awibengkok Steam Scrubber & 275 kV Intertie',
                'type' => 'substation',
                'latitude' => -6.7328000,
                'longitude' => 106.7218000,
                'status' => 'operational',
                'description' => 'Fasilitas pemurni uap berkapasitas 377 MW dan koneksi tegangan ekstra tinggi.',
            ],
            [
                'wkp_slug' => 'wkp-lahendong-tompaso',
                'name' => 'Tompaso 150 kV Substation & Gathering Header',
                'type' => 'substation',
                'latitude' => 1.2392000,
                'longitude' => 124.8592000,
                'status' => 'operational',
                'description' => 'Stasiun pengumpul uap dan gardu interkoneksi sistem transmisi Minahasa-Kotamobagu.',
            ],
        ];

        foreach ($infraData as $ind) {
            $wkp = $wkps->get($ind['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            Infrastructure::firstOrCreate(
                ['name' => $ind['name']],
                [
                    'wkp_id' => $wkp->id,
                    'name' => $ind['name'],
                    'type' => $ind['type'],
                    'latitude' => $ind['latitude'],
                    'longitude' => $ind['longitude'],
                    'status' => $ind['status'],
                    'description' => $ind['description'],
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );
        }

        // ─── 4b. Geothermal Manifestations (Surface Geothermal Indicators) ─
        $manifestationsData = [
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'Kawah Kereta Api Kamojang',
                'type' => 'fumarole',
                'latitude' => -7.1492000,
                'longitude' => 107.7981000,
                'temperature_c' => 98.50,
                'ph' => 3.20,
                'flow_rate_lps' => 15.00,
                'description' => 'Fumarola aktif bertekanan tinggi yang mengeluarkan desisan uap kencang menyerupai lokomotif uap.',
            ],
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'Kawah Hujan Geysers & Steam Field',
                'type' => 'fumarole',
                'latitude' => -7.1478000,
                'longitude' => 107.7965000,
                'temperature_c' => 96.00,
                'ph' => 3.80,
                'flow_rate_lps' => 8.50,
                'description' => 'Zona manifestasi dengan kondensasi uap lebat menghasilkan presipitasi mikro menyerupai hujan hangat.',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Kawah Sikidang Solfatara & Mud Pool',
                'type' => 'solfatara',
                'latitude' => -7.2270000,
                'longitude' => 109.9165000,
                'temperature_c' => 96.50,
                'ph' => 2.80,
                'flow_rate_lps' => 22.00,
                'description' => 'Kawah solfatara dan kolam lumpur mendidih aktif yang terus berpindah-pindah tempat di Dataran Tinggi Dieng.',
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Kawah Sileri Phreatic Crater Lake',
                'type' => 'hot_spring',
                'latitude' => -7.2155000,
                'longitude' => 109.8965000,
                'temperature_c' => 89.00,
                'ph' => 3.50,
                'flow_rate_lps' => 45.00,
                'description' => 'Danau kawah freatik aktif dengan emisi gas belerang dan air panas mineral pekat.',
            ],
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'name' => 'Manifestasi Fumarola Gunung Wayang',
                'type' => 'fumarole',
                'latitude' => -7.2028000,
                'longitude' => 107.6338000,
                'temperature_c' => 94.00,
                'ph' => 4.10,
                'flow_rate_lps' => 12.00,
                'description' => 'Hembusan uap solfatara dan alterasi batuan hidrotermal di lereng timur Gunung Wayang.',
            ],
            [
                'wkp_slug' => 'wkp-ulubelu',
                'name' => 'Mata Air Panas Pagaralam Ulubelu',
                'type' => 'hot_spring',
                'latitude' => -5.2598000,
                'longitude' => 104.5868000,
                'temperature_c' => 84.00,
                'ph' => 7.20,
                'flow_rate_lps' => 35.00,
                'description' => 'Mata air panas klorida netral indikator batas outflow reservoir sistem panas bumi Ulubelu.',
            ],
            [
                'wkp_slug' => 'wkp-lahendong-tompaso',
                'name' => 'Danau Linow Solfatara & Mud Pots',
                'type' => 'solfatara',
                'latitude' => 1.2580000,
                'longitude' => 124.8190000,
                'temperature_c' => 87.50,
                'ph' => 2.40,
                'flow_rate_lps' => 50.00,
                'description' => 'Danau hidrotermal vulkanik asam sulfat dengan gelembung gas belerang dan warna air yang berubah-ubah.',
            ],
            [
                'wkp_slug' => 'wkp-blawan-ijen',
                'name' => 'Kawah Ijen Superheated Solfatara Vents',
                'type' => 'solfatara',
                'latitude' => -8.0580000,
                'longitude' => 114.2420000,
                'temperature_c' => 215.00,
                'ph' => 0.50,
                'flow_rate_lps' => 95.00,
                'description' => 'Ventilasi solfatara bersuhu sangat tinggi (>200°C) penghasil sulfur cair murni dan fenomena api biru (blue fire).',
            ],
            [
                'wkp_slug' => 'wkp-patuha',
                'name' => 'Kawah Putih Acid Lake & Fumaroles',
                'type' => 'solfatara',
                'latitude' => -7.1660000,
                'longitude' => 107.4020000,
                'temperature_c' => 78.00,
                'ph' => 1.20,
                'flow_rate_lps' => 60.00,
                'description' => 'Danau kawah asam berketinggian 2.430 mdpl dengan steaming ground dan endapan belerang tebal.',
            ],
            [
                'wkp_slug' => 'wkp-gunung-salak',
                'name' => 'Kawah Ratu Solfatara Complex',
                'type' => 'solfatara',
                'latitude' => -6.7240000,
                'longitude' => 106.7120000,
                'temperature_c' => 92.50,
                'ph' => 2.60,
                'flow_rate_lps' => 40.00,
                'description' => 'Lembah kawah aktif Gunung Salak dengan lubang-lubang fumarola, mud pot meletup, dan sungai air hangat belerang.',
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'Mata Air Panas Namora I Langit',
                'type' => 'hot_spring',
                'latitude' => 1.8350000,
                'longitude' => 99.0750000,
                'temperature_c' => 89.00,
                'ph' => 7.80,
                'flow_rate_lps' => 55.00,
                'description' => 'Mata air panas bertemperatur tinggi dengan formasi silica sinter terasering putih di sepanjang koridor patahan Sarulla.',
            ],
        ];

        foreach ($manifestationsData as $md) {
            $wkp = $wkps->get($md['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            GeothermalManifestation::firstOrCreate(
                ['name' => $md['name']],
                [
                    'wkp_id' => $wkp->id,
                    'name' => $md['name'],
                    'type' => $md['type'],
                    'latitude' => $md['latitude'],
                    'longitude' => $md['longitude'],
                    'temperature_c' => $md['temperature_c'],
                    'ph' => $md['ph'],
                    'flow_rate_lps' => $md['flow_rate_lps'],
                    'description' => $md['description'],
                    'data_source_id' => $psdmbpSource?->id,
                ]
            );
        }

        // ─── 5. Datasets (Open Geospatial & Technical Repositories) ───────
        $datasetsData = [
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'name' => 'Batas Konsesi WKP Kamojang - Darajat (Official Boundary)',
                'slug' => 'batas-konsesi-kamojang-geojson',
                'type' => 'spatial',
                'description' => 'Dataset polygon koordinat resmi WKP Kamojang-Darajat dalam format GeoJSON standar EPSG:4326 sesuai ketetapan konsesi wilayah kerja nasional.',
                'format' => 'geojson',
                'file_size_bytes' => 124500,
                'access_level' => AccessLevel::Public,
                'version' => 'v2.1',
                'metadata' => [
                    'crs' => 'EPSG:4326',
                    'geometry_type' => 'Polygon',
                    'vertex_count' => 6,
                    'source' => 'Basis Data Geotermal Nasional',
                    'license' => 'Open Government Data',
                ],
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'name' => 'Data Geokimia & Isotop Fluida Panas Bumi Dataran Tinggi Dieng',
                'slug' => 'geokimia-fluida-dieng-csv',
                'type' => 'geochemical',
                'description' => 'Tabel komposisi kimia air panas, konsentrasi klorida, silika geothermometer, dan rasio gas kondensat fumarola Sileri.',
                'format' => 'csv',
                'file_size_bytes' => 456000,
                'access_level' => AccessLevel::Registered,
                'version' => 'v1.4',
                'metadata' => [
                    'variables' => ['pH', 'Cl_mgL', 'SiO2_mgL', 'Na_K_Ca', 'Isotope_18O', 'Deuterium'],
                    'sample_count' => 120,
                    'laboratory' => 'Laboratorium Geokimia Panas Bumi PSDMBP',
                ],
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'name' => 'Model Inversi Magnetotellurik (MT) Struktur Sesar Sarulla Basin',
                'slug' => 'model-mt-sarulla-geopackage',
                'type' => 'geophysical',
                'description' => 'Dataset tomografi resistivitas 3D hasil survei audio-magnetotellurik (AMT) untuk mendeteksi batas clay cap dan zona permeable reservoir.',
                'format' => 'geopackage',
                'file_size_bytes' => 12400000,
                'access_level' => AccessLevel::Researcher,
                'version' => 'v1.0',
                'metadata' => [
                    'crs' => 'EPSG:32647 (UTM Zone 47N)',
                    'depth_investigation_m' => 4000,
                    'station_count' => 84,
                ],
            ],
            [
                'wkp_slug' => 'wkp-wayang-windu',
                'name' => 'Data Riwayat Tekanan & Temperatur Statis Sumur Wayang Windu',
                'slug' => 'pressure-temperature-wayang-windu',
                'type' => 'reservoir',
                'description' => 'Profil log downhole Pressure-Temperature-Spinner (PTS) dan monitoring penurunan tekanan reservoir (drawdown history).',
                'format' => 'csv',
                'file_size_bytes' => 890000,
                'access_level' => AccessLevel::Restricted,
                'version' => 'v3.0',
                'metadata' => [
                    'wells_included' => ['MBD-01', 'MBD-02', 'MBD-05'],
                    'confidentiality' => 'Commercial Operator Restricted',
                ],
            ],
        ];

        foreach ($datasetsData as $dd) {
            $wkp = $wkps->get($dd['wkp_slug']);

            Dataset::firstOrCreate(
                ['slug' => $dd['slug']],
                [
                    'wkp_id' => $wkp?->id,
                    'name' => $dd['name'],
                    'slug' => $dd['slug'],
                    'type' => $dd['type'],
                    'description' => $dd['description'],
                    'format' => $dd['format'],
                    'file_size_bytes' => $dd['file_size_bytes'],
                    'access_level' => $dd['access_level'],
                    'version' => $dd['version'],
                    'metadata' => $dd['metadata'],
                    'download_count' => rand(15, 140),
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );
        }

        // ─── 6. Research & Scientific Publications ────────────────────────
        $researchData = [
            [
                'wkp_slug' => 'wkp-kamojang-darajat',
                'title' => 'Forty Years of Commercial Exploitation of the Kamojang Vapour-Dominated Geothermal Field: Lessons for Sustainable Reservoir Management',
                'slug' => 'forty-years-kamojang-vapour-dominated-field',
                'type' => 'paper',
                'abstract' => 'Kamojang is Indonesia’s first geothermal field and has been in commercial operation since 1982. This study analyzes the long-term reservoir enthalpy performance, pressure drawdown stabilization, and the critical role of cold condensate reinjection in maintaining steam production across four decades.',
                'authors' => ['Suryantini, S.', 'Utami, P.', 'Suhasbaro, A.', 'Darma, S.'],
                'journal' => 'Geothermics (Elsevier)',
                'publisher' => 'Elsevier Science',
                'doi' => '10.1016/j.geothermics.2021.102145',
                'publication_date' => '2021-09-15',
                'keywords' => ['Kamojang', 'Vapour-dominated', 'Reinjection', 'Reservoir Management', 'Indonesia'],
                'access_level' => AccessLevel::Public,
                'citation_count' => 48,
            ],
            [
                'wkp_slug' => 'wkp-dieng',
                'title' => 'Hydrothermal Alteration Mineralogy and Geochemical Modeling of Deep High-Temperature Reservoir at Dieng Geothermal System, Central Java',
                'slug' => 'hydrothermal-alteration-deep-reservoir-dieng',
                'type' => 'paper',
                'abstract' => 'This paper presents core and cutting mineralogical analysis from deep exploration well HCE-9A at the Dieng volcanic plateau. Epidote-actinolite-wairakite assemblages confirm active boiling zones and reservoir temperatures exceeding 300°C at depths below 1800 m.',
                'authors' => ['Nugroho, H.', 'Harijoko, A.', 'Bogie, I.'],
                'journal' => 'Proceedings of the World Geothermal Congress (WGC)',
                'publisher' => 'International Geothermal Association',
                'doi' => '10.1144/wgc.2020.0384',
                'publication_date' => '2020-04-28',
                'keywords' => ['Dieng', 'Hydrothermal Alteration', 'Geothermometry', 'High Enthalpy', 'Central Java'],
                'access_level' => AccessLevel::Public,
                'citation_count' => 32,
            ],
            [
                'wkp_slug' => 'wkp-sarulla',
                'title' => 'Integration of Flash and Binary Ormat Energy Converters at Sarulla 330 MW Geothermal Project: Environmental and Thermodynamic Efficiency',
                'slug' => 'integration-flash-binary-sarulla-geothermal-project',
                'type' => 'technical_report',
                'abstract' => 'Sarulla represents one of the world’s largest combined-cycle geothermal developments. This technical assessment outlines the thermodynamic efficiency gains of capturing high-pressure steam through back-pressure turbines combined with organic Rankine cycle (ORC) bottoming binary units to utilize geothermal brine before total reinjection.',
                'authors' => ['Lubis, A.', 'Morrison, K.', 'Tanaka, H.'],
                'journal' => 'INAGA National Geothermal Convention',
                'publisher' => 'Indonesian Geothermal Association',
                'doi' => '10.2118/INAGA-2018-044',
                'publication_date' => '2018-08-10',
                'keywords' => ['Sarulla', 'Binary Cycle', 'ORC', 'Thermodynamic Efficiency', 'North Sumatra'],
                'access_level' => AccessLevel::Public,
                'citation_count' => 26,
            ],
            [
                'wkp_slug' => 'wkp-blawan-ijen',
                'title' => 'Geophysical Exploration and Conceptual 3D Model of the Blawan-Ijen Caldera Geothermal System, East Java',
                'slug' => 'geophysical-exploration-blawan-ijen-caldera',
                'type' => 'paper',
                'abstract' => 'Magnetotelluric resistivity profiles coupled with gravity Bouguer anomaly mapping delineate an extensive hydrothermal upflow zone along the intra-caldera ring faults of the Ijen volcanic complex. The study establishes target drilling trajectories for the 34 MW phase-1 power plant.',
                'authors' => ['Pratama, B.', 'Sukamto, U.', 'Hadi, J.'],
                'journal' => 'Journal of Volcanology and Geothermal Research',
                'publisher' => 'Elsevier',
                'doi' => '10.1016/j.jvolgeores.2022.107590',
                'publication_date' => '2022-03-01',
                'keywords' => ['Ijen', 'Magnetotellurics', 'Caldera System', 'East Java', '3D Model'],
                'access_level' => AccessLevel::Public,
                'citation_count' => 19,
            ],
        ];

        foreach ($researchData as $rd) {
            $wkp = $wkps->get($rd['wkp_slug']);

            ResearchPublication::firstOrCreate(
                ['slug' => $rd['slug']],
                [
                    'wkp_id' => $wkp?->id,
                    'title' => $rd['title'],
                    'slug' => $rd['slug'],
                    'type' => $rd['type'],
                    'abstract' => $rd['abstract'],
                    'authors' => $rd['authors'],
                    'journal' => $rd['journal'],
                    'publisher' => $rd['publisher'],
                    'doi' => $rd['doi'],
                    'publication_date' => $rd['publication_date'],
                    'keywords' => $rd['keywords'],
                    'access_level' => $rd['access_level'],
                    'citation_count' => $rd['citation_count'],
                    'data_source_id' => $ebtkeSource?->id,
                ]
            );
        }
    }
}
