<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PodcastController extends Controller
{
    /**
     * Public Geothermal Podcast Hub Page.
     */
    public function index(Request $request): Response
    {
        $episodes = [
            [
                'id' => 1,
                'num' => '01',
                'topic' => 'Kedaulatan Energi & Baseload',
                'title' => 'Panas Bumi sebagai Tulang Punggung Energi Bersih Nasional',
                'guest' => 'Josua Sondakh & Erwin Damanik',
                'duration' => '24:18',
                'durationSeconds' => 1458,
                'coverImage' => '/images/pltp/pltp-kamojang.jpg',
                'summary' => 'Mengulas peran strategis PLTP berfaktor kapasitas di atas 90% dalam menjaga keandalan jaringan kelistrikan, mendukung green data center, dan mempercepat target dekarbonisasi.',
            ],
            [
                'id' => 2,
                'num' => '02',
                'topic' => 'Geosains & Eksplorasi Kaldera',
                'title' => 'Membaca Reservoir Vulkanik di Balik Uap Bumi Nusantara',
                'guest' => 'Tim Eksplorasi Geosains GEONUSA',
                'duration' => '28:45',
                'durationSeconds' => 1725,
                'coverImage' => '/images/pltp/pltp-dieng.jpg',
                'summary' => 'Bagaimana survei geologi, geofisika, dan geokimia memetakan zona permeabilitas reservoir hidrotermal sebelum pemboran sumur eksplorasi dimulai.',
            ],
            [
                'id' => 3,
                'num' => '03',
                'topic' => 'Regulasi & Transparansi Data',
                'title' => 'Komunikasi Sains dan Partisipasi Publik pada Wilayah Kerja',
                'guest' => 'Dede Indraswara & Daffa Indraprawira',
                'duration' => '21:10',
                'durationSeconds' => 1270,
                'coverImage' => '/images/pltp/pltp-wayang-windu.jpg',
                'summary' => 'Pentingnya keterbukaan data spasial WKP serta dialog kolaboratif bersama masyarakat setempat dan akademisi agar pengembangan energi panas bumi berlangsung inklusif.',
            ],
            [
                'id' => 4,
                'num' => '04',
                'topic' => 'Ekologi & Kemitraan Tapak',
                'title' => 'Menjaga Harmoni Hutan Lindung dan Masyarakat di Sekitar PLTP',
                'guest' => 'Tubagus Rafli & Mitra Daerah',
                'duration' => '19:34',
                'durationSeconds' => 1174,
                'coverImage' => '/images/pltp/pltp-ulubelu.jpg',
                'summary' => 'Praktik baik tata kelola reinjeksi brine sistem tertutup serta pemberdayaan ekonomi lokal di kawasan pengusahaan energi panas bumi Indonesia.',
            ],
        ];

        $reels = [
            [
                'id' => 1,
                'title' => '40% Cadangan Panas Bumi',
                'durationSeconds' => 88,
                'coverImage' => '/images/podcast-host-spotlight.jpg',
            ],
            [
                'id' => 2,
                'title' => 'Membaca Jejak Fumarol',
                'durationSeconds' => 125,
                'coverImage' => '/images/tentang/pilar-eksplorasi-portrait.jpg',
            ],
            [
                'id' => 3,
                'title' => 'Listrik Bersih 24 Jam',
                'durationSeconds' => 102,
                'coverImage' => '/images/tentang/pilar-kolaborasi-portrait.jpg',
            ],
            [
                'id' => 4,
                'title' => 'Peta WKP Nusantara',
                'durationSeconds' => 75,
                'coverImage' => '/images/tentang/geonusa-digital-portrait.jpg',
            ],
            [
                'id' => 5,
                'title' => 'Literasi Geosains Muda',
                'durationSeconds' => 96,
                'coverImage' => '/images/tentang/pilar-pendidikan-portrait.jpg',
            ],
            [
                'id' => 6,
                'title' => 'Harmoni Hutan & PLTP',
                'durationSeconds' => 114,
                'coverImage' => '/images/tentang/geonusa-masyarakat-portrait.jpg',
            ],
            [
                'id' => 7,
                'title' => 'Arsip Data Lapangan',
                'durationSeconds' => 79,
                'coverImage' => '/images/tentang/pilar-dokumentasi-portrait.jpg',
            ],
        ];

        return Inertia::render('Public/Podcast', [
            'episodes' => $episodes,
            'reels' => $reels,
            'heroImage' => '/images/geothermal-podcast-studio.jpg',
            'spotlightImage' => '/images/podcast-host-spotlight.jpg',
        ]);
    }
}
