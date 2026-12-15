<?php

namespace Database\Seeders;

use App\Models\CommunityProfile;
use App\Models\CsrProgram;
use App\Models\DataSource;
use App\Models\Document;
use App\Models\EnvironmentalRecord;
use App\Models\GeothermalField;
use App\Models\GeothermalProject;
use App\Models\GeothermalWell;
use App\Models\PowerPlant;
use App\Models\PowerPlantUnit;
use App\Models\ResearchPublication;
use App\Models\Wkp;
use App\Models\WkpSpatialFeature;
use App\Models\WkpTimelineEvent;
use Illuminate\Database\Seeder;

class WkpIntelligenceSeeder extends Seeder
{
    public function run(): void
    {
        $esdmSource = DataSource::where('slug', 'ditjen-ebtke-esdm')->first();
        $geologySource = DataSource::where('slug', 'badan-geologi-psdmbp')->first();
        $geonusaSource = DataSource::where('slug', 'geonusa-research')->first();

        $this->seedLahendongTompaso($esdmSource, $geologySource, $geonusaSource);
        $this->seedKamojangBaseline($esdmSource, $geologySource, $geonusaSource);
    }

    private function seedLahendongTompaso(?DataSource $esdmSource, ?DataSource $geologySource, ?DataSource $geonusaSource): void
    {
        $wkp = Wkp::where('slug', 'wkp-lahendong-tompaso')->first();
        if (! $wkp) {
            return;
        }

        // 1. Core Verified WKP Identity, Legal Basis, Resource/Reserve Separation, Geology & Production
        $wkp->update([
            'regency' => 'Kota Tomohon, Kab. Minahasa, Kab. Minahasa Tenggara, Kab. Minahasa Selatan, Kab. Minahasa Utara, Kota Manado',
            'area_km2' => 1066.0000,
            'legal_basis' => 'Keputusan Menteri ESDM No. 2067 K/30/MEM/2012',
            'designation_date' => '2012-06-18',
            'permit_holder' => 'PT Pertamina Geothermal Energy Tbk',
            'concession_scheme' => 'Kuasa Pengusahaan / Wilayah Kerja Eksisting (Kepmen ESDM 2067/2012)',
            'partners_info' => 'PT PLN (Persero) — Pengelola pembangkit Unit 1–4 & offtaker listrik Unit 5–6; GFZ Potsdam & BPPT — Mitra riset Binary Pilot 500 kW',
            'project_phase' => 'Operasi Komersial (120 MW) & Ekspansi Pengembangan (Unit 7–8 + Binary Unit 2)',
            'reservoir_type' => 'Hidrotermal Dominasi Air (Liquid-Dominated, Dual Reservoir Lahendong–Tompaso)',
            'resource_classification_standard' => 'SNI 6009:2017 / Sumber Sekunder & Laporan Teknis Lapangan',
            // Avoid inventing disaggregated hypothetical/speculative values if primary ESDM reserve sheet wasn't directly retrieved:
            'speculative_resource_mwe' => null,
            'hypothetical_resource_mwe' => null,
            'possible_reserve_mwe' => 80.00, // Literature/secondary range 80-150 MWe (Lahendong–Tompaso) noted carefully
            'probable_reserve_mwe' => null,
            'proven_reserve_mwe' => 80.00, // Proven block Lahendong core ~80 MWe (total proven WKP in Genesis = 123.70 MWe)
            'expansion_potential_mwe' => 50.00, // Unit 7-8 (45 MW) + Binary Unit 2 (5 MW) per PGE Annual Report 2025 p.93
            'resource_data_year' => 2025,
            'resource_source_note' => 'Data luas 106.600 ha (1.066 km²) merujuk Kepmen ESDM No. 2067 K/30/MEM/2012 via Laporan Tahunan PGE 2025. Basis data Genesis EBTKE mencantumkan estimasi 186 MWe dan potensi teruji 123,7 MWe; kapasitas ekspansi proyek Unit 7–8 & Binary Unit 2 sebesar 50 MW terpisah dari kapasitas terpasang 120 MW + 0,5 MW own-use.',
            'geology_profile' => [
                'regional_geology' => 'Terletak di lengan utara Pulau Sulawesi pada zona vulkanik Kuarter yang menumpang di atas batuan sedimen Tersier dalam kompleks Kaldera Tondano Raya (Kompartemen Minahasa).',
                'volcanology' => 'Dikelilingi kerucut gunung api Kuarter muda seperti G. Lokon, G. Mahawu, G. Tampusu, G. Lengkoan, dan G. Soputan yang menyuplai sumber panas magmatik.',
                'tectonics' => 'Dipengaruhi aktivitas tektonik aktif busur kepulauan Sangihe–Minahasa dan sesar regional berarah timur laut–barat daya (NE–SW) serta barat laut–tenggara.',
                'fault_system' => 'Sistem Sesar Soputan berarah NE–SW membentuk zona rekahan terbuka berorientasi N 45° E – N 50° E (Sardiyanto et al., 2015), serta zona sesar permeabel F3 di sektor Lahendong.',
                'hydrothermal_system' => 'Terdiri atas dua sistem reservoir terpisah dalam sistem besar Tondano: Lapangan Lahendong (di utara, terbagi atas zona dangkal & dalam) dan Lapangan Tompaso (di selatan, dipisahkan oleh gugusan Pegunungan Lengkoan).',
                'reservoir_details' => 'Lahendong: reservoir liquid-dominated suhu 250–350°C dengan batuan penudung silisifikasi & ubahan lempung. Tompaso: top reservoir mulai -100 mdpl ketebalan 400–500 m pada endapan ignimbrit/breksi piroklastik, suhu zona produksi 250–270°C (tekanan 75–80 bar) dan zona injeksi hingga 330°C.',
                'geochemistry_notes' => 'Danau Linow menampilkan manifestasi solfatara asam sulfat (pH ~2,4, suhu permukaan ±87,5°C). Uji runut (tracer) di Tompaso mencatat puncak kepulangan fluida injeksi ke sumur produksi dalam 9–14 hari.',
                'geophysics_notes' => 'Survei terpadu geologi, geokimia, dan geofisika dimulai tahun 1982 (VSI/Pertamina) dan dilanjut pemboran slimhole LH-1/LH-2 serta sumur dalam seri LHD.',
                'source' => 'Prabowo et al. (WGC 2020+1 Paper 24019); Kementerian ESDM (2016)',
                'verification_status' => 'scientific_publication',
            ],
            'production_profile' => [
                'data_year' => 2025,
                'grid_connection' => 'Sistem Interkoneksi SULUTENGGO (Sulawesi Utara, Tengah, dan Gorontalo)',
                'steam_production_note' => 'Lapangan Tompaso memiliki laju produksi massa total rata-rata ±1.750 ton/jam dengan tingkat kekeringan (dryness) 15–18% dan entalpi 1.000–1.150 kJ/kg (WGC 2020+1 Paper 24019).',
                'direct_use_note' => 'Pemanfaatan uap panas bumi langsung (direct use) pada klaster pengolahan gula semut aren Yayasan Masarang (Pangolombian–Tondangow) serta pengeringan biji kopi lokal.',
                'capacity_factor_note' => 'Data faktor kapasitas tahunan spesifik Lahendong tidak dipublikasikan secara terpisah pada ikhtisar operasional Laporan Tahunan PGE 2025.',
                'yearly_totals' => [
                    ['year' => 2023, 'total_gwh' => 868.86, 'unit' => 'GWh (Uap Unit 1–4 + Listrik Unit 5–6)'],
                    ['year' => 2024, 'total_gwh' => 872.34, 'unit' => 'GWh (Uap Unit 1–4 + Listrik Unit 5–6)'],
                    ['year' => 2025, 'total_gwh' => 848.83, 'unit' => 'GWh (Uap Unit 1–4 + Listrik Unit 5–6)'],
                ],
                'unit_breakdown' => [
                    ['unit' => 'Lahendong Unit 1', 'commodity' => 'Uap (Steam)', 'y2023' => 119.99, 'y2024' => 132.09, 'y2025' => 107.88],
                    ['unit' => 'Lahendong Unit 2', 'commodity' => 'Uap (Steam)', 'y2023' => 134.21, 'y2024' => 146.03, 'y2025' => 127.88],
                    ['unit' => 'Lahendong Unit 3', 'commodity' => 'Uap (Steam)', 'y2023' => 125.54, 'y2024' => 116.79, 'y2025' => 125.41],
                    ['unit' => 'Lahendong Unit 4', 'commodity' => 'Uap (Steam)', 'y2023' => 164.95, 'y2024' => 155.03, 'y2025' => 161.53],
                    ['unit' => 'Tompaso Unit 5', 'commodity' => 'Listrik (Electricity)', 'y2023' => 162.94, 'y2024' => 160.63, 'y2025' => 162.24],
                    ['unit' => 'Tompaso Unit 6', 'commodity' => 'Listrik (Electricity)', 'y2023' => 161.23, 'y2024' => 161.77, 'y2025' => 163.90],
                ],
                'source' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk Tahun Buku 2025 (hlm. 19)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
            ],
        ]);

        // 2. Interactive History & Development Timeline Events (Verified Sources)
        WkpTimelineEvent::where('wkp_id', $wkp->id)->delete();
        $timeline = [
            [
                'event_year' => 1982,
                'event_date' => '1982-01-01',
                'date_display' => '1982',
                'title' => 'Survei Geosains Terpadu & Eksplorasi Awal Lahendong–Tompaso',
                'description' => 'Pertamina bersama instansi kebumian memulai penyelidikan geologi, geokimia, dan geofisika serta pemboran dangkal awal untuk memetakan potensi sistem hidrotermal di kompleks Kaldera Tondano.',
                'phase' => 'survey',
                'event_status' => 'completed',
                'capacity_mw' => null,
                'source_name' => 'Kementerian ESDM (2016) & WGC 2020 Paper 24019',
                'source_url' => 'https://www.worldgeothermal.org/pdf/IGAstandard/WGC/2020/24019.pdf',
                'verification_status' => 'scientific_publication',
                'sort_order' => 1,
            ],
            [
                'event_year' => 1984,
                'event_date' => '1984-01-01',
                'date_display' => '1984–1987',
                'title' => 'Pemboran Sumur Eksplorasi Dalam Seri LHD-1 hingga LHD-7',
                'description' => 'Rangkaian pengeboran sumur dalam dilakukan pada Blok Lahendong untuk mengonfirmasi keberadaan reservoir bersuhu tinggi (250–350°C) sebagai kelayakan pembangunan pembangkit pertama di Indonesia Timur.',
                'phase' => 'exploration',
                'event_status' => 'completed',
                'capacity_mw' => null,
                'source_name' => 'Arsip Makalah Teknis IGA / World Geothermal Congress',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'historical',
                'sort_order' => 2,
            ],
            [
                'event_year' => 2001,
                'event_date' => '2001-08-21',
                'date_display' => '2001',
                'title' => 'Operasi Komersial (COD) PLTP Lahendong Unit 1',
                'description' => 'Pembangkit panas bumi komersial pertama di Sulawesi Utara mulai beroperasi dengan kapasitas 20 MW. Pertamina memasok uap ke fasilitas turbin yang dimiliki dan dioperasikan oleh PT PLN (Persero).',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 20.00,
                'photo_url' => '/images/pltp/pltp-lahendong.jpg',
                'source_name' => 'Kementerian ESDM & Laporan Tahunan PGE',
                'source_url' => 'https://www.esdm.go.id/en/media-center/arsip-berita/mengenal-pltp-di-indonesia-3-pltp-tompaso-dan-pltp-kotamobagu-siap-beroperasi-2012',
                'verification_status' => 'official',
                'sort_order' => 3,
            ],
            [
                'event_year' => 2007,
                'event_date' => '2007-06-15',
                'date_display' => '2007',
                'title' => 'Operasi Komersial (COD) PLTP Lahendong Unit 2',
                'description' => 'Penambahan kapasitas 20 MW pada sektor Lahendong melalui pola kerja sama pemasokan uap dari PGE kepada pembangkit milik PT PLN (Persero).',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 20.00,
                'source_name' => 'Kementerian ESDM RI',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'official',
                'sort_order' => 4,
            ],
            [
                'event_year' => 2008,
                'event_date' => '2008-10-01',
                'date_display' => 'Okt 2008 – Agt 2009',
                'title' => 'Kampanye Pengeboran Eksplorasi & Pengembangan Blok Tompaso',
                'description' => 'Dilaksanakan kampanye pengeboran tiga sumur eksplorasi dan lima sumur pengembangan pada Blok Tompaso (±15 km di selatan Lahendong) untuk menyiapkan suplai uap proyek ekspansi 2x20 MW.',
                'phase' => 'field_development',
                'event_status' => 'completed',
                'capacity_mw' => null,
                'source_name' => 'Kementerian ESDM & Prabowo et al. (WGC 2020 Paper 24019)',
                'source_url' => 'https://www.worldgeothermal.org/pdf/IGAstandard/WGC/2020/24019.pdf',
                'verification_status' => 'scientific_publication',
                'sort_order' => 5,
            ],
            [
                'event_year' => 2009,
                'event_date' => '2009-04-10',
                'date_display' => '2009',
                'title' => 'Operasi Komersial (COD) PLTP Lahendong Unit 3',
                'description' => 'Unit 3 berkapasitas 20 MW masuk ke sistem kelistrikan Sulawesi Utara dan Gorontalo, meningkatkan total daya terbangkit di Blok Lahendong menjadi 60 MW.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 20.00,
                'source_name' => 'Kementerian ESDM RI',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'official',
                'sort_order' => 6,
            ],
            [
                'event_year' => 2011,
                'event_date' => '2011-12-01',
                'date_display' => '2011',
                'title' => 'Operasi Komersial (COD) PLTP Lahendong Unit 4',
                'description' => 'Beroperasinya Unit 4 (20 MW) menggenapi kapasitas Blok Lahendong eksisting menjadi 80 MW dari total 37 sumur yang dikembangkan PGE untuk memproduksi uap bagi pembangkit PLN.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 20.00,
                'source_name' => 'Kementerian ESDM RI',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'official',
                'sort_order' => 7,
            ],
            [
                'event_year' => 2012,
                'event_date' => '2012-06-18',
                'date_display' => '18 Jun 2012',
                'title' => 'Penetapan WKP Lahendong (Kepmen ESDM No. 2067 K/30/MEM/2012)',
                'description' => 'Kementerian ESDM menetapkan batas Wilayah Kerja Panas Bumi (WKP) Lahendong seluas 106.600 hektare (1.066 km²) sebagai payung hukum pengusahaan jangka panjang oleh PT Pertamina Geothermal Energy.',
                'phase' => 'legal',
                'event_status' => 'completed',
                'capacity_mw' => null,
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 94)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
                'sort_order' => 8,
            ],
            [
                'event_year' => 2012,
                'event_date' => '2012-09-01',
                'date_display' => 'Sep 2012 – Des 2014',
                'title' => 'Pengadaan Lahan & Kontrak EPCC Pengembangan Unit 5–6 Tompaso',
                'description' => 'Proyek pola Total Project (US$ 228,7 juta) dimulai dengan pengadaan lahan September 2012, pengeboran lanjutan sejak Maret 2014, serta penandatanganan kontrak EPCC 2x20 MW pada 1 Desember 2014.',
                'phase' => 'infrastructure',
                'event_status' => 'completed',
                'capacity_mw' => 40.00,
                'source_name' => 'Kementerian ESDM RI (26 November 2016)',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'official',
                'sort_order' => 9,
            ],
            [
                'event_year' => 2016,
                'event_date' => '2016-09-15',
                'date_display' => 'Sep & Des 2016',
                'title' => 'Operasi Komersial (COD) PLTP Tompaso (Lahendong Unit 5 & 6)',
                'description' => 'Unit 5 (20 MW) mencapai COD pada 15 September 2016 (107 hari lebih cepat dari jadwal), disusul Unit 6 (20 MW) pada Desember 2016. Kedua unit dimiliki dan dioperasikan penuh PGE, memompa total kapasitas WKP menjadi 120 MW.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 40.00,
                'photo_url' => '/images/pltp/pltp-lahendong.jpg',
                'source_name' => 'Kementerian ESDM (2016) & WGC 2020 Paper 24019',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'verification_status' => 'official',
                'sort_order' => 10,
            ],
            [
                'event_year' => 2018,
                'event_date' => '2018-01-01',
                'date_display' => '2018',
                'title' => 'Pengoperasian Pilot Binary Power Plant 500 kW (BPPT–GFZ–PGE)',
                'description' => 'Pembangkit siklus biner (Organic Rankine Cycle) 0,5 MW hasil kolaborasi teknologi Indonesia–Jerman memanfaatkan fluida brine bersuhu ~170°C sebelum reinjeksi untuk kebutuhan listrik internal area Lahendong.',
                'phase' => 'infrastructure',
                'event_status' => 'completed',
                'capacity_mw' => 0.50,
                'source_name' => 'GFZ Potsdam & Laporan Tahunan PGE 2025 (hlm. 93)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
                'sort_order' => 11,
            ],
            [
                'event_year' => 2025,
                'event_date' => '2025-12-31',
                'date_display' => '2025 – Target 2027',
                'title' => 'Ekspansi Proyek Lahendong Unit 7–8 (45 MW) & Binary Unit 2 (5 MW)',
                'description' => 'Masuk ke dokumen perencanaan nasional dan penyusunan Request for Proposal (RFP) pembelian listrik bersama PLN. Per 31 Desember 2025 proyek eksplorasi Unit 7–8 berada pada tahap penyelesaian simulasi reservoir dengan estimasi COD tahun 2027.',
                'phase' => 'expansion',
                'event_status' => 'ongoing',
                'capacity_mw' => 50.00,
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (Catatan Aset dalam Pembangunan)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
                'sort_order' => 12,
            ],
        ];

        foreach ($timeline as $item) {
            WkpTimelineEvent::create(['wkp_id' => $wkp->id, ...$item]);
        }

        // 3. Per-Unit Ownership, Location & Verified COD Dates (Units 1-4 PLN vs Units 5-6 PGE + 0.5 MW Binary)
        $plant = PowerPlant::where('wkp_id', $wkp->id)->first();
        if ($plant) {
            $plant->update([
                'description' => 'Kompleks pembangkitan WKP Lahendong–Tompaso terdiri atas 6 unit Single Flash (total 120 MW) yang memasok jaringan SULUTENGGO, ditambah 1 unit pilot Binary 0,5 MW untuk kebutuhan internal (own use).',
            ]);

            $unitMeta = [
                1 => ['owner_name' => 'PT PLN (Persero) (Uap disuplai PGE)', 'location_name' => 'Blok Lahendong, Kota Tomohon', 'type' => 'single_flash', 'cod' => '2001-08-21'],
                2 => ['owner_name' => 'PT PLN (Persero) (Uap disuplai PGE)', 'location_name' => 'Blok Lahendong, Kota Tomohon', 'type' => 'single_flash', 'cod' => '2007-06-15'],
                3 => ['owner_name' => 'PT PLN (Persero) (Uap disuplai PGE)', 'location_name' => 'Blok Lahendong, Kota Tomohon', 'type' => 'single_flash', 'cod' => '2009-04-10'],
                4 => ['owner_name' => 'PT PLN (Persero) (Uap disuplai PGE)', 'location_name' => 'Blok Lahendong, Kota Tomohon', 'type' => 'single_flash', 'cod' => '2011-12-01'],
                5 => ['owner_name' => 'PT Pertamina Geothermal Energy Tbk (Total Project)', 'location_name' => 'Blok Tompaso, Kab. Minahasa', 'type' => 'single_flash', 'cod' => '2016-09-15'],
                6 => ['owner_name' => 'PT Pertamina Geothermal Energy Tbk (Total Project)', 'location_name' => 'Blok Tompaso, Kab. Minahasa', 'type' => 'single_flash', 'cod' => '2016-12-31'],
            ];

            foreach ($unitMeta as $num => $meta) {
                PowerPlantUnit::where('power_plant_id', $plant->id)
                    ->where('unit_number', $num)
                    ->update([
                        'owner_name' => $meta['owner_name'],
                        'location_name' => $meta['location_name'],
                        'type' => $meta['type'],
                        'commercial_operation_date' => $meta['cod'],
                        'verification_status' => 'official',
                        'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                    ]);
            }

            PowerPlantUnit::updateOrCreate(
                ['power_plant_id' => $plant->id, 'unit_number' => 99],
                [
                    'name' => 'Lahendong Binary Pilot (Own Use)',
                    'capacity_mw' => 0.50,
                    'type' => 'binary',
                    'owner_name' => 'PT Pertamina Geothermal Energy Tbk (Kemitraan BPPT–GFZ)',
                    'location_name' => 'Blok Lahendong, Kota Tomohon',
                    'status' => 'operational',
                    'commercial_operation_date' => '2018-01-01',
                    'verification_status' => 'company_publication',
                    'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                ]
            );
        }

        // 4. Published Geothermal Wells (Without inventing coordinates if exact lat/lng not in sources)
        GeothermalWell::where('wkp_id', $wkp->id)->forceDelete();
        $wells = [
            [
                'name' => 'Sumur Eksplorasi Dalam LHD-1',
                'code' => 'LHD-1',
                'well_type' => 'exploration',
                'status' => 'completed',
                'drilled_year' => 1984,
                'depth_m' => null,
                'description' => 'Salah satu sumur eksplorasi dalam awal seri LHD-1 hingga LHD-7 yang mengonfirmasi sistem reservoir hidrotermal Lahendong dengan zona didih dangkal (300–470 m dpl) di atas reservoir utama.',
                'verification_status' => 'scientific_publication',
                'source_note' => 'Arsip Teknis IGA / WGC & Stanford Geothermal Workshop',
            ],
            [
                'name' => 'Sumur Produksi Berarah LHD-23',
                'code' => 'LHD-23',
                'well_type' => 'production',
                'status' => 'active',
                'drilled_year' => null,
                'depth_m' => 2000.00,
                'description' => 'Sumur produksi berarah (directional well) berkapasitas besar di sektor Lahendong dengan total kedalaman terukur sekitar 2.000 meter dan zona hilang sirkulasi mulai ~1.700 meter.',
                'verification_status' => 'scientific_publication',
                'source_note' => 'Publikasi Teknis Reservoir Lahendong',
            ],
            [
                'name' => 'Sumur Pengembangan LHD-28',
                'code' => 'LHD-28',
                'well_type' => 'production',
                'status' => 'active',
                'drilled_year' => null,
                'depth_m' => 1850.00,
                'description' => 'Sumur pengembangan yang menembus formasi produktif Pre-Tondano pada zona rekahan Sesar F3 sekitar kedalaman 1.850 meter.',
                'verification_status' => 'scientific_publication',
                'source_note' => 'Studi Struktur Geologi Lapangan Lahendong',
            ],
            [
                'name' => 'Sumur Injeksi Tompaso LHD-41 & LHD-44',
                'code' => 'LHD-44',
                'well_type' => 'injection',
                'status' => 'active',
                'drilled_year' => 2014,
                'depth_m' => null,
                'temperature_c' => 330.00,
                'description' => 'Sumur reinjeksi pada klaster injeksi Blok Tompaso yang mengembalikan 100% brine dan kondensat menuju lapisan target lebih dalam. Uji runut menunjukkan LHD-44 berkapasitas injeksi terbesar di Tompaso dengan dukungan tekanan ke klaster produksi.',
                'verification_status' => 'scientific_publication',
                'source_note' => 'Prabowo et al., WGC 2020+1 Paper 24019 (2021)',
            ],
        ];

        foreach ($wells as $well) {
            GeothermalWell::create([
                'wkp_id' => $wkp->id,
                'data_source_id' => $geologySource?->id,
                ...$well,
            ]);
        }

        // 5. Separated Expansion Projects (NEVER merged into 120 MW installed capacity)
        GeothermalProject::where('wkp_id', $wkp->id)->forceDelete();
        $projects = [
            [
                'name' => 'Pengembangan PLTP Lahendong Unit 7 & 8',
                'slug' => 'pltp-lahendong-unit-7-8',
                'type' => 'expansion',
                'status' => 'active',
                'capacity_mw' => 45.00,
                'target_cod_year' => 2027,
                'info_year' => 2025,
                'project_stage' => 'exploration',
                'location' => 'WKP Lahendong, Sulawesi Utara',
                'description' => 'Proyek ekspansi brownfield dengan estimasi kapasitas 45 MW. Per 31 Desember 2025 tercatat dalam aset dalam pembangunan tahap penyelesaian simulasi reservoir serta telah masuk dokumen perencanaan nasional dengan estimasi COD tahun 2027.',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Pengembangan Lahendong Binary Unit 2 (Co-Generation)',
                'slug' => 'pltp-lahendong-binary-unit-2',
                'type' => 'expansion',
                'status' => 'planned',
                'capacity_mw' => 5.00,
                'target_cod_year' => 2027,
                'info_year' => 2025,
                'project_stage' => 'study',
                'location' => 'Area Operasi Lahendong, Sulawesi Utara',
                'description' => 'Unit pembangkit binary co-generation memanfaatkan energi panas sisa brine untuk menambah efisiensi tanpa pengeboran sumur produksi baru; dalam proses RFP dan negosiasi pengadaan listrik bersama PLN (bagian paket ekspansi 50 MW bersama Unit 7–8).',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
            ],
        ];

        foreach ($projects as $proj) {
            GeothermalProject::create([
                'wkp_id' => $wkp->id,
                'data_source_id' => $esdmSource?->id,
                ...$proj,
            ]);
        }

        // 6. Community Profile (BPS North Sulawesi + Non-Promotional Objective Socio-Economics)
        CommunityProfile::updateOrCreate(
            ['wkp_id' => $wkp->id],
            [
                'nearby_villages' => [
                    'Lahendong', 'Pangolombian', 'Tondangow', 'Pinaras',
                    'Kasuratan', 'Tonsewer', 'Tonsewer Selatan', 'Tempang',
                ],
                'administrative_context' => 'Beririsan langsung dengan Kecamatan Tomohon Selatan (Kota Tomohon) dan Kecamatan Tompaso / Tompaso Barat serta sekitarnya di Kabupaten Minahasa, Provinsi Sulawesi Utara.',
                'population_context' => 'Berada di kawasan pegunungan vulkanik berpenduduk agraris padat di antara Kota Tomohon (±102,7 ribu jiwa) dan Kabupaten Minahasa (±329,4 ribu jiwa) berdasarkan data agregat kependudukan BPS.',
                'population_stats' => [
                    ['region' => 'Kota Tomohon', 'year' => 2024, 'population' => '±102.724 – 103.210 jiwa', 'source' => 'BPS Kota Tomohon Dalam Angka'],
                    ['region' => 'Kabupaten Minahasa', 'year' => 2024, 'population' => '±329.390 jiwa', 'source' => 'BPS Kabupaten Minahasa Dalam Angka'],
                    ['region' => 'Kelurahan Lahendong', 'year' => 2024, 'population' => '±2.461 jiwa', 'source' => 'Data Agregat Kependudukan / Pemkot Tomohon'],
                ],
                'local_economic_activities' => 'Perkebunan kelapa & aren (industri gula semut aren), hortikultura dataran tinggi (sayuran kubis, bawang merah, tomat), budidaya bunga hias Kota Tomohon, serta pariwisata kawah/Danau Linow.',
                'land_use_context' => 'Lahan permukaan terbagi antara tapak sumur dan fasilitas pembangkit PGE/PLN, lahan pertanian hortikultura, hutan lindung kawasan Gunung Mahawu–Lengkoan, serta zona danau wisata.',
                'stakeholder_relationships' => 'Kolaborasi antara PT PGE Area Lahendong, PT PLN (Persero), Pemkot Tomohon, Pemkab Minahasa, perguruan tinggi (UNSRAT), kelompok tani gereja setempat, dan Yayasan Masarang.',
                'social_dynamics_and_issues' => 'Dialog rutin bersama desa sekitar berfokus pada perlindungan tata air sumber mata air warga, penanggulangan bau hidrogen sulfida di sekitar kawah alami, serta penyerapan tenaga kerja dan pelibatan UMKM lokal.',
                'community_engagement_mechanisms' => 'Musyawarah perencanaan program pemberdayaan masyarakat (PPM), kemitraan koperasi desa/Pokdarwis (Mapalus Tumompaso), serta demplot pertanian geosains.',
                'grievance_channel' => 'Pelayanan hubungan masyarakat PGE Area Lahendong (Kantor Area Lahendong, Tomohon Selatan) dan koordinasi resmi melalui pemerintah kelurahan/desa serta Dinas Lingkungan Hidup daerah.',
                'public_consultation_notes' => 'Sosialisasi terbuka dilaksanakan pada tahapan perluasan sumur pengembangan dan rencana proyek ekspansi Unit 7–8 bersama pemangku kepentingan di Tomohon dan Minahasa.',
                'production_bonus_notes' => 'Pengusahaan WKP Lahendong wajib menyalurkan Bonus Produksi Panas Bumi kepada pemerintah daerah penghasil sesuai amanat UU No. 21 Tahun 2014 dan PP No. 28 Tahun 2016 (nominal tahunan spesifik per pemda belum tersedia terperinci pada ringkasan AR 2025).',
                'source' => 'BPS Kota Tomohon & Kab. Minahasa (2024); Laporan Tahunan PGE 2025; Siaran Pers PGE',
                'source_url' => 'https://www.pge.pertamina.com/id/siaran-pers/kembangkan-ekonomi-sirkular-pge-area-lahendong-laksanakan-program-mapalus-tumompaso-1',
                'verification_status' => 'official',
            ]
        );

        // 7. Verified CSR / TJSL Programs
        CsrProgram::where('wkp_id', $wkp->id)->forceDelete();
        $csrs = [
            [
                'program_name' => 'Program Mapalus Tumompaso (Ekosistem Ekonomi Sirkular)',
                'category' => 'economic_empowerment',
                'location_village' => 'Desa Tonsewer, Tonsewer Selatan & Sekitarnya',
                'location_regency' => 'Kabupaten Minahasa (Tompaso Raya)',
                'location_province' => 'Sulawesi Utara',
                'implementation_year' => 2024,
                'target_beneficiaries' => '>3.000 warga rentan, Pokdarwis SADEWI & kelompok usaha KUBEMADA',
                'reported_budget_idr' => null,
                'description' => 'Inisiatif inovasi sosial ekonomi sirkular berbasis budaya gotong royong Minahasa yang mengintegrasikan desa wisata SADEWI, kelompok pengrajin KUBEMADA, PLTS mandiri energi, dan Bank Sampah Setor Jo.',
                'documented_outputs' => 'Mengantarkan PGE Area Lahendong meraih Juara 1 Kategori PPM Subroto Awards 2025 serta nominasi/capaian PROPER KLHK.',
                'evaluated_outcomes' => 'Mendorong kemandirian ekonomi kelompok rentan dan pengurangan timbulan sampah domestik di kawasan lingkar Blok Tompaso.',
                'evidence_type' => 'company_reported',
                'verification_status' => 'company_publication',
                'source' => 'Siaran Pers PT Pertamina Geothermal Energy Tbk & Laporan Tahunan PGE 2025',
                'source_url' => 'https://www.pge.pertamina.com/id/siaran-pers/kembangkan-ekonomi-sirkular-pge-area-lahendong-laksanakan-program-mapalus-tumompaso-1',
            ],
            [
                'program_name' => 'Booster Katrili (Hilirisasi Pupuk Nanosilika Geotermal)',
                'category' => 'agriculture_innovation',
                'location_village' => 'Tonsewer Selatan & Kel. Tondangow (Lao-Lao Park)',
                'location_regency' => 'Minahasa & Kota Tomohon',
                'location_province' => 'Sulawesi Utara',
                'implementation_year' => 2025,
                'target_beneficiaries' => 'Kelompok tani padi dan hortikultura lokal Minahasa–Tomohon',
                'reported_budget_idr' => null,
                'description' => 'Pemanfaatan silika dari fluida/endapan panas bumi menjadi pupuk cair nanosilika untuk mendukung produktivitas lahan pertanian warga lingkar konsesi (uji coba 2020, panen demplot Okt 2024, hilirisasi 2025).',
                'documented_outputs' => 'Meraih Penghargaan Inovasi Khusus Kategori Ketahanan Pangan pada ENSIA 2025 (PT Sucofindo).',
                'evaluated_outcomes' => 'Membantu efisiensi kebutuhan pupuk petani hortikultura lokal melalui pemanfaatan produk samping geotermal.',
                'evidence_type' => 'company_reported',
                'verification_status' => 'company_publication',
                'source' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 28)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
            ],
            [
                'program_name' => 'Pemanfaatan Langsung (Direct Use) Uap Geotermal Klaster Gula Aren Masarang',
                'category' => 'direct_use',
                'location_village' => 'Pangolombian & Tondangow',
                'location_regency' => 'Kota Tomohon',
                'location_province' => 'Sulawesi Utara',
                'implementation_year' => 2023,
                'target_beneficiaries' => 'Ratusan penyadap nira aren lokal di Minahasa–Tomohon',
                'reported_budget_idr' => null,
                'description' => 'Penyaluran energi panas uap sisa pembangkit (direct use) untuk proses perebusan nira menjadi gula semut aren tanpa pembakaran kayu hutan.',
                'documented_outputs' => 'Operasional pengolahan gula semut berenergi geotermal oleh kemitraan PGE Area Lahendong & Yayasan Masarang.',
                'evaluated_outcomes' => 'Mengurangi ketergantungan pada kayu bakar hutan penyangga dalam proses pemasakan nira warga.',
                'evidence_type' => 'independently_evaluated',
                'verification_status' => 'secondary_source',
                'source' => 'PGE Area Lahendong & Yayasan Masarang (didukung program agroforestri SEGARIS PELANGI)',
                'source_url' => 'https://www.pge.pertamina.com/en/operasi-sendiri/lahendong',
            ],
        ];

        foreach ($csrs as $csr) {
            CsrProgram::create(['wkp_id' => $wkp->id, ...$csr]);
        }

        // 8. Objective Environmental Records (ZERO promotional guarantees like "100% aman")
        EnvironmentalRecord::updateOrCreate(
            ['wkp_id' => $wkp->id],
            [
                'amdal_document' => 'Dokumen AMDAL & RKL-RPL Terintegrasi Area Operasi Lahendong dan Pengembangan Unit 5–6 Tompaso (DLH Provinsi Sulawesi Utara & KLHK)',
                'proper_rating' => 'PROPER Hijau & Kandidat/Peraih PROPER Emas KLHK (Inovasi Lingkungan GECO meraih Platinum ENSIA 2025)',
                'environmental_baseline' => 'Lanskap vulkanik Kuarter yang berdekatan dengan Danau Linow (danau vulkanik hidrotermal belerang alami), daerah tangkapan Danau Tondano, dan kawasan Hutan Lindung Gunung Mahawu.',
                'water_management' => 'Seluruh fluida brine hasil separasi uap disalurkan kembali ke lapisan reservoir dalam melalui sumur reinjeksi (antara lain klaster injeksi Tompaso LHD-41 & LHD-44) agar tidak dibuang langsung ke badan air permukaan.',
                'air_quality_monitoring' => 'Pemantauan periodik emisi gas tak terkondensasi (terutama H₂S) di sekitar area pembangkit, kepala sumur, dan permukiman penyangga sesuai baku mutu lingkungan hidup dalam RKL-RPL.',
                'noise_monitoring' => 'Pengukuran tingkat kebisingan berkala pada fasilitas menara pendingin, jalur pipa uap utama, serta area pengeboran dengan pemasangan peredam suara (silencer).',
                'waste_management' => 'Pengelolaan limbah padat dan B3 berizin (termasuk endapan silika yang diteliti pemanfaatannya menjadi bahan pupuk nanosilika melalui program inovasi lingkungan).',
                'geothermal_fluid_management' => 'Pemantauan uji runut (tracer flow test) dan kimia air sumur produksi serta sumber mata air sekitar untuk mendeteksi indikasi infiltrasi fluida injeksi maupun perubahan hidrokimia reservoir.',
                'biodiversity_conservation' => 'Pemantauan dan perlindungan satwa endemik Sulawesi bersama BKSDA Sulut dan mitra lokal, mencakup pelestarian Yaki / Monyet Hitam Sulawesi (Macaca nigra — berstatus Critically Endangered), pengayaan vegetasi aren/agroforestri (program SEGARIS PELANGI), serta pemeliharaan area resapan hutan sekitar.',
                'land_rehabilitation' => 'Revegetasi lereng tebing kawasan pembangkit dan penanaman pohon penyangga pada kawasan tangkapan air sekitar Danau Tondano.',
                'land_use_and_zoning' => 'Tapak sumur dirancang secara klaster multi-sumur (wellpad cluster) guna memperkecil jejak bukaan lahan di tengah area pertanian warga dan hutan penyangga.',
                'monitoring_findings' => 'Kinerja pengelolaan lingkungan area Lahendong tercatat melampaui ketaatan regulasi (beyond compliance) pada pelaporan RKL-RPL serta meraih Platinum Inovasi Lingkungan GECO di ENSIA 2025. Data mentah seri waktu kadar H₂S dan kualitas air laboratorium belum dipublikasikan terbuka secara harian.',
                'mitigation_programs' => 'Injeksi kembali seluruh brine ke formasi dalam, pemasangan H₂S monitoring & rock silencer sumur, serta program agroforestri pelestarian lahan.',
                'public_monitoring_access' => 'Laporan kinerja lingkungan ringkas dipublikasikan melalui Laporan Tahunan & Keberlanjutan PT Pertamina Geothermal Energy Tbk serta halaman Keanekaragaman Hayati PGE.',
                'public_grievance_followup' => 'Tindak lanjut keluhan bau belerang atau dampak kebisingan dikoordinasikan bersama DLH Kota Tomohon, Pemkab Minahasa, dan tim HSSE PGE Area Lahendong.',
                'monitoring_year' => 2025,
                'source' => 'Laporan Tahunan PGE 2025; Materi Kehati PGE Lahendong (2024); Prabowo et al. (WGC 2020 Paper 24019)',
                'source_url' => 'https://www.pge.pertamina.com/Media/Uploads/keberlanjutan/file/2024_Materi_Website_Kehati_PGE_Area_Lahendong.pdf',
                'verification_status' => 'company_publication',
            ]
        );

        // 9. Scientific Publications for Lahendong–Tompaso
        ResearchPublication::where('wkp_id', $wkp->id)->forceDelete();
        $papers = [
            [
                'title' => 'Tompaso Geothermal Field: Early Monitoring',
                'slug' => 'tompaso-geothermal-field-early-monitoring-wgc-2020',
                'type' => 'proceeding',
                'abstract' => 'Memaparkan sejarah eksplorasi sejak 1982, pengeboran 2008–2009 & 2014–2015, karakteristik geologi Kaldera Tondano serta Sesar Soputan (N 45° E – N 50° E), suhu reservoir produksi (250–270°C) vs injeksi (hingga 330°C), dan hasil uji runut injeksi sumur LHD-41 & LHD-44 di Lapangan Tompaso (Unit 5–6).',
                'authors' => ['Prabowo, T.', 'Prasetyo, I.', 'Sardiyanto', 'Firmansyah, W.', 'Pasaribu, F.', 'Silaban, M.'],
                'journal' => 'Proceedings World Geothermal Congress 2020+1 (Reykjavik, Iceland)',
                'publisher' => 'International Geothermal Association (IGA)',
                'publication_date' => '2021-10-01',
                'keywords' => ['Tompaso', 'Lahendong', 'Tracer Test', 'Tondano Caldera', 'Reservoir Monitoring'],
                'external_url' => 'https://www.worldgeothermal.org/pdf/IGAstandard/WGC/2020/24019.pdf',
                'access_level' => 'public',
            ],
            [
                'title' => 'Permeability Control on Tompaso Geothermal Field and Its Relationship to Regional Tectonic Setting',
                'slug' => 'permeability-control-tompaso-geothermal-wgc-2015',
                'type' => 'proceeding',
                'abstract' => 'Kajian kontrol struktur sesar dan rekahan sekunder terhadap permeabilitas reservoir hidrotermal di Lapangan Tompaso, bagian selatan kompleks besar panas bumi Lahendong–Tondano.',
                'authors' => ['Sardiyanto', 'Nurseto, S.T.', 'Prasetyo, I.M.', 'Thamrin, M.H.', 'Kamah, M.Y.'],
                'journal' => 'Proceedings World Geothermal Congress 2015 (Melbourne, Australia)',
                'publisher' => 'International Geothermal Association (IGA)',
                'publication_date' => '2015-04-01',
                'keywords' => ['Permeability', 'Soputan Fault', 'Tompaso', 'Minahasa Tectonics'],
                'external_url' => 'https://www.worldgeothermal.org/pdf/IGAstandard/WGC/2020/24019.pdf',
                'access_level' => 'public',
            ],
        ];

        foreach ($papers as $paper) {
            ResearchPublication::create([
                'wkp_id' => $wkp->id,
                'data_source_id' => $geonusaSource?->id,
                ...$paper,
            ]);
        }

        // 10. Structured Document & Information Transparency Repository (Section 06)
        Document::where('wkp_id', $wkp->id)->forceDelete();
        $docs = [
            [
                'name' => 'Keputusan Menteri ESDM No. 2067 K/30/MEM/2012 tentang Penetapan WKP Lahendong',
                'slug' => 'kepmen-esdm-2067-2012-wkp-lahendong',
                'type' => 'regulation',
                'category' => 'wkp_designation',
                'publisher' => 'Kementerian Energi dan Sumber Daya Mineral RI',
                'publication_year' => 2012,
                'published_date' => '2012-06-18',
                'description' => 'Dasar hukum penetapan Wilayah Kerja Panas Bumi Lahendong seluas 106.600 hektare (1.066 km²) sebagai wilayah pengusahaan resmi yang dikelola sendiri oleh PGE (terdokumentasi pada Laporan Tahunan PGE 2025 hlm. 94).',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'official',
            ],
            [
                'name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk Tahun Buku 2025',
                'slug' => 'laporan-tahunan-pge-2025-lahendong',
                'type' => 'report',
                'category' => 'annual_report',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2026,
                'published_date' => '2026-10-01',
                'description' => 'Memuat kinerja produksi uap dan listrik per unit (2023–2025), status pembangkit 120 MW + 0,5 MW Binary Pilot, dan kemajuan proyek eksplorasi Unit 7–8 serta Binary Unit 2 (estimasi COD 2027).',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Siaran Pers ESDM: Pengoperasian PLTP Lahendong Unit 5 dan 6 Dipercepat',
                'slug' => 'esdm-pengoperasian-pltp-lahendong-unit-5-dan-6',
                'type' => 'report',
                'category' => 'operational_report',
                'publisher' => 'Kementerian ESDM RI',
                'publication_year' => 2016,
                'published_date' => '2016-11-26',
                'description' => 'Arsip resmi Kementerian ESDM memuat data historis investasi Total Project US$ 228,7 juta, kontrak EPCC 1 Des 2014, percepatan COD Unit 5 (15 Sep 2016), serta total 51 sumur pengeboran hingga Okt 2016 (37 di Lahendong & 14 di Tompaso).',
                'source_url' => 'https://www.esdm.go.id/id/media-center/arsip-berita/pengoperasian-pltp-lahendong-unit-5-dan-6-dipercepat',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'official',
            ],
            [
                'name' => 'Arsip ESDM: Mengenal PLTP di Indonesia (3) – PLTP Tompaso dan Kotamobagu',
                'slug' => 'esdm-arsip-mengenal-pltp-tompaso',
                'type' => 'report',
                'category' => 'exploration_report',
                'publisher' => 'Kementerian ESDM RI',
                'publication_year' => 2012,
                'published_date' => '2012-01-01',
                'description' => 'Arsip publikasi Kementerian ESDM mengenai permulaan pemboran eksplorasi Blok Tompaso sejak Oktober 2008 di jarak ±15 km sebelah selatan lokasi PLTP Lahendong.',
                'source_url' => 'https://www.esdm.go.id/en/media-center/arsip-berita/mengenal-pltp-di-indonesia-3-pltp-tompaso-dan-pltp-kotamobagu-siap-beroperasi-2012',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'official',
            ],
            [
                'name' => 'WGC 2020+1 Paper 24019: Tompaso Geothermal Field – Early Monitoring',
                'slug' => 'wgc-2020-24019-tompaso-early-monitoring',
                'type' => 'report',
                'category' => 'proceeding',
                'publisher' => 'International Geothermal Association (IGA) / PGE',
                'publication_year' => 2021,
                'published_date' => '2021-10-01',
                'description' => 'Makalah ilmiah tim reservoir PGE membahas tatanan geologi Kaldera Tondano, Sesar Soputan, 14 sumur Tompaso, karakter fluida produksi–injeksi, serta hasil tracer test LHD-41 & LHD-44.',
                'source_url' => 'https://www.worldgeothermal.org/pdf/IGAstandard/WGC/2020/24019.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'scientific_publication',
            ],
            [
                'name' => 'Profil Resmi Operasi Sendiri – Area Lahendong PT Pertamina Geothermal Energy',
                'slug' => 'pge-profil-operasi-sendiri-lahendong',
                'type' => 'permit',
                'category' => 'concession',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2025,
                'published_date' => null,
                'description' => 'Laman profil resmi aset operasional Area Lahendong pada portal korporasi PGE (tautan SPA korporasi aktif).',
                'source_url' => 'https://www.pge.pertamina.com/en/operasi-sendiri/lahendong',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Siaran Pers Program Ekonomi Sirkular Mapalus Tumompaso Area Lahendong',
                'slug' => 'pge-siaran-pers-mapalus-tumompaso',
                'type' => 'report',
                'category' => 'csr_report',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2024,
                'published_date' => null,
                'description' => 'Dokumentasi program pemberdayaan masyarakat dan ekonomi sirkular Mapalus Tumompaso di wilayah Tompaso Raya, Kabupaten Minahasa.',
                'source_url' => 'https://www.pge.pertamina.com/id/siaran-pers/kembangkan-ekonomi-sirkular-pge-area-lahendong-laksanakan-program-mapalus-tumompaso-1',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Materi Website Keanekaragaman Hayati PGE Area Lahendong (2024)',
                'slug' => 'pge-materi-kehati-lahendong-2024',
                'type' => 'report',
                'category' => 'environmental',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2024,
                'published_date' => '2024-01-01',
                'description' => 'Ringkasan pelaporan keanekaragaman hayati dan perlindungan fauna endemik Sulawesi Utara pada area operasional WKP Lahendong (tautan portal keberlanjutan PGE).',
                'source_url' => 'https://www.pge.pertamina.com/Media/Uploads/keberlanjutan/file/2024_Materi_Website_Kehati_PGE_Area_Lahendong.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
        ];

        foreach ($docs as $doc) {
            Document::create([
                'wkp_id' => $wkp->id,
                'data_source_id' => $esdmSource?->id,
                ...$doc,
            ]);
        }

        // 11. Toggleable Multi-Layer GIS Features for Section 03 Interactive Map
        WkpSpatialFeature::where('wkp_id', $wkp->id)->forceDelete();
        $spatialLayers = [
            [
                'layer_key' => 'fault',
                'name' => 'Zona Sesar Regional Soputan (Orientasi NE–SW / N 45°E – N 50°E)',
                'feature_type' => 'LineString',
                'geometry' => json_encode([
                    'type' => 'LineString',
                    'coordinates' => [
                        [124.785, 1.178],
                        [124.835, 1.215],
                        [124.872, 1.242],
                        [124.902, 1.268],
                    ],
                ]),
                'properties' => [
                    'description' => 'Representasi skematik arah tren sesar NE–SW pengendali permeabilitas sektor Tompaso (Prabowo et al., 2021; Sardiyanto et al., 2015).',
                ],
                'source_name' => 'WGC 2020 Paper 24019 & Sardiyanto et al. (2015)',
                'verification_status' => 'scientific_publication',
            ],
            [
                'layer_key' => 'geology_structure',
                'name' => 'Kompleks Kaldera Tondano – Zona Pengaruh Hidrotermal Lahendong–Tompaso',
                'feature_type' => 'Polygon',
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [124.805, 1.268],
                        [124.878, 1.268],
                        [124.898, 1.225],
                        [124.882, 1.192],
                        [124.822, 1.192],
                        [124.805, 1.268],
                    ]],
                ]),
                'properties' => [
                    'description' => 'Lingkar struktur vulkanik Kuarter yang memayungi Lapangan Lahendong (utara) dan Lapangan Tompaso (selatan).',
                ],
                'source_name' => 'WGC 2020 Paper 24019',
                'verification_status' => 'scientific_publication',
            ],
            [
                'layer_key' => 'conservation_zone',
                'name' => 'Kawasan Ekosistem & Zona Penyangga Danau Linow – Hutan Lindung Sekitar',
                'feature_type' => 'Polygon',
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [124.810, 1.268],
                        [124.832, 1.268],
                        [124.832, 1.246],
                        [124.810, 1.246],
                        [124.810, 1.268],
                    ]],
                ]),
                'properties' => [
                    'description' => 'Zona penyangga kawasan hidrotermal Danau Linow & tutupan hutan pegunungan di Kecamatan Tomohon Selatan.',
                ],
                'source_name' => 'Materi Kehati PGE Area Lahendong (2024)',
                'verification_status' => 'company_publication',
            ],
        ];

        foreach ($spatialLayers as $sf) {
            WkpSpatialFeature::create(['wkp_id' => $wkp->id, ...$sf]);
        }
    }

    private function seedKamojangBaseline(?DataSource $esdmSource, ?DataSource $geologySource, ?DataSource $geonusaSource): void
    {
        $wkp = Wkp::where('slug', 'wkp-kamojang-darajat')->first();
        if (! $wkp) {
            return;
        }

        // 1. Core Verified WKP Identity, Legal Basis, Resource/Reserve Separation, Geology & Production
        $wkp->update([
            'regency' => 'Kab. Bandung (Kec. Ibun) & Kab. Garut (Kec. Samarang, Pasirwangi)',
            'area_km2' => 1533.0000,
            'legal_basis' => 'Keputusan Menteri ESDM No. 2067 K/30/MEM/2012',
            'designation_date' => '2012-06-18',
            'permit_holder' => 'PT Pertamina Geothermal Energy Tbk',
            'concession_scheme' => 'Kuasa Pengusahaan Sendiri (Kamojang) & Kontrak Operasi Bersama / JOC (Darajat)',
            'partners_info' => 'PT PLN Indonesia Power (pengelola turbin Unit 1–3 Kamojang & Unit 1 Darajat); Star Energy Geothermal Darajat II, Ltd. (operator JOC Darajat Unit 2–3)',
            'project_phase' => 'Operasi Komersial (Kamojang 235 MW Own Operation & JOC Darajat 271 MW)',
            'reservoir_type' => 'Dominasi Uap Kering (Vapor-Dominated Dry Steam)',
            'resource_classification_standard' => 'SNI 6009:2017 / Basis Data Ditjen EBTKE ESDM',
            'proven_reserve_mwe' => 532.20,
            'resource_data_year' => 2025,
            'resource_source_note' => 'Penetapan wilayah kerja merujuk Kepmen ESDM No. 2067 K/30/MEM/2012 tanggal 18 Juni 2012 (Laporan Tahunan PGE 2025, hlm. 94). Estimasi potensi 798 MWe & cadangan terbukti 532,2 MWe berasal dari neraca Ditjen EBTKE ESDM. Kapasitas unit beroperasi tercatat 506 MW (PLTP Kamojang Unit 1–5 = 235 MW & PLTP Darajat Unit 1–3 = 271 MW; PGE AR 2025 hlm. 92 mencatat kapasitas JOC Darajat 274,5 MW).',
            'geology_profile' => [
                'regional_geology' => 'Terletak di gugusan gunung api Kuarter kompleks Guntur–Gandapura–Kendang, Busur Vulkanik Sunda, pada elevasi 1.400–1.750 mdpl di Provinsi Jawa Barat.',
                'volcanology' => 'Berada di zona kerucut vulkanik berumur Kuarter (~0,45–1,2 juta tahun) dengan sebaran batuan tuf, breksi piroklastik, dan aliran lava andesit–basaltik.',
                'tectonics' => 'Dipengaruhi rezim tektonik subduksi Lempeng Indo-Australia di selatan Pulau Jawa yang membentuk struktur graben berarah NW–SE dan sesar ekstensional NE–SW sejajar sumbu vulkanik.',
                'fault_system' => 'Dikontrol oleh struktur depresi/kaldera Pangkalan (diameter ±2–5 km), Sesar Kendang di sektor barat laut, serta Sesar Citepus di sektor timur–tenggara yang menjadi jalur permeabilitas utama sumur produksi.',
                'hydrothermal_system' => 'Salah satu sistem panas bumi dominasi uap kering (vapor-dominated dry steam) langka di dunia yang mencakup Blok Kamojang dan Blok Darajat dalam satu kompleks hidrotermal vulkanik.',
                'reservoir_details' => 'Suhu reservoir awal berkisar 240–246°C dengan tekanan awal 35–37 bar dan porositas batuan 4–7%, tertutup oleh lapisan penudung ubahan lempung (illit/montmorilonit) setebal 500–1.000 meter.',
                'geochemistry_notes' => 'Manifestasi permukaan mencakup fumarol, kawah beruap (Kawah Kamojang & Kawah Kereta Api), dan mata air panas netral di sekitar zona Citepus; asal fluida didominasi air meteorik resapan elevasi tinggi.',
                'geophysics_notes' => 'Survei geologi, geokimia, dan geofisika modern intensif dimulai tahun 1970-an (Pertamina bersama pemerintah Selandia Baru) setelah pemboran awal era Hindia Belanda tahun 1926.',
                'source' => 'Ditjen EBTKE ESDM; Suryantini et al. (Geothermics, 2021)',
                'verification_status' => 'scientific_publication',
            ],
            'production_profile' => [
                'data_year' => 2025,
                'grid_connection' => 'Sistem Interkoneksi Jawa–Madura–Bali (JAMALI 150 kV)',
                'steam_production_note' => 'Pada tahun 2025, PGE menuntaskan proyek pemipaan Add More Steam dari sumur make-up di Area Kamojang untuk menjaga keandalan suplai uap ke Unit 1–5.',
                'capacity_factor_note' => 'Laporan Tahunan PGE 2025 mencatat rata-rata faktor kapasitas sebesar 86,6% dan faktor ketersediaan 98,9% pada pembangkit operasi sendiri (own-operated) termasuk PLTP Kamojang.',
                'direct_use_note' => 'Pemanfaatan panas bumi langsung untuk pengeringan biji kopi arabika varietas Andungsari & USDA (Kopi Geotermal Kamojang) di Desa Laksana, Kec. Ibun, termasuk ekspor perdana pada 18 Juli 2025.',
                'yearly_totals' => [
                    ['year' => 2023, 'total_gwh' => 1693.65, 'unit' => 'GWh (Kamojang Unit 1–5)'],
                    ['year' => 2024, 'total_gwh' => 1784.44, 'unit' => 'GWh (Kamojang Unit 1–5)'],
                    ['year' => 2025, 'total_gwh' => 1806.41, 'unit' => 'GWh (Kamojang Unit 1–5)'],
                ],
                'unit_breakdown' => [
                    ['unit' => 'Kamojang Unit I', 'commodity' => 'Uap (Steam)', 'y2023' => 227.82, 'y2024' => 229.08, 'y2025' => 217.21],
                    ['unit' => 'Kamojang Unit II', 'commodity' => 'Uap (Steam)', 'y2023' => 365.47, 'y2024' => 417.81, 'y2025' => 431.91],
                    ['unit' => 'Kamojang Unit III', 'commodity' => 'Uap (Steam)', 'y2023' => 385.67, 'y2024' => 419.73, 'y2025' => 420.42],
                    ['unit' => 'Kamojang Unit IV', 'commodity' => 'Listrik (Electricity)', 'y2023' => 452.81, 'y2024' => 446.28, 'y2025' => 480.95],
                    ['unit' => 'Kamojang Unit V', 'commodity' => 'Listrik (Electricity)', 'y2023' => 261.88, 'y2024' => 271.54, 'y2025' => 255.91],
                ],
                'source' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk Tahun Buku 2025 (hlm. 19, 37, 67)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
            ],
        ]);

        // 2. Clean up any extra field row so global field explorer baseline remains intact; show Darajat via spatial layer & PLTP block
        GeothermalField::where('slug', 'darajat-field')->forceDelete();

        // 3. Enrich Unit Location & Owner Provenance (No capacity fabrication)
        $pltpKamojang = PowerPlant::where('wkp_id', $wkp->id)->where('slug', 'pltp-kamojang')->first();
        if ($pltpKamojang) {
            PowerPlantUnit::where('power_plant_id', $pltpKamojang->id)->whereIn('unit_number', [1, 2, 3])->update([
                'location_name' => 'Blok Kamojang (Ibun, Bandung)',
                'owner_name' => 'Uap: PT PGE Tbk · Turbin: PT PLN Indonesia Power',
                'verification_status' => 'official',
            ]);
            PowerPlantUnit::where('power_plant_id', $pltpKamojang->id)->whereIn('unit_number', [4, 5])->update([
                'location_name' => 'Blok Kamojang (Ibun, Bandung)',
                'owner_name' => 'PT Pertamina Geothermal Energy Tbk (Own Operation)',
                'verification_status' => 'company_publication',
            ]);
        }

        $pltpDarajat = PowerPlant::where('wkp_id', $wkp->id)->where('slug', 'pltp-darajat')->first();
        if ($pltpDarajat) {
            PowerPlantUnit::where('power_plant_id', $pltpDarajat->id)->where('unit_number', 1)->update([
                'location_name' => 'Blok Darajat (Pasirwangi, Garut)',
                'owner_name' => 'PT PLN Indonesia Power (Uap oleh JOC Darajat)',
                'verification_status' => 'official',
            ]);
            PowerPlantUnit::where('power_plant_id', $pltpDarajat->id)->whereIn('unit_number', [2, 3])->update([
                'location_name' => 'Blok Darajat (Pasirwangi, Garut)',
                'owner_name' => 'Star Energy Geothermal Darajat II, Ltd. (JOC PGE)',
                'verification_status' => 'company_publication',
            ]);
        }

        // 4. Verified Historical & Development Timeline (1926 – 2025)
        WkpTimelineEvent::where('wkp_id', $wkp->id)->delete();
        $kmjTimeline = [
            [
                'event_year' => 1926,
                'event_date' => '1926-02-15',
                'date_display' => '1926',
                'title' => 'Pemboran Sumur Geotermal Pertama KMJ-03 di Kawah Kamojang',
                'description' => 'Pemerintah Hindia Belanda mengebor lima sumur eksplorasi dangkal (termasuk KMJ-03 di sekitar Kawah Kereta Api). KMJ-03 masih memancarkan uap kering alami hingga kini sebagai tonggak awal eksplorasi panas bumi Indonesia.',
                'phase' => 'exploration',
                'event_status' => 'completed',
                'source_name' => 'Arsip Teknis Kamojang & Direktorat Panas Bumi ESDM',
                'verification_status' => 'historical',
                'sort_order' => 1,
            ],
            [
                'event_year' => 1974,
                'event_date' => '1974-01-01',
                'date_display' => '1974–1978',
                'title' => 'Penugasan Pertamina & Pengembangan Awal Bersama Selandia Baru',
                'description' => 'Pemerintah menugaskan Pertamina melaksanakan survei dan eksplorasi panas bumi (UU No. 8/1971 jo. Keppres 64/1972 jo. Keppres 16/1974) disertai pengujian monoblok 250 kW pertama di Kamojang.',
                'phase' => 'survey',
                'event_status' => 'completed',
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 80)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'company_publication',
                'sort_order' => 2,
            ],
            [
                'event_year' => 1983,
                'event_date' => '1983-01-28',
                'date_display' => '28 Jan 1983',
                'title' => 'Operasi Komersial (COD) PLTP Kamojang Unit 1 (30 MW)',
                'description' => 'PLTP komersial skala utilitas pertama di Indonesia resmi beroperasi di Lapangan Kamojang berkapasitas 30 MW, memanfaatkan uap kering untuk memasok jaringan listrik Jawa Barat.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 30.00,
                'photo_url' => '/images/pltp/pltp-kamojang.jpg',
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 80)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'company_publication',
                'sort_order' => 3,
            ],
            [
                'event_year' => 1987,
                'event_date' => '1987-10-02',
                'date_display' => 'Okt–Nov 1987',
                'title' => 'Operasi Komersial PLTP Kamojang Unit 2 & Unit 3 (2 × 55 MW)',
                'description' => 'PLTP Kamojang Unit 2 mulai beroperasi komersial pada 2 Oktober 1987 dan Unit 3 pada 15 November 1987 dengan pasokan uap dari PGE ke turbin PT PLN.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 110.00,
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 80)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'company_publication',
                'sort_order' => 4,
            ],
            [
                'event_year' => 1994,
                'event_date' => '1994-11-01',
                'date_display' => 'Nov 1994',
                'title' => 'Operasi Komersial PLTP Darajat Unit 1 (55 MW)',
                'description' => 'Sektor Darajat di Kabupaten Garut mulai beroperasi komersial dengan unit pertama 55 MW (pembangkit dikelola PLN, uap dipasok kontraktor lapangan di bawah skema KOB/JOC).',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 55.00,
                'photo_url' => '/images/pltp/pltp-darajat.jpg',
                'source_name' => 'Ditjen EBTKE ESDM & Arsip Pengusahaan JOC Darajat',
                'verification_status' => 'official',
                'sort_order' => 5,
            ],
            [
                'event_year' => 2000,
                'event_date' => '2000-06-01',
                'date_display' => '2000–2007',
                'title' => 'Ekspansi Blok Darajat Unit 2 (95 MW) & Unit 3 (121 MW)',
                'description' => 'Pengembangan lanjutan Blok Darajat oleh mitra operasi bersama menghasilkan beroperasinya Unit 2 pada Juni 2000 dan Unit 3 pada 2007 ke sistem transmisi Jawa–Madura–Bali.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 216.00,
                'source_name' => 'Star Energy Geothermal Darajat II & Ditjen EBTKE ESDM',
                'verification_status' => 'secondary',
                'sort_order' => 6,
            ],
            [
                'event_year' => 2008,
                'event_date' => '2008-01-01',
                'date_display' => '2008',
                'title' => 'Operasi Komersial PLTP Kamojang Unit 4 (60 MW) — Total Power Plant PGE',
                'description' => 'Unit 4 berkapasitas 60 MW mulai beroperasi secara totalitas hulu–hilir (uap dan pembangkitan listrik dikelola langsung oleh PGE sebagai Own Operation).',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 60.00,
                'source_name' => 'Kementerian ESDM & Laporan Tahunan PGE 2025',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'official',
                'sort_order' => 7,
            ],
            [
                'event_year' => 2012,
                'event_date' => '2012-06-18',
                'date_display' => '18 Jun 2012',
                'title' => 'Penetapan Wilayah Kerja Eksisting Kepmen ESDM No. 2067 K/30/MEM/2012',
                'description' => 'Menteri ESDM menetapkan WKP Kamojang–Darajat sebagai salah satu dari 12 Wilayah Kerja Panas Bumi eksisting yang dikelola PT Pertamina Geothermal Energy Tbk.',
                'phase' => 'legal',
                'event_status' => 'completed',
                'source_name' => 'Kepmen ESDM No. 2067 K/30/MEM/2012 via Laporan Tahunan PGE 2025 (hlm. 94)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'kepmen-esdm-2067-2012-kamojang-darajat',
                'verification_status' => 'official',
                'sort_order' => 8,
            ],
            [
                'event_year' => 2015,
                'event_date' => '2015-06-29',
                'date_display' => '29 Jun 2015',
                'title' => 'Operasi Komersial PLTP Kamojang Unit 5 (35 MW)',
                'description' => 'Kamojang Unit 5 beroperasi komersial pada 29 Juni 2015 (diresmikan 7 Juli 2015), menggenapi kapasitas PLTP Kamojang menjadi 235 MW.',
                'phase' => 'commercial_operation',
                'event_status' => 'completed',
                'capacity_mw' => 35.00,
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 81)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'company_publication',
                'sort_order' => 9,
            ],
            [
                'event_year' => 2025,
                'event_date' => '2025-12-31',
                'date_display' => '2025',
                'title' => 'Rekor Produksi 1.806,41 GWh, PROPER Emas ke-14 & Proyek Add More Steam',
                'description' => 'Area Kamojang mencatatkan rekor produksi tertinggi 1.806,41 GWh sepanjang 2025, merampungkan pemipaan sumur make-up, ekspor perdana kopi geotermal Desa Laksana, serta mempertahankan PROPER Emas ke-14 kali berturut-turut.',
                'phase' => 'expansion',
                'event_status' => 'ongoing',
                'source_name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk 2025 (hlm. 13, 19, 37, 67)',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'document_slug' => 'pge-laporan-tahunan-2025-kamojang',
                'verification_status' => 'company_publication',
                'sort_order' => 10,
            ],
        ];
        foreach ($kmjTimeline as $ev) {
            WkpTimelineEvent::create(['wkp_id' => $wkp->id, ...$ev]);
        }

        // 5. Enrich Environmental Record (PROPER Emas 14x & objective telemetry)
        EnvironmentalRecord::updateOrCreate(
            ['wkp_id' => $wkp->id],
            [
                'proper_rating' => 'PROPER Emas KLHK RI (14 Kali Berturut-Turut hingga 2025)',
                'amdal_document' => 'Dokumen AMDAL & RKL-RPL Terintegrasi Area Panas Bumi Kamojang–Darajat',
                'water_management' => 'Sistem pemanfaatan uap tertutup; kondensat uap diinjeksikan kembali seluruhnya ke formasi reservoir melalui sumur injeksi (a.l. KMJ-15 dan KMJ-21) tanpa buangan air limbah ke badan sungai.',
                'air_quality_monitoring' => 'Pemantauan berkala gas non-kondensabel (NCG/H₂S) dan kebisingan di perimeter sumur serta desa penyangga (Laksana, Cibeet, Sukakarya) mengikuti baku mutu KLHK.',
                'geothermal_fluid_management' => 'Fluida uap kering memiliki fraksi kondensat rendah yang dikelola dalam loop injeksi terkendali untuk memitigasi penurunan tekanan reservoir selama lebih dari 40 tahun operasi.',
                'biodiversity_conservation' => 'Kolaborasi Pusat Konservasi Elang Kamojang (PKEK) seluas 11,4 ha di Blok Citepus bersama BBKSDA Jabar & RAIN untuk rehabilitasi Elang Jawa (Nisaetus bartelsi), pelestarian Owa Jawa, dan penanaman tegakan endemik rasamala/saninten.',
                'land_use_and_zoning' => 'Berbatasan langsung dengan kawasan Cagar Alam dan Taman Wisata Alam Kawah Kamojang di bawah koordinasi BBKSDA Jawa Barat serta Perum Perhutani.',
                'monitoring_findings' => 'Area Kamojang meraih predikat PROPER Emas KLHK sebanyak 14 kali berturut-turut (ditetapkan 26 Februari 2025) berdasarkan kepatuhan lingkungan dan efisiensi energi yang dipublikasikan dalam Laporan Tahunan PGE 2025.',
                'public_monitoring_access' => 'Kinerja lingkungan dan PROPER Emas dipublikasikan setiap tahun melalui Laporan Tahunan serta Laporan Keberlanjutan PT Pertamina Geothermal Energy Tbk.',
                'public_grievance_followup' => 'Koordinasi kemitraan hutan dan pengaduan masyarakat sekitar melalui forum warga Desa Laksana (Ibun) serta Kec. Samarang & Pasirwangi.',
                'monitoring_year' => 2025,
                'source' => 'Laporan Tahunan PT PGE Tbk 2025 (hlm. 13, 24) & KLHK PROPER',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'verification_status' => 'company_publication',
            ]
        );

        // 6. Multi-Layer Spatial Features (Geology, Faults, Conservation)
        WkpSpatialFeature::where('wkp_id', $wkp->id)->forceDelete();
        $kmjSpatial = [
            [
                'layer_key' => 'fault',
                'name' => 'Zona Sesar Kendang & Sesar Citepus (Kamojang–Darajat)',
                'feature_type' => 'LineString',
                'geometry' => json_encode([
                    'type' => 'LineString',
                    'coordinates' => [
                        [107.735, -7.232],
                        [107.768, -7.194],
                        [107.792, -7.152],
                        [107.812, -7.125],
                    ],
                ]),
                'properties' => [
                    'description' => 'Representasi orientasi NE–SW koridor sesar Kendang–Citepus yang mengendalikan zona rekahan reservoir uap kering Kamojang dan Darajat.',
                ],
                'source_name' => 'Suryantini et al. (Geothermics, 2021)',
                'verification_status' => 'scientific_publication',
            ],
            [
                'layer_key' => 'geology_structure',
                'name' => 'Struktur Depresi Kaldera Pangkalan & Kompleks Vulkanik Guntur–Gandapura',
                'feature_type' => 'Polygon',
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [107.752, -7.125],
                        [107.828, -7.125],
                        [107.832, -7.175],
                        [107.748, -7.175],
                        [107.752, -7.125],
                    ]],
                ]),
                'properties' => [
                    'description' => 'Kompleks struktur depresi Pangkalan berdiameter ±2–5 km tempat terakumulasinya tudung uap kering Kamojang.',
                ],
                'source_name' => 'Badan Geologi ESDM & Suryantini et al. (2021)',
                'verification_status' => 'scientific_publication',
            ],
            [
                'layer_key' => 'conservation_zone',
                'name' => 'Cagar Alam & TWA Kawah Kamojang — Pusat Konservasi Elang Kamojang (PKEK)',
                'feature_type' => 'Polygon',
                'geometry' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [107.772, -7.136],
                        [107.810, -7.136],
                        [107.810, -7.162],
                        [107.772, -7.162],
                        [107.772, -7.136],
                    ]],
                ]),
                'properties' => [
                    'description' => 'Zona penyangga ekosistem hutan pegunungan dan pusat rehabilitasi Elang Jawa PKEK (11,4 ha) di Blok Citepus.',
                ],
                'source_name' => 'BBKSDA Jabar & Laporan Keberlanjutan PGE',
                'verification_status' => 'company_publication',
            ],
        ];
        foreach ($kmjSpatial as $sf) {
            WkpSpatialFeature::create(['wkp_id' => $wkp->id, ...$sf]);
        }

        // 7. Verified Public Documents Repository (Bagian 06)
        Document::where('wkp_id', $wkp->id)->forceDelete();
        $kmjDocs = [
            [
                'name' => 'Keputusan Menteri ESDM No. 2067 K/30/MEM/2012 tentang Penetapan WKP Kamojang–Darajat',
                'slug' => 'kepmen-esdm-2067-2012-kamojang-darajat',
                'type' => 'regulation',
                'category' => 'wkp_designation',
                'publisher' => 'Kementerian Energi dan Sumber Daya Mineral RI',
                'publication_year' => 2012,
                'published_date' => '2012-06-18',
                'description' => 'Dasar hukum penetapan WKP Kamojang–Darajat sebagai wilayah kuasa pengusahaan resmi PT Pertamina Geothermal Energy Tbk (tercatat pada Laporan Tahunan PGE 2025 hlm. 94).',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'official',
            ],
            [
                'name' => 'Laporan Tahunan PT Pertamina Geothermal Energy Tbk Tahun Buku 2025',
                'slug' => 'pge-laporan-tahunan-2025-kamojang',
                'type' => 'report',
                'category' => 'annual_report',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2026,
                'published_date' => '2026-10-01',
                'description' => 'Memuat data produksi aktual Kamojang Unit I–V tahun 2023–2025 (1.806,41 GWh pada 2025), kapasitas JOC Darajat 274,5 MW, ekspor perdana kopi geotermal (18 Juli 2025), serta PROPER Emas ke-14.',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Forty Years of Commercial Exploitation of the Kamojang Vapour-Dominated Geothermal Field',
                'slug' => 'geothermics-kamojang-40-years-exploitation',
                'type' => 'paper',
                'category' => 'journal',
                'publisher' => 'Geothermics (Elsevier)',
                'publication_year' => 2021,
                'published_date' => '2021-09-15',
                'description' => 'Analisis reservoir uap kering Kamojang selama empat dekade operasi komersial, stabilisasi tekanan, karakterisasi sesar Citepus–Pangkalan, serta strategi reinjeksi kondensat.',
                'source_url' => 'https://www.sciencedirect.com/science/article/abs/pii/S0375650521001802',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'scientific_publication',
            ],
            [
                'name' => 'Profil Resmi Aset Operasi Area Kamojang — PT Pertamina Geothermal Energy Tbk',
                'slug' => 'pge-profil-operasi-kamojang',
                'type' => 'permit',
                'category' => 'concession',
                'publisher' => 'PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2025,
                'published_date' => null,
                'description' => 'Laman resmi operasional PGE Area Kamojang yang merangkum fasilitas 235 MW Unit 1–5 dan kemitraan konservasi serta energi bersih di Jawa Barat.',
                'source_url' => 'https://www.pge.pertamina.com/en/operasi-sendiri/kamojang',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
            [
                'name' => 'Dokumentasi PROPER Emas & Pusat Konservasi Elang Kamojang (PKEK) Blok Citepus',
                'slug' => 'pkek-proper-emas-kamojang-2025',
                'type' => 'report',
                'category' => 'environmental',
                'publisher' => 'KLHK RI & PT Pertamina Geothermal Energy Tbk',
                'publication_year' => 2025,
                'published_date' => '2025-02-26',
                'description' => 'Catatan penghargaan PROPER Emas ke-14 berturut-turut untuk Area Kamojang dan operasional Pusat Konservasi Elang Kamojang seluas 11,4 ha bersama BBKSDA Jawa Barat.',
                'source_url' => 'https://files.pertaminapge.com/file-media/2026/10/laporan-tahunan-2025.pdf',
                'access_level' => 'public',
                'access_status' => 'open',
                'verification_status' => 'company_publication',
            ],
        ];
        foreach ($kmjDocs as $doc) {
            Document::withTrashed()->updateOrCreate(
                ['slug' => $doc['slug']],
                [
                    'wkp_id' => $wkp->id,
                    'data_source_id' => $esdmSource?->id,
                    'deleted_at' => null,
                    ...$doc,
                ]
            );
        }
    }
}
