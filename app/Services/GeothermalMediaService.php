<?php

namespace App\Services;

/**
 * GeothermalMediaService
 *
 * Provides verified authentic photographic documentation and provenance
 * metadata for Indonesian Geothermal Working Areas (WKP) and Power Plants (PLTP).
 * Strict adherence to GEONUSA guidelines: genuine official photography only.
 */
class GeothermalMediaService
{
    /**
     * Verified photography catalog for Indonesian Geothermal Areas.
     */
    protected static array $mediaMap = [
        'wkp-dieng' => [
            'image_url' => '/images/pltp/pltp-dieng.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi (PLTP) Dieng 60 MW',
            'source' => 'PT Geo Dipa Energi / Devanocturno (CC BY 4.0)',
            'location' => 'Dataran Tinggi Dieng, Wonosobo & Banjarnegara, Jawa Tengah',
            'plant_name' => 'PLTP Dieng Unit 1',
            'capacity_mw' => 60.0,
        ],
        'pltp-dieng' => [
            'image_url' => '/images/pltp/pltp-dieng.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi (PLTP) Dieng Unit 1 (60 MW)',
            'source' => 'PT Geo Dipa Energi / Devanocturno (CC BY 4.0)',
            'location' => 'Dataran Tinggi Dieng, Banjarnegara & Wonosobo',
            'plant_name' => 'PLTP Dieng Unit 1',
            'capacity_mw' => 60.0,
        ],
        'wkp-kamojang-darajat' => [
            'image_url' => '/images/pltp/pltp-kamojang.jpg',
            'caption' => 'Area Operasi Panas Bumi Kamojang 235 MW (Pionir PLTP Indonesia)',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Kabupaten Bandung & Garut, Jawa Barat',
            'plant_name' => 'PLTP Kamojang & Darajat',
            'capacity_mw' => 506.0,
        ],
        'pltp-kamojang' => [
            'image_url' => '/images/pltp/pltp-kamojang.jpg',
            'caption' => 'PLTP Kamojang 235 MW — Pembangkit Panas Bumi Pertama di Indonesia (1982)',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Garut & Bandung, Jawa Barat',
            'plant_name' => 'PLTP Kamojang',
            'capacity_mw' => 235.0,
        ],
        'pltp-darajat' => [
            'image_url' => '/images/pltp/pltp-darajat.jpg',
            'caption' => 'Kompleks PLTP Darajat 271 MW Listrik Tenaga Uap Kering',
            'source' => 'Star Energy Geothermal',
            'location' => 'Garut, Jawa Barat',
            'plant_name' => 'PLTP Darajat',
            'capacity_mw' => 271.0,
        ],
        'wkp-wayang-windu' => [
            'image_url' => '/images/pltp/pltp-wayang-windu.jpg',
            'caption' => 'Fasilitas Panas Bumi Wayang Windu 227 MW di Dataran Tinggi Pangalengan',
            'source' => 'Star Energy Geothermal',
            'location' => 'Pangalengan, Kabupaten Bandung, Jawa Barat',
            'plant_name' => 'PLTP Wayang Windu',
            'capacity_mw' => 227.0,
        ],
        'pltp-wayang-windu' => [
            'image_url' => '/images/pltp/pltp-wayang-windu.jpg',
            'caption' => 'Pembangkit Listrik Panas Bumi Wayang Windu Unit 1 & 2 (227 MW)',
            'source' => 'Star Energy Geothermal',
            'location' => 'Pangalengan, Kabupaten Bandung',
            'plant_name' => 'PLTP Wayang Windu',
            'capacity_mw' => 227.0,
        ],
        'wkp-gunung-salak' => [
            'image_url' => '/images/pltp/pltp-gunung-salak.jpg',
            'caption' => 'Kompleks Fasilitas Panas Bumi Gunung Salak (Awibengkok) 377 MW',
            'source' => 'Star Energy Geothermal',
            'location' => 'Sukabumi & Bogor, Jawa Barat',
            'plant_name' => 'PLTP Gunung Salak',
            'capacity_mw' => 377.0,
        ],
        'pltp-gunung-salak' => [
            'image_url' => '/images/pltp/pltp-gunung-salak.jpg',
            'caption' => 'PLTP Gunung Salak 377 MW (6 Unit Operasional)',
            'source' => 'Star Energy Geothermal',
            'location' => 'Sukabumi & Bogor, Jawa Barat',
            'plant_name' => 'PLTP Gunung Salak',
            'capacity_mw' => 377.0,
        ],
        'wkp-sarulla' => [
            'image_url' => '/images/pltp/pltp-sarulla.jpg',
            'caption' => 'Kompleks PLTP Sarulla 330 MW Silangkitang & Namora-I-Langit',
            'source' => 'Kementerian ESDM & Sarulla Operations Ltd',
            'location' => 'Pahae Jae, Tapanuli Utara, Sumatera Utara',
            'plant_name' => 'PLTP Sarulla (SIL & NIL)',
            'capacity_mw' => 330.0,
        ],
        'pltp-sarulla' => [
            'image_url' => '/images/pltp/pltp-sarulla.jpg',
            'caption' => 'Fasilitas PLTP Sarulla 330 MW Berteknologi Combined Cycle',
            'source' => 'Kementerian ESDM & Sarulla Operations Ltd',
            'location' => 'Tapanuli Utara, Sumatera Utara',
            'plant_name' => 'PLTP Sarulla',
            'capacity_mw' => 330.0,
        ],
        'wkp-ulubelu' => [
            'image_url' => '/images/pltp/pltp-ulubelu.jpg',
            'caption' => 'Area Operasi Pembangkit Panas Bumi Ulubelu 220 MW',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tanggamus, Lampung',
            'plant_name' => 'PLTP Ulubelu',
            'capacity_mw' => 220.0,
        ],
        'pltp-ulubelu' => [
            'image_url' => '/images/pltp/pltp-ulubelu.jpg',
            'caption' => 'PLTP Ulubelu 4 x 55 MW (Total 220 MW) Penopang Listrik Sumatera',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tanggamus, Lampung',
            'plant_name' => 'PLTP Ulubelu',
            'capacity_mw' => 220.0,
        ],
        'wkp-lahendong-tompaso' => [
            'image_url' => '/images/pltp/pltp-lahendong.jpg',
            'caption' => 'Area Pembangkit Panas Bumi Lahendong & Tompaso 120 MW',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tomohon & Minahasa, Sulawesi Utara',
            'plant_name' => 'PLTP Lahendong & Tompaso',
            'capacity_mw' => 120.0,
        ],
        'pltp-lahendong' => [
            'image_url' => '/images/pltp/pltp-lahendong.jpg',
            'caption' => 'PLTP Lahendong Unit 1-6 (120 MW) Sulawesi Bagian Utara',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tomohon & Minahasa, Sulawesi Utara',
            'plant_name' => 'PLTP Lahendong',
            'capacity_mw' => 120.0,
        ],
        'wkp-muara-laboh' => [
            'image_url' => '/images/pltp/pltp-muara-laboh.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi Muara Laboh Tahap 1 (85 MW)',
            'source' => 'Ditjen EBTKE Kementerian ESDM',
            'location' => 'Solok Selatan, Sumatera Barat',
            'plant_name' => 'PLTP Muara Laboh Unit 1',
            'capacity_mw' => 85.0,
        ],
        'pltp-muara-laboh' => [
            'image_url' => '/images/pltp/pltp-muara-laboh.jpg',
            'caption' => 'PLTP Muara Laboh Unit 1 (85 MW) Solok Selatan',
            'source' => 'Ditjen EBTKE Kementerian ESDM',
            'location' => 'Solok Selatan, Sumatera Barat',
            'plant_name' => 'PLTP Muara Laboh Unit 1',
            'capacity_mw' => 85.0,
        ],
        'wkp-sorik-marapi' => [
            'image_url' => '/images/pltp/pltp-sorik-marapi.jpg',
            'caption' => 'Fasilitas Pembangkit Panas Bumi Sorik Marapi 140 MW',
            'source' => 'Ditjen EBTKE Kementerian ESDM & SMGP',
            'location' => 'Mandailing Natal, Sumatera Utara',
            'plant_name' => 'PLTP Sorik Marapi',
            'capacity_mw' => 140.0,
        ],
        'pltp-sorik-marapi' => [
            'image_url' => '/images/pltp/pltp-sorik-marapi.jpg',
            'caption' => 'Instalasi PLTP Sorik Marapi Modular Flash-Binary 140 MW',
            'source' => 'Ditjen EBTKE Kementerian ESDM & SMGP',
            'location' => 'Mandailing Natal, Sumatera Utara',
            'plant_name' => 'PLTP Sorik Marapi',
            'capacity_mw' => 140.0,
        ],
        'wkp-lumut-balai' => [
            'image_url' => '/images/pltp/pltp-lumut-balai.jpg',
            'caption' => 'Unit Pembangkit Panas Bumi Lumut Balai 55 MW',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Muara Enim, Sumatera Selatan',
            'plant_name' => 'PLTP Lumut Balai',
            'capacity_mw' => 55.0,
        ],
        'pltp-lumut-balai' => [
            'image_url' => '/images/pltp/pltp-lumut-balai.jpg',
            'caption' => 'PLTP Lumut Balai Unit 1 (55 MW) Sumatera Selatan',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Muara Enim, Sumatera Selatan',
            'plant_name' => 'PLTP Lumut Balai',
            'capacity_mw' => 55.0,
        ],
        'wkp-karaha-bodas' => [
            'image_url' => '/images/pltp/pltp-karaha.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi Karaha Unit 1 (30 MW)',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tasikmalaya, Jawa Barat',
            'plant_name' => 'PLTP Karaha',
            'capacity_mw' => 30.0,
        ],
        'pltp-karaha' => [
            'image_url' => '/images/pltp/pltp-karaha.jpg',
            'caption' => 'PLTP Karaha Unit 1 (30 MW) Pembangkit Uap Kering',
            'source' => 'PT Pertamina Geothermal Energy Tbk (PGE)',
            'location' => 'Tasikmalaya, Jawa Barat',
            'plant_name' => 'PLTP Karaha',
            'capacity_mw' => 30.0,
        ],
        'wkp-ulumbu' => [
            'image_url' => '/images/pltp/pltp-ulumbu.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi NTT (Ulumbu & Sokoria)',
            'source' => 'PLN IP & Selisik (CC BY-SA 4.0)',
            'location' => 'Kabupaten Manggarai & Ende, Flores, NTT',
            'plant_name' => 'PLTP Ulumbu',
            'capacity_mw' => 10.0,
        ],
        'pltp-ulumbu' => [
            'image_url' => '/images/pltp/pltp-ulumbu.jpg',
            'caption' => 'Fasilitas Pembangkit Panas Bumi Kepulauan NTT (10 MW)',
            'source' => 'PLN IP & Selisik (CC BY-SA 4.0)',
            'location' => 'Manggarai, Flores, NTT',
            'plant_name' => 'PLTP Ulumbu',
            'capacity_mw' => 10.0,
        ],
    ];

    /**
     * Get verified media details by WKP or Power Plant slug.
     */
    public static function getMediaForSlug(?string $slug): ?array
    {
        if (! $slug) {
            return null;
        }

        return static::$mediaMap[$slug] ?? null;
    }

    /**
     * Get all verified media.
     */
    public static function getAll(): array
    {
        return static::$mediaMap;
    }
}

