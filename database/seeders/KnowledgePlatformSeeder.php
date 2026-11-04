<?php

namespace Database\Seeders;

use App\Models\AcademyModule;
use App\Models\DataSource;
use App\Models\Dataset;
use App\Models\Expedition;
use App\Models\ExpeditionStop;
use App\Models\GeothermalProject;
use App\Models\NewsArticle;
use App\Models\Organization;
use App\Models\ResearchPublication;
use App\Models\ResearcherProfile;
use App\Models\Wkp;
use Illuminate\Database\Seeder;

class KnowledgePlatformSeeder extends Seeder
{
    /**
     * Seed Geothermal Academy curriculum, Nusantara Expedition field records,
     * organizations, and researcher profiles.
     */
    public function run(): void
    {
        $wkps = Wkp::all()->keyBy('slug');
        $datasets = Dataset::all()->keyBy('slug');
        $research = ResearchPublication::all()->keyBy('slug');

        // ─── 1. Academic & Industry Organizations ─────────────────────────
        $inaga = Organization::firstOrCreate(
            ['slug' => 'inaga-indonesian-geothermal-association'],
            [
                'name' => 'Asosiasi Panasbumi Indonesia (INAGA / API)',
                'slug' => 'inaga-indonesian-geothermal-association',
                'type' => 'ngo',
                'description' => 'Asosiasi profesional dan industri yang mewadahi para pakar, praktisi, dan perusahaan pengembang panas bumi di Indonesia.',
                'website' => 'https://inaga-api.or.id',
                'contact_email' => 'secretariat@inaga-api.or.id',
            ]
        );

        $itbGeothermal = Organization::firstOrCreate(
            ['slug' => 'itb-geothermal-master-program'],
            [
                'name' => 'Program Magister Teknik Geotermal ITB',
                'slug' => 'itb-geothermal-master-program',
                'type' => 'academic',
                'description' => 'Pusat keunggulan pendidikan pascasarjana dan riset geotermal terkemuka di Asia Tenggara pada Institut Teknologi Bandung.',
                'website' => 'https://geothermal.itb.ac.id',
                'contact_email' => 'geothermal@itb.ac.id',
            ]
        );

        $ugmEnergy = Organization::firstOrCreate(
            ['slug' => 'ugm-geothermal-research-center'],
            [
                'name' => 'Geothermal Research Center Universitas Gadjah Mada (UGM)',
                'slug' => 'ugm-geothermal-research-center',
                'type' => 'academic',
                'description' => 'Pusat studi vulkanologi dan eksplorasi geosains panas bumi pada Fakultas Teknik UGM.',
                'website' => 'https://geothermal.ft.ugm.ac.id',
                'contact_email' => 'geothermal@ugm.ac.id',
            ]
        );

        // ─── 2. Researcher Profiles ───────────────────────────────────────
        $researchersData = [
            [
                'name' => 'Prof. Dr. Ir. Pri Utami, M.Sc.',
                'slug' => 'prof-pri-utami',
                'title' => 'Profesor Geologi Panas Bumi',
                'institution' => 'Universitas Gadjah Mada',
                'organization_id' => $ugmEnergy->id,
                'bio' => 'Pakar mineralogi alterasi hidrotermal dan vulkanologi panas bumi Indonesia. Mantan anggota Council of International Geothermal Association (IGA).',
                'expertise_areas' => ['Hydrothermal Alteration', 'Volcanology', 'Geothermal Exploration', 'Fluid-Rock Interaction'],
                'scopus_id' => '6507421189',
                'orcid_id' => '0000-0002-1234-5678',
                'google_scholar_url' => 'https://scholar.google.com/citations?user=pri_utami_ugm',
                'email' => 'pri.utami@ugm.ac.id',
            ],
            [
                'name' => 'Dr. Eng. Suryantini, S.T., M.Sc.',
                'slug' => 'dr-eng-suryantini',
                'title' => 'Lektor Kepala Geofisika Eksplorasi',
                'institution' => 'Institut Teknologi Bandung',
                'organization_id' => $itbGeothermal->id,
                'bio' => 'Peneliti senior metode elektromagnetik dan magnetotellurik (MT) untuk pemetaan resistivitas reservoir panas bumi Indonesia.',
                'expertise_areas' => ['Magnetotellurics (MT)', 'Electromagnetic Inversion', 'Structural Geology', 'Geothermal Geophysics'],
                'scopus_id' => '56238129000',
                'orcid_id' => '0000-0003-8765-4321',
                'google_scholar_url' => 'https://scholar.google.com/citations?user=suryantini_itb',
                'email' => 'suryantini@itb.ac.id',
            ],
            [
                'name' => 'Dr. Ir. Ali Ashat',
                'slug' => 'dr-ir-ali-ashat',
                'title' => 'Pakar Teknik Reservoir Geotermal',
                'institution' => 'Institut Teknologi Bandung / INAGA',
                'organization_id' => $inaga->id,
                'bio' => 'Konsultan senior teknik reservoir, termodinamika sumur, dan pemodelan numerik lapangan panas bumi Kamojang, Wayang Windu, dan Dieng.',
                'expertise_areas' => ['Reservoir Engineering', 'Thermodynamics', 'Well Testing', 'Production Decline Modeling'],
                'scopus_id' => '36781290111',
                'orcid_id' => '0000-0001-9876-5432',
                'google_scholar_url' => 'https://scholar.google.com/citations?user=ali_ashat_itb',
                'email' => 'ali.ashat@geothermal.itb.ac.id',
            ],
        ];

        foreach ($researchersData as $rd) {
            ResearcherProfile::firstOrCreate(
                ['slug' => $rd['slug']],
                $rd
            );
        }

        // ─── 3. Geothermal Academy Modules ────────────────────────────────
        $academyData = [
            [
                'title' => 'Dasar Sistem Panas Bumi & Tektonik Ring of Fire Indonesia',
                'slug' => 'dasar-sistem-panas-bumi-indonesia',
                'category' => 'fundamentals',
                'summary' => 'Memahami pembentukan energi geotermal, gradien geotermal kerak bumi, dan posisi unik busur vulkanik Sunda dalam menghasilkan reservoir entalpi tinggi.',
                'level' => 'beginner',
                'estimated_minutes' => 25,
                'order_num' => 1,
                'wkp_slug' => 'wkp-kamojang-darajat',
                'content' => "# Modul 1: Dasar Sistem Panas Bumi Indonesia

## 1. Konsep Dasar Panas Bumi
Panas bumi (*geothermal energy*) adalah energi panas alami yang tersimpan di dalam batuan dan fluida di bawah kerak bumi. Di Indonesia, keberadaan energi ini sangat berlimpah karena letak geografisnya yang berada tepat di pertemuan tiga lempeng tektonik aktif dunia:
- **Lempeng Indo-Australia** di selatan
- **Lempeng Eurasia** di utara
- **Lempeng Pasifik** di timur

Zona subduksi ini membentuk **Busur Vulkanik Nusantara (Indonesian Ring of Fire)** sepanjang lebih dari 5.000 km dari ujung barat Sumatera, Jawa, Bali, Nusa Tenggara, hingga lingkar Sulawesi dan Maluku.

## 2. Lima Komponen Kunci Sistem Panas Bumi Hidrotermal
Sebuah sistem panas bumi yang dapat dieksploitasi secara komersial membutuhkan 5 elemen esensial:
1. **Sumber Panas (Heat Source):** Berupa kantong magma aktif atau intrusi batuan beku panas muda pada kedalaman 2–8 km.
2. **Batuan Reservoar (Reservoir Rock):** Formasi batuan berpori atau memiliki permeabilitas rekahan (*fracture permeability*) tinggi yang mampu menampung fluida panas.
3. **Fluida Panas Bumi (Geothermal Fluid):** Air meteorik (hujan) yang meresap ke dalam bumi dan terpanaskan menjadi uap atau air panas bertekanan tinggi.
4. **Batuan Penudung (Cap Rock / Clay Cap):** Lapisan batuan lempung kedap air hasil alterasi hidrotermal yang mencegah panas dan fluida keluar secara bebas ke permukaan.
5. **Mekanisme Pengisian Ulang (Recharge System):** Daerah resapan air hujan di dataran tinggi yang menjaga kelangsungan sirkulasi hidrotermal alami secara berkelanjutan.

## 3. Studi Kasus Nyata: WKP Kamojang
Sebagai contoh lapangan uap kering (*vapour-dominated*) tertua di Indonesia, Kamojang memiliki batuan penudung lempung montmorillonit-illit yang sangat kedap di kedalaman 200–500 meter, mempertahankan uap bersuhu 245°C di bawahnya tanpa hilang ke udara bebas.",
            ],
            [
                'title' => 'Geologi Reservoir & Mineral Alterasi Hidrotermal',
                'slug' => 'geologi-reservoir-mineral-alterasi',
                'category' => 'geology',
                'summary' => 'Mengenal zona permeabilitas sesar, batuan induk vulkanik, dan identifikasi mineral indeks temperatur (epidote, wairakite, actinolite).',
                'level' => 'intermediate',
                'estimated_minutes' => 35,
                'order_num' => 2,
                'wkp_slug' => 'wkp-dieng',
                'research_slug' => 'hydrothermal-alteration-deep-reservoir-dieng',
                'content' => "# Modul 2: Geologi Reservoir & Mineral Alterasi

## 1. Peran Mineral Alterasi sebagai Termometer Alami
Ketika fluida hidrotermal panas berinteraksi dengan batuan samping (*host rocks*), terjadi reaksi pertukaran ion dan pembentukan mineral sekunder yang spesifik terhadap temperatur dan kimia fluida:
- **Zona Smektit:** Suhu < 140°C (Penudung/Clay Cap luar)
- **Zona Illit-Smektit:** Suhu 140°C – 220°C
- **Zona Epidote & Wairakite:** Suhu > 240°C (Indikator reservoir produktif)
- **Zona Actinolite:** Suhu > 290°C (Zona dalam suhu ultra-tinggi)

## 2. Studi Kasus: Sumur HCE-9A Lapangan Sileri Dieng
Di Dataran Tinggi Dieng, kehadiran mineral wairakite dan epidote euhedral pada serbuk bor (*cutting*) sumur HCE-9A pada kedalaman 1.800–2.500 m mengonfirmasi bahwa fluida yang terperangkap berada pada suhu di atas 300°C dengan reservoir bertekanan 78 bar.",
            ],
            [
                'title' => 'Eksplorasi Geofisika: Magnetotellurik (MT) & Resistivitas',
                'slug' => 'eksplorasi-geofisika-magnetotellurik',
                'category' => 'geophysics',
                'summary' => 'Teknik pemetaan tahanan jenis batuan bawah permukaan untuk mendelineasi kubah lempung (conductive clay cap) dan batas reservoar.',
                'level' => 'intermediate',
                'estimated_minutes' => 30,
                'order_num' => 3,
                'wkp_slug' => 'wkp-sarulla',
                'dataset_slug' => 'model-mt-sarulla-geopackage',
                'content' => "# Modul 3: Eksplorasi Geofisika Magnetotellurik (MT)

## 1. Mengapa Metode Resistivitas Efektif untuk Geotermal?
Zona penudung panas bumi yang kaya mineral lempung hidrotermal (khususnya smektit) memiliki tahanan jenis listrik yang sangat rendah (< 10 Ohm.m). Sebaliknya, batuan reservoar bertemperatur tinggi (>240°C) yang terisi mineral illit dan epidot memiliki tahanan jenis yang lebih tinggi (20–100 Ohm.m).

## 2. Pola Khas Kontras Resistivitas:
1. **Lapisan Atas:** Resistivitas sedang (batuan vulkanik permukaan segar)
2. **Conductive Cap (Tudung Konduktif):** Tahanan jenis sangat rendah < 10 Ohm.m berbentuk kubah pelindung (*clay cap dome*)
3. **Resistive Core (Reservoar):** Peningkatan tahanan jenis di bawah tudung konduktif menandakan zona permeabel bertemperatur tinggi tempat sumur harus ditargetkan.",
            ],
            [
                'title' => 'Pembangkit Listrik Tenaga Panas Bumi: Single Flash vs Combined Cycle',
                'slug' => 'teknologi-pltp-single-flash-binary',
                'category' => 'power_plant',
                'summary' => 'Prinsip kerja turbin uap panas bumi, pemisahan fluida di separator, dan pemanfaatan siklus biner (ORC) untuk air garam (brine).',
                'level' => 'advanced',
                'estimated_minutes' => 40,
                'order_num' => 4,
                'wkp_slug' => 'wkp-sarulla',
                'content' => "# Modul 4: Teknologi Pembangkitan Listrik Geotermal

## 1. Pembangkitan Single Flash Steam
Pada sistem dua fasa (*two-phase*), fluida campuran air panas dan uap dialirkan ke **Separator Siklonik**. Uap bertekanan tinggi dipisahkan untuk memutar bilah turbin yang memutar poros generator listrik. Uap keluar turbin dikondensasikan di kondensor dan diinjeksikan kembali.

## 2. Pembangkitan Biner (Binary Cycle / Organic Rankine Cycle)
Pada fluida bersuhu sedang atau air garam (*brine*) hasil pemisahan separator yang masih bersuhu 130–170°C, panasnya dialirkan melalui penukar panas (*heat exchanger*) untuk memanaskan fluida kerja organik (seperti isopentana atau isobutana) yang memiliki titik didih jauh lebih rendah dari air. Uap organik memutar turbin biner tanpa mengeluarkan emisi gas ke atmosfer.

## 3. Kombinasi Sarulla:
PLTP Sarulla 330 MW di Sumatera Utara memadukan turbin flash steam dengan unit biner Ormat OEC di bagian bawah (*bottoming unit*), memanfaatkan 100% energi termal brine sebelum reinjeksi total.",
            ],
        ];

        foreach ($academyData as $ad) {
            $wkp = isset($ad['wkp_slug']) ? $wkps->get($ad['wkp_slug']) : null;
            $dataset = isset($ad['dataset_slug']) ? $datasets->get($ad['dataset_slug']) : null;
            $paper = isset($ad['research_slug']) ? $research->get($ad['research_slug']) : null;

            AcademyModule::firstOrCreate(
                ['slug' => $ad['slug']],
                [
                    'title' => $ad['title'],
                    'slug' => $ad['slug'],
                    'category' => $ad['category'],
                    'summary' => $ad['summary'],
                    'content' => $ad['content'],
                    'level' => $ad['level'],
                    'estimated_minutes' => $ad['estimated_minutes'],
                    'order_num' => $ad['order_num'],
                    'wkp_id' => $wkp?->id,
                    'dataset_id' => $dataset?->id,
                    'research_publication_id' => $paper?->id,
                    'published' => true,
                ]
            );
        }

        // ─── 4. Ekspedisi Panas Bumi Nusantara ────────────────────────────
        $expeditionsData = [
            [
                'title' => 'Ekspedisi Dataran Tinggi Dieng: Vulkanisme, Manifestasi Sileri, dan Transisi Energi Masyarakat',
                'slug' => 'ekspedisi-dataran-tinggi-dieng',
                'theme' => 'Mendekatkan Potensi Panas Bumi pada Pemiliknya',
                'start_date' => '2023-06-10',
                'end_date' => '2023-06-16',
                'province' => 'Jawa Tengah',
                'island' => 'Jawa',
                'latitude' => -7.2185000,
                'longitude' => 109.9082000,
                'summary' => 'Eksplorasi lapangan komprehensif mendokumentasikan manifestasi hidrotermal aktif di Dieng (Kawah Sikidang, Sileri, Candradimuka), memantau temperatur fluida permukaan, serta merekam interaksi sosio-ekologis masyarakat petani kentang dan pariwisata dengan operasi PLTP Geo Dipa Energi.',
                'field_notes' => 'Observasi lapangan dimulai di Kawah Sileri pada elevasi 2.050 mdpl. Lumpur panas bersuhu 92°C terukur stabil dengan tingkat pH 3.4. Tim melakukan wawancara dengan komunitas lokal di Desa Kepakisan mengenai pemanfaatan air buangan hangat untuk pencucian hasil pertanian dan penghangat rumah tangga.',
                'scientific_findings' => '1. Aktivitas fumarola Sileri memperlihatkan fluktuasi emisi gas sulfur dioksida yang berkorelasi dengan curah hujan lokal.\n2. Sumur produksi HCE-9A mempertahankan temperatur reservoir stabil 312°C tanpa indikasi pendinginan dini (*premature cooling*).\n3. Penerimaan masyarakat terhadap proyek ekspansi PLTP Dieng Unit 2 meningkat signifikan melalui program elektrifikasi langsung dan irigasi air geotermal.',
                'wkp_slug' => 'wkp-dieng',
                'participants' => ['Dr. Pri Utami (Lead Geologist)', 'Ir. Hendra Pratama (Reservoir Specialist)', 'Siti Rahma (Social Impact Researcher)', 'Budi Santoso (GIS Field Engineer)'],
                'status' => 'completed',
                'stops' => [
                    [
                        'name' => 'Kawah Sikidang Hydrothermal Vents',
                        'order_num' => 1,
                        'latitude' => -7.2250000,
                        'longitude' => 109.9150000,
                        'observation_date' => '2023-06-11',
                        'manifestation_type' => 'fumarole',
                        'temperature_c' => 94.00,
                        'ph' => 2.80,
                        'observation_notes' => 'Fumarola dan kolam lumpur mendidih dengan endapan belerang sublimasi masif.',
                    ],
                    [
                        'name' => 'Kawah Sileri Phreatic Vent',
                        'order_num' => 2,
                        'latitude' => -7.2140000,
                        'longitude' => 109.8960000,
                        'observation_date' => '2023-06-12',
                        'manifestation_type' => 'mud_pool',
                        'temperature_c' => 92.50,
                        'ph' => 3.40,
                        'observation_notes' => 'Manifestasi air panas dan lumpur vulkanik di dekat sumur injeksi HCE-9A.',
                    ],
                    [
                        'name' => 'Mata Air Hangat Bitingan',
                        'order_num' => 3,
                        'latitude' => -7.1980000,
                        'longitude' => 109.8780000,
                        'observation_date' => '2023-06-14',
                        'manifestation_type' => 'hot_spring',
                        'temperature_c' => 48.00,
                        'ph' => 6.80,
                        'observation_notes' => 'Mata air netral klorida di batas luar kaldera yang dimanfaatkan warga untuk pemandian alami.',
                    ],
                ],
            ],
            [
                'title' => 'Ekspedisi Busur Vulkanik Priangan: Jejak Eksplorasi 1926 Kamojang hingga Wayang Windu',
                'slug' => 'ekspedisi-busur-vulkanik-priangan',
                'theme' => 'Sejarah dan Kontinuitas Energi Bersih Nusantara',
                'start_date' => '2023-09-05',
                'end_date' => '2023-09-10',
                'province' => 'Jawa Barat',
                'island' => 'Jawa',
                'latitude' => -7.1512000,
                'longitude' => 107.7954000,
                'summary' => 'Napak tilas sumur pengeboran geothermal pertama di Asia Tenggara (KMJ-03 tahun 1926) di Kamojang, dilanjutkan studi efisiensi uap kering dan komitmen konservasi hutan elang Jawa di kawasan cagar alam Kamojang dan Wayang Windu.',
                'field_notes' => 'Tim mendokumentasikan sumur KMJ-03 yang dibor sejak zaman kolonial Belanda hampir seabad lalu. Uap kering bertekanan masih keluar secara kontinu pada suhu 140°C tanpa penurunan drastis, membuktikan keandalan luar biasa energi geotermal jika dikelola dengan prinsip reinjeksi berimbang.',
                'scientific_findings' => '1. Karakteristik reservoir uap kering Kamojang terbukti memiliki fraksi gas tak terkondensasi (NCG) sangat rendah (<1%), meminimalkan korosi pipa.\n2. Koridor hutan konservasi di sekitar wellpad Wayang Windu terbukti mendukung habitat satwa langka endemik Elang Jawa (*Nisaetus bartelsi*).',
                'wkp_slug' => 'wkp-kamojang-darajat',
                'participants' => ['Dr. Suryantini (Senior Geophysicist)', 'Ahmad Fadhil (Renewable Energy Analyst)', 'Maya Anggraini (Environmental Officer)'],
                'status' => 'completed',
                'stops' => [
                    [
                        'name' => 'Historic Well KMJ-03 (1926)',
                        'order_num' => 1,
                        'latitude' => -7.1480000,
                        'longitude' => 107.7940000,
                        'observation_date' => '2023-09-06',
                        'manifestation_type' => 'exploration_well',
                        'temperature_c' => 140.00,
                        'ph' => 5.50,
                        'observation_notes' => 'Sumur tertua di Indonesia, masih menghasilkan uap konstan tanpa kompresor.',
                    ],
                    [
                        'name' => 'Kawah Kereta Api Steam Vent',
                        'order_num' => 2,
                        'latitude' => -7.1492000,
                        'longitude' => 107.7981000,
                        'observation_date' => '2023-09-07',
                        'manifestation_type' => 'fumarole',
                        'temperature_c' => 98.50,
                        'ph' => 3.20,
                        'observation_notes' => 'Fumarola bertekanan tinggi dengan suara mendesing menyerupai lokomotif uap kuno.',
                    ],
                ],
            ],
            [
                'title' => 'Ekspedisi Sesar Besar Sumatera (Great Sumatran Fault) & Panas Bumi Sarulla',
                'slug' => 'ekspedisi-sesar-sumatera-sarulla',
                'theme' => 'Energi dari Jalur Patahan Raksasa',
                'start_date' => '2024-01-15',
                'end_date' => '2024-01-21',
                'province' => 'Sumatera Utara',
                'island' => 'Sumatera',
                'latitude' => 1.8480000,
                'longitude' => 99.0850000,
                'summary' => 'Investigasi geologi struktur zona sesar geser aktif Semangko di Tapanuli Utara yang menjadi jalur permeabilitas utama fluida geotermal raksasa Sarulla 330 MW.',
                'field_notes' => 'Pengukuran lapangan di sepanjang lembah graben Sarulla menunjukkan keterkaitan langsung antara zona hancuran sesar (*fault gauge*) dengan munculnya mata air panas bersuhu di atas 80°C.',
                'scientific_findings' => '1. Kontrol struktur tektonik regional sangat dominan dalam mempertahankan permeabilitas rekahan di Sarulla.\n2. Penerapan siklus biner terbukti menekan konsumsi air bersih dan mencegah deposisi silika di permukaan.',
                'wkp_slug' => 'wkp-sarulla',
                'participants' => ['Dr. Ali Ashat (Thermodynamics Expert)', 'Rian Kurniawan (Structural Geologist)', 'Eka Putri (Community Development)'],
                'status' => 'completed',
                'stops' => [
                    [
                        'name' => 'Mata Air Panas Aek Rangat Tarutung',
                        'order_num' => 1,
                        'latitude' => 2.0120000,
                        'longitude' => 98.9750000,
                        'observation_date' => '2024-01-16',
                        'manifestation_type' => 'hot_spring',
                        'temperature_c' => 84.00,
                        'ph' => 6.50,
                        'observation_notes' => 'Mata air panas kaya silika dan kalsium karbonat membentuk terasering travertin alami.',
                    ],
                ],
            ],
        ];

        foreach ($expeditionsData as $ed) {
            $wkp = isset($ed['wkp_slug']) ? $wkps->get($ed['wkp_slug']) : null;

            $expedition = Expedition::firstOrCreate(
                ['slug' => $ed['slug']],
                [
                    'title' => $ed['title'],
                    'slug' => $ed['slug'],
                    'theme' => $ed['theme'],
                    'start_date' => $ed['start_date'],
                    'end_date' => $ed['end_date'],
                    'province' => $ed['province'],
                    'island' => $ed['island'],
                    'latitude' => $ed['latitude'],
                    'longitude' => $ed['longitude'],
                    'summary' => $ed['summary'],
                    'field_notes' => $ed['field_notes'],
                    'scientific_findings' => $ed['scientific_findings'],
                    'wkp_id' => $wkp?->id,
                    'participants' => $ed['participants'],
                    'status' => $ed['status'],
                ]
            );

            foreach ($ed['stops'] as $stop) {
                ExpeditionStop::firstOrCreate(
                    ['expedition_id' => $expedition->id, 'name' => $stop['name']],
                    [
                        'order_num' => $stop['order_num'],
                        'latitude' => $stop['latitude'],
                        'longitude' => $stop['longitude'],
                        'observation_date' => $stop['observation_date'],
                        'manifestation_type' => $stop['manifestation_type'],
                        'temperature_c' => $stop['temperature_c'],
                        'ph' => $stop['ph'],
                        'observation_notes' => $stop['observation_notes'],
                    ]
                );
            }
        }

        // ─── 5. Geothermal Projects Pipeline ──────────────────────────────
        $ebtke = DataSource::where('slug', 'ditjen-ebtke-esdm')->first();

        $projectsData = [
            [
                'name' => 'Proyek PLTP Dieng Unit 2 (55 MWe)',
                'slug' => 'proyek-pltp-dieng-unit-2',
                'wkp_slug' => 'wkp-dieng',
                'type' => 'expansion',
                'status' => 'active',
                'start_date' => '2021-08-01',
                'end_date' => '2025-12-31',
                'budget_usd' => 165000000.00,
                'description' => 'Pembangunan pembangkit listrik panas bumi ekspansi unit ke-2 di Dataran Tinggi Dieng untuk menambah pasokan sistem interkoneksi Jawa-Madura-Bali didanai oleh ADB dan JICA.',
            ],
            [
                'name' => 'Proyek PLTP Patuha Unit 2 (55 MWe)',
                'slug' => 'proyek-pltp-patuha-unit-2',
                'wkp_slug' => 'wkp-pangantenan-patuha',
                'type' => 'expansion',
                'status' => 'active',
                'start_date' => '2021-08-01',
                'end_date' => '2025-12-31',
                'budget_usd' => 158000000.00,
                'description' => 'Peningkatan kapasitas terpasang lapangan Patuha di Jawa Barat melalui pengeboran 12 sumur produksi baru dan pembangunan sistem turbin flash uap tunggal.',
            ],
            [
                'name' => 'Proyek PLTP Ijen Unit 1 (34 MWe)',
                'slug' => 'proyek-pltp-ijen-unit-1',
                'wkp_slug' => 'wkp-ijen-blawan-ijen',
                'type' => 'development',
                'status' => 'active',
                'start_date' => '2020-03-01',
                'end_date' => '2025-06-30',
                'budget_usd' => 140000000.00,
                'description' => 'Pembangunan tahap pertama PLTP di Jawa Timur memanfaatkan manifestasi fluida entalpi tinggi di Kaldera Ijen Blawan oleh Medco Cahaya Geothermal bekerjasama dengan Ormat Technologies.',
            ],
            [
                'name' => 'Proyek PLTP Lumut Balai Unit 2 (55 MWe)',
                'slug' => 'proyek-pltp-lumut-balai-unit-2',
                'wkp_slug' => 'wkp-ulubelu', // nearby regional southern sumatra proxy
                'type' => 'expansion',
                'status' => 'active',
                'start_date' => '2022-06-01',
                'end_date' => '2025-09-30',
                'budget_usd' => 155000000.00,
                'description' => 'Ekspansi kapasitas PLTP Lumut Balai Sumatera Selatan guna memperkuat keandalan pasokan listrik Pulau Sumatera.',
            ],
            [
                'name' => 'Proyek Eksplorasi Delineasi WKP Wayang Windu Unit 3',
                'slug' => 'proyek-eksplorasi-wayang-windu-unit-3',
                'wkp_slug' => 'wkp-wayang-windu',
                'type' => 'exploration',
                'status' => 'planned',
                'start_date' => '2024-02-01',
                'end_date' => '2026-10-31',
                'budget_usd' => 45000000.00,
                'description' => 'Pengeboran delineasi sumur eksplorasi dalam di sektor selatan Wayang Windu guna membuktikan tambahan potensi uap 60 MWe.',
            ],
        ];

        foreach ($projectsData as $proj) {
            $wkp = $wkps->get($proj['wkp_slug']);
            if (! $wkp) {
                continue;
            }

            GeothermalProject::firstOrCreate(
                ['slug' => $proj['slug']],
                [
                    'wkp_id' => $wkp->id,
                    'name' => $proj['name'],
                    'slug' => $proj['slug'],
                    'type' => $proj['type'],
                    'status' => $proj['status'],
                    'start_date' => $proj['start_date'],
                    'end_date' => $proj['end_date'],
                    'budget_usd' => $proj['budget_usd'],
                    'description' => $proj['description'],
                    'data_source_id' => $ebtke?->id,
                ]
            );
        }

        // ─── 6. News & Regulatory Updates ─────────────────────────────────
        $newsData = [
            [
                'title' => 'Pemerintah Dorong Percepatan Eksplorasi Panas Bumi Menuju 23% Bauran EBT Nasional',
                'slug' => 'pemerintah-dorong-percepatan-eksplorasi-panas-bumi-ebt',
                'category' => 'regulatory',
                'summary' => 'Kementerian ESDM merilis pembaruan peta jalan pengembangan panas bumi dengan skema Government Drilling guna memitigasi risiko eksplorasi di hulu.',
                'content' => "Kementerian Energi dan Sumber Daya Mineral (ESDM) Republik Indonesia menegaskan kembali komitmen strategis dalam mempercepat pemanfaatan energi panas bumi nasional. Melalui program penugasan survei pendahuluan dan eksplorasi (PSP-E) serta pembiayaan eksplorasi pemerintah (*Government Drilling*), risiko hulu yang selama ini menjadi kendala utama pengembang swasta diharapkan dapat diminimalkan.\n\nDalam laporannya, kapasitas terpasang PLTP nasional kini telah melampaui 2,4 GW dan ditargetkan meningkat menjadi lebih dari 3,3 GW pada tahun 2030 melalui sinkronisasi RUPTL PLN dan lelang wilayah kerja panas bumi baru di Pulau Sumatera, Jawa, dan Kawasan Timur Indonesia.",
                'author' => 'Divisi Analisis Regulasi GEONUSA',
                'published_at' => '2024-02-14 09:00:00',
                'source_url' => 'https://ebtke.esdm.go.id',
                'is_featured' => true,
                'data_source_id' => $ebtke?->id,
            ],
            [
                'title' => 'Pembangunan PLTP Ijen Unit 1 (34 MWe) Masuki Tahap Akhir Konstruksi Jaringan Transmisi',
                'slug' => 'pltp-ijen-unit-1-tahap-akhir-konstruksi',
                'category' => 'exploration',
                'summary' => 'Proyek panas bumi pertama di ujung timur Jawa bersiap interkoneksi ke jaringan kelistrikan Jawa-Bali pada pertengahan 2025.',
                'content' => "PT Medco Cahaya Geothermal (MCG) bersama konsorsium Ormat Technologies mencatatkan capaian signifikan pada proyek PLTP Ijen Unit 1 (34 MWe) di Bondowoso dan Banyuwangi, Jawa Timur. Setelah keberhasilan uji produksi sumur IJN-A dan IJN-B yang membuktikan fluida entalpi tinggi bertemperatur di atas 280°C, fokus saat ini adalah pemasangan turbin biner siklus tertutup serta penarikan kabel transmisi 150 kV sepanjang 28 km menuju Gardu Induk Banyuwangi.\n\nPembangkit ini diproyeksikan memasok listrik bersih untuk lebih dari 80.000 rumah tangga.",
                'author' => 'Tim Geotermal Jawa Timur GEONUSA',
                'published_at' => '2024-01-28 14:30:00',
                'source_url' => 'https://medcopower.co.id',
                'is_featured' => false,
                'data_source_id' => $ebtke?->id,
            ],
            [
                'title' => 'GEONUSA Institute Rilis Pembaruan Geothermal Atlas Nusantara Berbasis Open GIS',
                'slug' => 'geonusa-rilis-atlas-geotermal-nusantara-open-gis',
                'category' => 'institute',
                'summary' => 'Platform digital GEONUSA memadukan data batas WKP resmi, sebaran sumur PTS, manifestasi kawah, dan publikasi riset terindeks.',
                'content' => "GEONUSA Institute secara resmi meluncurkan Geothermal Intelligence Platform yang mengintegrasikan data spasial batas Wilayah Kerja Panas Bumi (WKP), peta sebaran manifestasi panas bumi, data sumur eksplorasi dan produksi, serta katalog publikasi ilmiah terindeks DOI.\n\nPlatform ini dirancang dengan standar geospasial terbuka GeoJSON dan MapLibre GL, memungkinkan para peneliti, mahasiswa magister geotermal, pengembang industri, dan pembuat kebijakan untuk menganalisis data geotermal Indonesia secara transparan, berbasis bukti, dan kredibel.",
                'author' => 'Sekretariat GEONUSA Institute',
                'published_at' => '2024-03-01 10:00:00',
                'source_url' => 'https://geonusa.org',
                'is_featured' => true,
                'data_source_id' => null,
            ],
            [
                'title' => 'Inovasi Bottoming Unit Ormat OEC di Sarulla Jadi Percontohan Ekstraksi Brine Suhu Rendah',
                'slug' => 'inovasi-orc-sarulla-ekstraksi-brine-asia-tenggara',
                'category' => 'research',
                'summary' => 'Pemanfaatan fluida brine sisa separator dengan siklus rankine organik terbukti meningkatkan efisiensi termal hingga 25% tanpa sumur tambahan.',
                'content' => "Studi komparasi efisiensi pembangkitan menunjukkan bahwa penerapan siklus biner (Organic Rankine Cycle) pada brine buangan di Lapangan Silangkitang dan Namora-I-Langit Sarulla berhasil menghasilkan daya listrik tambahan sebesar puluhan megawatt tanpa perlu melakukan pengeboran sumur baru.\n\nModel ini direkomendasikan untuk diadopsi pada lapangan-lapangan panas bumi dua fasa lainnya di Indonesia, seperti Dieng, Ulubelu, dan Lahendong guna mengoptimalkan kapasitas terpasang nasional secara efisien.",
                'author' => 'Divisi Riset Termal GEONUSA',
                'published_at' => '2023-11-19 16:00:00',
                'source_url' => 'https://inaga-api.or.id',
                'is_featured' => false,
                'data_source_id' => null,
            ],
        ];

        foreach ($newsData as $news) {
            NewsArticle::firstOrCreate(
                ['slug' => $news['slug']],
                $news
            );
        }
    }
}
