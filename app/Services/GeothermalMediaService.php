<?php

namespace App\Services;

use App\Models\GeothermalMediaAsset;
use App\Models\PowerPlant;
use App\Models\Wkp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * GeothermalMediaService
 *
 * Provides verified authentic photographic documentation and provenance
 * metadata for Indonesian Geothermal Working Areas (WKP) and Power Plants (PLTP).
 * Strict adherence to GEONUSA guidelines: 100% genuine real-world photography only.
 * No synthetic, placeholder, or mismatched fallback photographs.
 */
class GeothermalMediaService
{
    /**
     * Verified authentic photography catalog for Indonesian Geothermal Areas.
     */
    protected static array $mediaMap = [
        // ─── 1. PLTP Komersial Operasional ─────────────────────────────────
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
            'source' => 'Sarulla Operations Ltd',
            'location' => 'Pahae Jae, Tapanuli Utara, Sumatera Utara',
            'plant_name' => 'PLTP Sarulla (SIL & NIL)',
            'capacity_mw' => 330.0,
        ],
        'pltp-sarulla' => [
            'image_url' => '/images/pltp/pltp-sarulla.jpg',
            'caption' => 'Fasilitas PLTP Sarulla 330 MW Berteknologi Combined Cycle',
            'source' => 'Sarulla Operations Ltd',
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
            'source' => 'PT Supreme Energy Muara Laboh',
            'location' => 'Solok Selatan, Sumatera Barat',
            'plant_name' => 'PLTP Muara Laboh Unit 1',
            'capacity_mw' => 85.0,
        ],
        'pltp-muara-laboh' => [
            'image_url' => '/images/pltp/pltp-muara-laboh.jpg',
            'caption' => 'PLTP Muara Laboh Unit 1 (85 MW) Solok Selatan',
            'source' => 'PT Supreme Energy Muara Laboh',
            'location' => 'Solok Selatan, Sumatera Barat',
            'plant_name' => 'PLTP Muara Laboh Unit 1',
            'capacity_mw' => 85.0,
        ],
        'wkp-sorik-marapi' => [
            'image_url' => '/images/pltp/pltp-sorik-marapi.jpg',
            'caption' => 'Fasilitas Pembangkit Panas Bumi Sorik Marapi 140 MW',
            'source' => 'PT Sorik Marapi Geothermal Power (SMGP)',
            'location' => 'Mandailing Natal, Sumatera Utara',
            'plant_name' => 'PLTP Sorik Marapi',
            'capacity_mw' => 140.0,
        ],
        'pltp-sorik-marapi' => [
            'image_url' => '/images/pltp/pltp-sorik-marapi.jpg',
            'caption' => 'Instalasi PLTP Sorik Marapi Modular Flash-Binary 140 MW',
            'source' => 'PT Sorik Marapi Geothermal Power (SMGP)',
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
        'wkp-rantau-dedap' => [
            'image_url' => '/images/pltp/pltp-rantau-dedap.jpg',
            'caption' => 'Fasilitas Pembangkit Listrik Tenaga Panas Bumi Rantau Dedap (91,2 MW)',
            'source' => 'PT Supreme Energy Rantau Dedap',
            'location' => 'Muara Enim & Lahat, Sumatera Selatan',
            'plant_name' => 'PLTP Rantau Dedap Phase 1',
            'capacity_mw' => 91.2,
        ],
        'pltp-rantau-dedap' => [
            'image_url' => '/images/pltp/pltp-rantau-dedap.jpg',
            'caption' => 'PLTP Rantau Dedap Phase 1 (91,2 MW) Pegunungan Bukit Barisan',
            'source' => 'PT Supreme Energy Rantau Dedap',
            'location' => 'Muara Enim & Lahat, Sumatera Selatan',
            'plant_name' => 'PLTP Rantau Dedap Phase 1',
            'capacity_mw' => 91.2,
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
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi Ulumbu (10 MW)',
            'source' => 'PT PLN Indonesia Power (CC BY-SA 4.0)',
            'location' => 'Kabupaten Manggarai, Pulau Flores, NTT',
            'plant_name' => 'PLTP Ulumbu',
            'capacity_mw' => 10.0,
        ],
        'pltp-ulumbu' => [
            'image_url' => '/images/pltp/pltp-ulumbu.jpg',
            'caption' => 'Fasilitas Pembangkit Panas Bumi Ulumbu (10 MW)',
            'source' => 'PT PLN Indonesia Power (CC BY-SA 4.0)',
            'location' => 'Manggarai, Flores, NTT',
            'plant_name' => 'PLTP Ulumbu',
            'capacity_mw' => 10.0,
        ],
        'wkp-mataloko' => [
            'image_url' => '/images/pltp/pltp-mataloko.jpg',
            'caption' => 'Pembangkit Listrik Tenaga Panas Bumi Mataloko di Dataran Tinggi Ngada',
            'source' => 'PT PLN (Persero) / Ditjen EBTKE',
            'location' => 'Kabupaten Ngada, Pulau Flores, NTT',
            'plant_name' => 'PLTP Mataloko',
            'capacity_mw' => 2.5,
        ],
        'pltp-mataloko' => [
            'image_url' => '/images/pltp/pltp-mataloko.jpg',
            'caption' => 'Fasilitas Pembangkit Panas Bumi Mataloko, Flores NTT',
            'source' => 'PT PLN (Persero) / Ditjen EBTKE',
            'location' => 'Kabupaten Ngada, Flores, NTT',
            'plant_name' => 'PLTP Mataloko',
            'capacity_mw' => 2.5,
        ],

        // ─── 2. Dokumentasi Otentik WKP & Area Panas Bumi Terverifikasi ───
        'wkp-patuha' => [
            'image_url' => '/images/pltp/pltp-patuha.jpg',
            'caption' => 'Fasilitas Pembangkit Listrik Tenaga Panas Bumi Patuha Unit 1 (55 MW)',
            'source' => 'PT Geo Dipa Energi (Persero)',
            'location' => 'Ciwidey, Kabupaten Bandung, Jawa Barat',
            'plant_name' => 'PLTP Patuha Unit 1',
            'capacity_mw' => 55.0,
        ],
        'pltp-patuha' => [
            'image_url' => '/images/pltp/pltp-patuha.jpg',
            'caption' => 'PLTP Patuha Unit 1 (55 MW) Pegunungan Ciwidey Jawa Barat',
            'source' => 'PT Geo Dipa Energi (Persero)',
            'location' => 'Bandung, Jawa Barat',
            'plant_name' => 'PLTP Patuha Unit 1',
            'capacity_mw' => 55.0,
        ],
        'wkp-blawan-ijen' => [
            'image_url' => '/images/pltp/pltp-blawan-ijen.jpg',
            'caption' => 'Kompleks Pembangkit Listrik Tenaga Panas Bumi (PLTP) Blawan Ijen (34,9 MW) di dataran tinggi Bondowoso',
            'source' => 'Dokumentasi Lapangan PLTP Blawan Ijen',
            'location' => 'Bondowoso & Banyuwangi, Jawa Timur',
            'plant_name' => 'PLTP Ijen',
            'capacity_mw' => 34.0,
        ],
        'pltp-blawan-ijen' => [
            'image_url' => '/images/pltp/pltp-blawan-ijen.jpg',
            'caption' => 'Kompleks Pembangkit Listrik Tenaga Panas Bumi (PLTP) Blawan Ijen (34,9 MW) di dataran tinggi Bondowoso',
            'source' => 'Dokumentasi Lapangan PLTP Blawan Ijen',
            'location' => 'Bondowoso & Banyuwangi, Jawa Timur',
            'plant_name' => 'PLTP Blawan Ijen',
            'capacity_mw' => 34.0,
        ],
        'pltp-ijen' => [
            'image_url' => '/images/pltp/pltp-blawan-ijen.jpg',
            'caption' => 'Kompleks Pembangkit Listrik Tenaga Panas Bumi (PLTP) Blawan Ijen (34,9 MW) di dataran tinggi Bondowoso',
            'source' => 'Dokumentasi Lapangan PLTP Blawan Ijen',
            'location' => 'Jawa Timur',
            'plant_name' => 'PLTP Ijen',
            'capacity_mw' => 34.0,
        ],
        'wkp-gunung-sibayak-gunung-sinabung' => [
            'image_url' => '/images/pltp/pltp-sibayak.jpg',
            'caption' => 'Fasilitas Pembangkit Listrik Tenaga Panas Bumi (PLTP) Sibayak (12 MW) di lereng Gunung Sibayak, Karo',
            'source' => 'Dokumentasi Lapangan PLTP Sibayak',
            'location' => 'Kabupaten Karo, Sumatera Utara',
            'plant_name' => 'PLTP Sibayak',
            'capacity_mw' => 13.3,
        ],
        'pltp-sibayak' => [
            'image_url' => '/images/pltp/pltp-sibayak.jpg',
            'caption' => 'Fasilitas Pembangkit Listrik Tenaga Panas Bumi (PLTP) Sibayak (12 MW) di lereng Gunung Sibayak, Karo',
            'source' => 'Dokumentasi Lapangan PLTP Sibayak',
            'location' => 'Kabupaten Karo, Sumatera Utara',
            'plant_name' => 'PLTP Sibayak',
            'capacity_mw' => 13.3,
        ],
        'wkp-gunung-galunggung' => [
            'image_url' => '/images/wkp/wkp-galunggung.jpg',
            'caption' => 'Kaldera Kawah Gunung Galunggung — Prospek Panas Bumi Jawa Barat',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Tasikmalaya, Jawa Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-ungaran' => [
            'image_url' => '/images/wkp/wkp-ungaran.jpg',
            'caption' => 'Manifestasi Fumarol Kompleks Gedong Songo, Gunung Ungaran',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Semarang & Kendal, Jawa Tengah',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-wilis' => [
            'image_url' => '/images/wkp/wkp-wilis.jpg',
            'caption' => 'Kawasan Pegunungan Vulkanik Gunung Wilis — Prospek Panas Bumi Jawa Timur',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Nganjuk, Kediri & Madiun, Jawa Timur',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-tabanan-bedugul' => [
            'image_url' => '/images/wkp/wkp-tabanan.jpg',
            'caption' => 'Kawasan Vulkanik Kaldera Bedugul — Danau Beratan Tabanan',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Tabanan & Buleleng, Bali',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-tabanan' => [
            'image_url' => '/images/wkp/wkp-tabanan.jpg',
            'caption' => 'Kawasan Vulkanik Kaldera Bedugul — Danau Beratan Tabanan',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Tabanan & Buleleng, Bali',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-tangkuban-perahu' => [
            'image_url' => '/images/wkp/wkp-tangkuban-perahu.jpg',
            'caption' => 'Kawah Ratu & Solfatara Gunung Tangkuban Parahu',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Bandung Barat & Subang, Jawa Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-ciremai' => [
            'image_url' => '/images/wkp/wkp-ciremai.jpg',
            'caption' => 'Panorama Kawasan Vulkanik Gunung Ciremai — Prospek Panas Bumi',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Kuningan & Majalengka, Jawa Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-rajabasa' => [
            'image_url' => '/images/wkp/wkp-rajabasa.jpg',
            'caption' => 'Kawasan Geotermal Gunung Rajabasa & Pesisir Kalianda',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Lampung Selatan, Lampung',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-baturaden' => [
            'image_url' => '/images/wkp/wkp-baturaden.jpg',
            'caption' => 'Pancuran Pitu & Manifestasi Panas Bumi Baturraden Gunung Slamet',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Banyumas & Brebes, Jawa Tengah',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-sokoria' => [
            'image_url' => '/images/pltp/pltp-sokoria.jpg',
            'caption' => 'Unit Pembangkit Panas Bumi Modular PLTP Sokoria di lembah vulkanik Kabupaten Ende, Flores',
            'source' => 'Dokumentasi Lapangan PLTP Sokoria',
            'location' => 'Kabupaten Ende, Pulau Flores, NTT',
            'plant_name' => 'PLTP Sokoria Unit 1 & 2',
            'capacity_mw' => 5.0,
        ],
        'pltp-sokoria' => [
            'image_url' => '/images/pltp/pltp-sokoria.jpg',
            'caption' => 'Unit Pembangkit Panas Bumi Modular PLTP Sokoria di lembah vulkanik Kabupaten Ende, Flores',
            'source' => 'Dokumentasi Lapangan PLTP Sokoria',
            'location' => 'Kabupaten Ende, Pulau Flores, NTT',
            'plant_name' => 'PLTP Sokoria Unit 1 & 2',
            'capacity_mw' => 5.0,
        ],
        'wkp-sembalun' => [
            'image_url' => '/images/wkp/wkp-sembalun.jpg',
            'caption' => 'Kaldera Sembalun Kompleks Gunung Rinjani — Prospek Panas Bumi NTB',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Lombok Timur, Nusa Tenggara Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-cisolok-cisukarame' => [
            'image_url' => '/images/wkp/wkp-cisolok.jpg',
            'caption' => 'Geyser Air Panas Alami Cisolok, Geopark Ciletuh-Palabuhanratu',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Sukabumi, Jawa Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-seulawah-agam' => [
            'image_url' => '/images/wkp/wkp-seulawah-agam.jpg',
            'caption' => 'Gunung Seulawah Agam — Potensi Panas Bumi Utama Provinsi Aceh',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Aceh Besar & Pidie, Aceh',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-telaga-ngebel' => [
            'image_url' => '/images/wkp/wkp-telaga-ngebel.jpg',
            'caption' => 'Danau Vulkanik Hidrotermal Telaga Ngebel di Lereng Wilis',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Ponorogo, Jawa Timur',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-arjuno-welirang' => [
            'image_url' => '/images/wkp/wkp-arjuno-welirang.jpg',
            'caption' => 'Lapangan Solfatara & Fumarol Aktif Gunung Welirang Arjuno',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Pasuruan, Malang & Mojokerto, Jawa Timur',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-talang-bukit-kili' => [
            'image_url' => '/images/wkp/wkp-talang.jpg',
            'caption' => 'Kawasan Panas Bumi Gunung Talang & Bukit Kili',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Solok, Sumatera Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-sungai-penuh' => [
            'image_url' => '/images/wkp/wkp-sungai-penuh.jpg',
            'caption' => 'Kawasan Geotermal Lembah Kerinci & Sungai Penuh',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kota Sungai Penuh & Kerinci, Jambi',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-gunung-tampomas' => [
            'image_url' => '/images/wkp/wkp-tampomas.jpg',
            'caption' => 'Gunung Tampomas & Manifestasi Mata Air Panas Conggeang',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'Kabupaten Sumedang, Jawa Barat',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
        'wkp-danau-ranau' => [
            'image_url' => '/images/wkp/wkp-danau-ranau.jpg',
            'caption' => 'Danau Ranau & Gunung Seminung — Prospek Panas Bumi Vulkanik-Tektonik',
            'source' => 'Wikimedia Commons (CC BY-SA 4.0)',
            'location' => 'OKU Selatan (Sumsel) & Lampung Barat (Lampung)',
            'plant_name' => null,
            'capacity_mw' => null,
        ],
    ];

    private const CACHE_KEY = 'geothermal_media_assets.by_slug.v1';

    /**
     * Per-request in-memory overrides cache so loops across 61 WKPs incur 0 extra queries.
     *
     * @var array<string, array<string, mixed>>|null
     */
    private static ?array $requestOverrides = null;

    /**
     * Flush both in-memory and application cache after any media mutation.
     */
    public static function flushCache(): void
    {
        static::$requestOverrides = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Load database media overrides keyed by slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getOverrides(): array
    {
        if (static::$requestOverrides !== null) {
            return static::$requestOverrides;
        }

        try {
            if (! Schema::hasTable('geothermal_media_assets')) {
                return static::$requestOverrides = [];
            }

            $rows = Cache::remember(self::CACHE_KEY, now()->addHours(12), function (): array {
                return GeothermalMediaAsset::query()
                    ->get()
                    ->keyBy('slug')
                    ->map(fn (GeothermalMediaAsset $asset): array => [
                        'id' => $asset->id,
                        'slug' => $asset->slug,
                        'entity_type' => $asset->entity_type,
                        'entity_id' => $asset->entity_id,
                        'image_url' => $asset->image_url,
                        'storage_path' => $asset->storage_path,
                        'caption' => $asset->caption,
                        'source' => $asset->source,
                        'plant_name' => $asset->plant_name,
                        'capacity_mw' => $asset->capacity_mw !== null ? (float) $asset->capacity_mw : null,
                        'updated_ts' => $asset->updated_at?->timestamp,
                    ])
                    ->all();
            });

            return static::$requestOverrides = is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return static::$requestOverrides = [];
        }
    }

    /**
     * Append a filemtime / updated_at cache-buster to local static or uploaded media URLs
     * so browsers immediately pick up refreshed hero photographs instead of stale cache.
     */
    private static function withVersionedUrl(array $item): array
    {
        $url = $item['image_url'] ?? null;
        $item['raw_image_url'] = $url;

        if (! is_string($url) || $url === '' || str_contains($url, '?')) {
            return $item;
        }

        if (str_starts_with($url, '/images/') || str_starts_with($url, '/storage/')) {
            $path = public_path(ltrim($url, '/'));
            if (is_file($path)) {
                $item['image_url'] = $url.'?v='.filemtime($path);
            } elseif (! empty($item['updated_ts'])) {
                $item['image_url'] = $url.'?v='.$item['updated_ts'];
            }
        } elseif (! empty($item['updated_ts'])) {
            $item['image_url'] = $url.'?v='.$item['updated_ts'];
        }

        return $item;
    }

    /**
     * Get centralized media details by WKP or Power Plant slug.
     * Priority: Database Dashboard Override -> Built-in Verified Catalog -> null.
     */
    public static function getMediaForSlug(?string $slug): ?array
    {
        if (! $slug) {
            return null;
        }

        $overrides = static::getOverrides();
        $default = static::$mediaMap[$slug] ?? null;

        if (isset($overrides[$slug])) {
            $ov = $overrides[$slug];
            $merged = [
                'id' => $ov['id'] ?? null,
                'image_url' => $ov['image_url'],
                'storage_path' => $ov['storage_path'] ?? null,
                'caption' => $ov['caption'] ?: ($default['caption'] ?? null),
                'source' => $ov['source'] ?: ($default['source'] ?? 'GEONUSA Media Hub'),
                'location' => $default['location'] ?? null,
                'plant_name' => $ov['plant_name'] ?: ($default['plant_name'] ?? null),
                'capacity_mw' => $ov['capacity_mw'] ?? ($default['capacity_mw'] ?? null),
                'updated_ts' => $ov['updated_ts'] ?? null,
                'is_custom' => true,
            ];

            return static::withVersionedUrl($merged);
        }

        if ($default !== null) {
            $default['is_custom'] = false;

            return static::withVersionedUrl($default);
        }

        return null;
    }

    /**
     * Resolve media centrally for a WKP model (checks WKP override -> linked PLTP override -> built-in default).
     */
    public static function resolveForWkp(Wkp $wkp): ?array
    {
        $direct = static::getMediaForSlug($wkp->slug);
        if ($direct !== null && ($direct['is_custom'] ?? false)) {
            return $direct;
        }

        $plants = $wkp->relationLoaded('powerPlants')
            ? $wkp->powerPlants
            : $wkp->powerPlants()->get(['id', 'wkp_id', 'slug', 'name', 'installed_capacity_mw']);

        foreach ($plants as $plant) {
            $plantMedia = static::getMediaForSlug($plant->slug);
            if ($plantMedia !== null && ($plantMedia['is_custom'] ?? false)) {
                return $plantMedia;
            }
        }

        if ($direct !== null) {
            return $direct;
        }

        foreach ($plants as $plant) {
            $plantMedia = static::getMediaForSlug($plant->slug);
            if ($plantMedia !== null) {
                return $plantMedia;
            }
        }

        return null;
    }

    /**
     * Resolve media centrally for a PowerPlant (PLTP) model
     * (checks PLTP override -> built-in PLTP default -> parent WKP override/default).
     */
    public static function resolveForPowerPlant(PowerPlant $plant): ?array
    {
        $direct = static::getMediaForSlug($plant->slug);
        if ($direct !== null && ($direct['is_custom'] ?? false)) {
            return $direct;
        }

        $wkp = $plant->relationLoaded('wkp')
            ? $plant->wkp
            : ($plant->wkp_id ? Wkp::select('id', 'slug', 'name')->find($plant->wkp_id) : null);

        if ($wkp) {
            $wkpMedia = static::getMediaForSlug($wkp->slug);
            if ($wkpMedia !== null && ($wkpMedia['is_custom'] ?? false)) {
                return $wkpMedia;
            }
        }

        if ($direct !== null) {
            return $direct;
        }

        return $wkp ? static::getMediaForSlug($wkp->slug) : null;
    }

    /**
     * Get built-in local preset images (PLTP & WKP) for quick picking inside Admin Media Hub.
     *
     * @return array<int, array<string, string>>
     */
    public static function getPresetLibrary(): array
    {
        $presets = [];
        $seen = [];

        foreach (static::$mediaMap as $slug => $item) {
            $url = $item['image_url'] ?? null;
            if (! $url || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $presets[] = [
                'slug' => $slug,
                'url' => static::withVersionedUrl($item)['image_url'],
                'raw_url' => $url,
                'label' => $item['plant_name'] ?: ucwords(str_replace(['wkp-', 'pltp-', '-'], ['', '', ' '], $slug)),
                'category' => str_contains($url, '/images/pltp/') ? 'PLTP' : 'WKP',
            ];
        }

        return $presets;
    }

    /**
     * Get all centralized media (built-in + DB overrides merged).
     */
    public static function getAll(): array
    {
        $all = [];
        $slugs = array_unique(array_merge(array_keys(static::$mediaMap), array_keys(static::getOverrides())));

        foreach ($slugs as $slug) {
            $resolved = static::getMediaForSlug($slug);
            if ($resolved !== null) {
                $all[$slug] = $resolved;
            }
        }

        return $all;
    }
}
