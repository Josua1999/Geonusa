<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import type { Wkp } from '@/Types'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  stats: {
    total_wkp: number
    operational_wkp: number
    total_power_plants: number
    total_installed_mw: number
    total_publications: number
    total_datasets: number
  }
  featuredWkps: Wkp[]
  latestNews?: any[]
  academyModules?: any[]
  expeditions?: any[]
}>()

const homeMapContainer = ref<HTMLDivElement | null>(null)
let homeMap: maplibregl.Map | null = null
let homeResizeObserver: ResizeObserver | null = null

onMounted(async () => {
  await nextTick()
  if (!homeMapContainer.value) return

  const style = {
    version: 8,
    sources: {
      'base-tiles': {
        type: 'raster',
        tiles: [
          'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
        ],
        tileSize: 256,
        attribution: '&copy; Esri, HERE, Garmin, &copy; OpenStreetMap contributors',
      },
    },
    layers: [
      {
        id: 'base-tiles-layer',
        type: 'raster',
        source: 'base-tiles',
        minzoom: 0,
        maxzoom: 18,
      },
    ],
  }

  homeMap = new maplibregl.Map({
    container: homeMapContainer.value,
    style: style as any,
    center: [118.0, -2.5],
    zoom: 4.8,
    minZoom: 4.6,
    maxZoom: 14,
    maxBounds: [
      [94.0, -11.5], // Barat Daya: Sabang / Rote Ndao
      [141.5, 6.0],  // Timur Laut: Miangas / Merauke
    ],
    scrollZoom: false, // Prevent page scroll interception until interaction
  })

  homeMap.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

  homeResizeObserver = new ResizeObserver(() => homeMap?.resize())
  homeResizeObserver.observe(homeMapContainer.value)

  homeMap.on('load', () => {
    homeMap?.resize()

    // 0a. Foreign Countries Mask (Hides all non-Indonesian territory so only Indonesia is visible)
    if (!homeMap!.getSource('foreign-mask')) {
      homeMap!.addSource('foreign-mask', {
        type: 'geojson',
        data: '/data/foreign-countries-mask.geojson',
      })
    }

    if (!homeMap!.getLayer('foreign-mask-fill')) {
      homeMap!.addLayer({
        id: 'foreign-mask-fill',
        type: 'fill',
        source: 'foreign-mask',
        paint: {
          'fill-color': '#e4e9e5',
          'fill-opacity': 1.0,
        },
      })
    }

    // 0b. Official Sovereignty Border of the Republic of Indonesia
    if (!homeMap!.getSource('indonesia-border')) {
      homeMap!.addSource('indonesia-border', {
        type: 'geojson',
        data: '/data/indonesia-border.geojson',
      })
    }

    if (!homeMap!.getLayer('indonesia-border-line')) {
      homeMap!.addLayer({
        id: 'indonesia-border-line',
        type: 'line',
        source: 'indonesia-border',
        paint: {
          'line-color': '#004D31',
          'line-width': 1.6,
          'line-opacity': 0.85,
        },
      })
    }

    // 1. Live Geothermal WKP & Geological Features Source
    if (!homeMap!.getSource('wkp-data')) {
      homeMap!.addSource('wkp-data', {
        type: 'geojson',
        data: '/api/v1/atlas/wkp',
      })
    }

    // Layer 7: Geological Volcanic Arcs & Fault Lines
    if (!homeMap!.getLayer('geological-structures-line')) {
      homeMap!.addLayer({
        id: 'geological-structures-line',
        type: 'line',
        source: 'wkp-data',
        filter: ['==', ['get', 'feature_type'], 'geological_structure'],
        paint: {
          'line-color': '#ef4444',
          'line-width': 2.0,
          'line-dasharray': [3, 2],
          'line-opacity': 0.8,
        },
      })
    }

    // Layer 1: WKP Concession Boundary Polygons Fill
    if (!homeMap!.getLayer('wkp-polygons-fill')) {
      homeMap!.addLayer({
        id: 'wkp-polygons-fill',
        type: 'fill',
        source: 'wkp-data',
        filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
        paint: {
          'fill-color': ['coalesce', ['get', 'color'], '#004D31'],
          'fill-opacity': 0.45,
        },
      })
    }

    // Layer 1: WKP Concession Boundary Polygons Outline
    if (!homeMap!.getLayer('wkp-polygons-line')) {
      homeMap!.addLayer({
        id: 'wkp-polygons-line',
        type: 'line',
        source: 'wkp-data',
        filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
        paint: {
          'line-color': ['coalesce', ['get', 'color'], '#004D31'],
          'line-width': 2.0,
        },
      })
    }

    // Layer 1: WKP Centroid Status Point Pins
    if (!homeMap!.getLayer('wkp-points-circle')) {
      homeMap!.addLayer({
        id: 'wkp-points-circle',
        type: 'circle',
        source: 'wkp-data',
        filter: ['==', ['get', 'feature_type'], 'wkp_point'],
        paint: {
          'circle-color': ['coalesce', ['get', 'color'], '#004D31'],
          'circle-radius': 6.0,
          'circle-stroke-width': 2.0,
          'circle-stroke-color': '#ffffff',
        },
      })
    }

    // Interactive Hover & Click Popups
    homeMap!.on('click', (e) => {
      const features = homeMap!.queryRenderedFeatures(e.point, {
        layers: ['wkp-polygons-fill', 'wkp-points-circle'],
      })
      if (!features || features.length === 0) return
      const p = features[0].properties
      if (p) {
        new maplibregl.Popup({ offset: 12 })
          .setLngLat(e.lngLat)
          .setHTML(`
            <div class="p-2 text-xs space-y-1">
              <p class="font-bold text-gn-text">${p.name}</p>
              <p class="text-2xs text-gn-text-secondary">${p.province || ''} &middot; ${p.code || ''}</p>
              ${p.proven_potential_mwe ? `<p class="text-2xs font-bold text-gn-deep-forest mt-1">Potensi: ${p.proven_potential_mwe} MWe</p>` : ''}
              <a href="/wkp/${p.slug}" class="mt-2 block text-2xs font-bold text-gn-emerald hover:underline">Buka Profil WKP &rarr;</a>
            </div>
          `)
          .addTo(homeMap!)
      }
    })

    homeMap!.on('mousemove', (e) => {
      const features = homeMap!.queryRenderedFeatures(e.point, {
        layers: ['wkp-polygons-fill', 'wkp-points-circle'],
      })
      homeMap!.getCanvas().style.cursor = (features && features.length > 0) ? 'pointer' : ''
    })
  })
})

onUnmounted(() => {
  if (homeResizeObserver && homeMapContainer.value) {
    homeResizeObserver.disconnect()
  }
  homeMap?.remove()
})

const intelligenceCategories = [
  {
    title: 'Geological Intelligence',
    desc: 'Struktur tektonik, volkanostratigrafi, manifestasi permukaan, dan estimasi temperatur bawah permukaan.',
    icon: 'mountain',
    count: 'Layer Tersedia',
  },
  {
    title: 'Exploration & Drilling',
    desc: 'Data trajectory sumur, temperatur reservoir, log geofisika, dan riwayat pemboran eksplorasi.',
    icon: 'disc',
    count: 'Database Sumur',
  },
  {
    title: 'Power Generation',
    desc: 'Spesifikasi unit PLTP terpasang, kapasitas teruji, teknologi turbin, dan histori operasional.',
    icon: 'zap',
    count: 'Fasilitas PLTP',
  },
  {
    title: 'Reservoir & Production',
    desc: 'Entalpi fluida, fraksi uap, tekanan reservoir, serta monitoring produksi sumur eksploitasi.',
    icon: 'activity',
    count: 'Monitoring',
  },
  {
    title: 'Geospatial Atlas',
    desc: 'Polygon batas konsesi WKP terverifikasi, zonasi risiko lingkungan, dan layer geofisika spasial.',
    icon: 'map',
    count: 'Peta Interaktif',
  },
  {
    title: 'Scientific Research',
    desc: 'Repositori publikasi ilmiah, prosiding geothermal, tesis, dan laporan teknis institusi.',
    icon: 'book',
    count: 'Koleksi Dokumen',
  },
]
</script>

<template>
  <Head title="Geothermal Intelligence Platform Indonesia" />

  <PublicLayout>
    <!-- Section 2: Hero -->
    <section class="relative overflow-hidden pt-12 pb-20 border-b border-gn-border bg-radial from-white via-gn-bg to-gn-bg">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gn-soft border border-gn-emerald/30 text-gn-deep-forest text-xs font-semibold mb-6">
            <span class="w-2 h-2 rounded-full bg-gn-emerald animate-pulse"></span>
            GEONUSA GEOTHERMAL INTELLIGENCE PLATFORM
          </div>

          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-gn-text leading-[1.1] mb-6">
            Explore Indonesia’s <span class="text-gn-deep-forest underline decoration-gn-emerald decoration-4 underline-offset-8">Geothermal</span> Landscape.
          </h1>

          <p class="text-lg sm:text-xl text-gn-text-secondary leading-relaxed mb-8 max-w-2xl">
            Discover geothermal regions, projects, scientific data, and development insights across Indonesia. Dibangun di atas data geospasial terverifikasi dan tata kelola provenance ilmiah.
          </p>

          <div class="flex flex-wrap items-center gap-4">
            <Link href="/atlas">
              <GNButton size="lg" variant="primary" class="gap-2 font-semibold">
                <svg class="w-5 h-5 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                Explore Geothermal Atlas
              </GNButton>
            </Link>

            <Link href="/wkp">
              <GNButton size="lg" variant="outline" class="font-medium">
                Browse WKP Directory
              </GNButton>
            </Link>
          </div>
        </div>

        <!-- Verified Metrics Bar (Only Real Database Stats) -->
        <div class="mt-16 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 p-6 bg-white/80 backdrop-blur-md border border-gn-border rounded-2xl shadow-xs">
          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">WKP Tercatat</span>
            <span class="text-2xl font-bold text-gn-text">{{ stats.total_wkp }}</span>
            <span class="text-2xs text-gn-text-secondary block">Wilayah Kerja</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Status Operasi</span>
            <span class="text-2xl font-bold text-gn-deep-forest">{{ stats.operational_wkp }}</span>
            <span class="text-2xs text-gn-text-secondary block">WKP Tahap Produksi</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">PLTP Terdata</span>
            <span class="text-2xl font-bold text-gn-text">{{ stats.total_power_plants }}</span>
            <span class="text-2xs text-gn-text-secondary block">Pembangkit Listrik</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Kapasitas Teruji</span>
            <span class="text-2xl font-bold text-gn-text">{{ stats.total_installed_mw }}</span>
            <span class="text-2xs text-gn-text-secondary block">MW Terverifikasi</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Dataset Ilmiah</span>
            <span class="text-2xl font-bold text-gn-text">{{ stats.total_datasets }}</span>
            <span class="text-2xs text-gn-text-secondary block">Geospatial & Teknis</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Publikasi Riset</span>
            <span class="text-2xl font-bold text-gn-text">{{ stats.total_publications }}</span>
            <span class="text-2xs text-gn-text-secondary block">Paper & Laporan</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 3: Geothermal Atlas Preview -->
    <section class="py-16 bg-white border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
          <div>
            <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-2">Modul Inti Geospasial</div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Geothermal Atlas Indonesia</h2>
            <p class="text-sm text-gn-text-secondary mt-1 max-w-xl">
              Eksplorasi spasial interaktif multi-skala dari kepulauan Nusantara, provinsi, klaster vulkanik, hingga batas polygon resmi WKP dan fasilitas lapangan.
            </p>
          </div>
          <Link href="/atlas">
            <GNButton variant="secondary" size="md" class="gap-1.5 shrink-0">
              Buka Layar Peta Penuh
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
              </svg>
            </GNButton>
          </Link>
        </div>

        <!-- Interactive Map Visual Container -->
        <div class="relative w-full h-96 sm:h-[500px] rounded-2xl overflow-hidden border border-gn-border shadow-gn bg-[#0a1410]">
          <!-- Real MapLibre Canvas Container -->
          <div ref="homeMapContainer" class="absolute inset-0 w-full h-full"></div>

          <!-- Top Overlay Indicators -->
          <div class="absolute top-4 left-4 z-10 flex items-center gap-2 pointer-events-none">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-black/75 backdrop-blur-md text-white text-xs border border-white/10 font-mono pointer-events-auto">
              <span class="w-2 h-2 rounded-full bg-gn-emerald animate-pulse"></span>
              SRS: EPSG:4326 (WGS 84) · Indonesia Archipelago
            </div>
            <span class="hidden sm:inline-flex px-2.5 py-1 text-2xs font-mono text-emerald-300 bg-emerald-950/80 rounded border border-emerald-800 pointer-events-auto">
              PostGIS Spatial Engine
            </span>
          </div>

          <div class="absolute top-4 right-14 z-10 hidden sm:flex items-center gap-2">
            <Link href="/atlas">
              <GNButton variant="primary" size="sm" class="bg-gn-emerald text-gn-forest hover:bg-emerald-300 font-bold shadow-md flex items-center gap-1.5 text-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                Buka Geothermal Atlas Lengkap &rarr;
              </GNButton>
            </Link>
          </div>

          <!-- Bottom Overlay Legend / Status -->
          <div class="absolute bottom-4 left-4 z-10 flex items-center gap-3 px-3 py-1.5 rounded-lg bg-black/75 backdrop-blur-md text-white text-2xs border border-white/10 font-mono">
            <span class="flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-gn-emerald"></span>
              {{ featuredWkps.length }} WKP Unggulan Terpetakan
            </span>
            <span class="text-zinc-500">|</span>
            <span class="text-zinc-300">Klik pin WKP untuk informasi potensi</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 4: WKP Explorer -->
    <section class="py-16 border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-8">
          <div>
            <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-1">Database Wilayah Kerja</div>
            <h2 class="text-2xl font-bold text-gn-text">Wilayah Kerja Panas Bumi (WKP)</h2>
          </div>
          <Link href="/wkp" class="text-xs font-semibold text-gn-deep-forest hover:underline">
            Lihat Semua Direktori →
          </Link>
        </div>

        <!-- Featured WKP Cards or Empty State -->
        <div v-if="featuredWkps.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <GNCard
            v-for="wkp in featuredWkps"
            :key="wkp.id"
            hoverable
            class="flex flex-col justify-between"
          >
            <div>
              <div class="flex items-center justify-between mb-3">
                <GNBadge :status="wkp.development_status" />
                <span class="text-2xs font-mono text-gn-text-secondary">{{ wkp.code || 'WKP-' + wkp.id }}</span>
              </div>

              <h3 class="text-lg font-bold text-gn-text mb-1">{{ wkp.name }}</h3>
              <p class="text-xs text-gn-text-secondary mb-4 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                </svg>
                {{ wkp.province }} {{ wkp.regency ? '· ' + wkp.regency : '' }}
              </p>

              <div class="grid grid-cols-2 gap-3 py-3 border-y border-gn-border text-xs mb-4">
                <div>
                  <span class="text-2xs text-gn-text-secondary block">Estimasi Potensi</span>
                  <span class="font-semibold text-gn-text">{{ wkp.estimated_potential_mwe ? wkp.estimated_potential_mwe + ' MWe' : '—' }}</span>
                </div>
                <div>
                  <span class="text-2xs text-gn-text-secondary block">Luas Wilayah</span>
                  <span class="font-semibold text-gn-text">{{ wkp.area_km2 ? wkp.area_km2 + ' km²' : '—' }}</span>
                </div>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2">
              <span class="text-2xs text-gn-text-secondary truncate max-w-[150px]">
                {{ wkp.developer?.name || 'Developer Belum Tercatat' }}
              </span>
              <Link :href="'/wkp/' + wkp.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                Buka Profil →
              </Link>
            </div>
          </GNCard>
        </div>

        <GNEmptyState
          v-else
          title="Data Wilayah Kerja Panas Bumi Sedang Diverifikasi"
          description="Saat ini belum ada data WKP yang berstatus dipublikasikan dalam repositori terbuka. Data resmi dari Kementerian ESDM & EBTKE sedang dalam proses verifikasi spasial."
          actionText="Buka Admin Control Center"
          actionHref="/admin/wkp"
        />
      </div>
    </section>

    <!-- Section 5: Data Intelligence -->
    <section class="py-16 bg-white border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-12">
          <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-1">Arsitektur Modular</div>
          <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Data Intelligence Categories</h2>
          <p class="text-sm text-gn-text-secondary mt-1">
            Ekosistem data GEONUSA mengelompokkan variabel teknis, spasial, dan manajerial ke dalam 6 domain intelijen yang saling terhubung.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="cat in intelligenceCategories"
            :key="cat.title"
            class="p-6 rounded-xl border border-gn-border bg-gn-bg/40 hover:bg-white hover:border-gn-deep-forest/40 transition-all shadow-2xs"
          >
            <div class="w-10 h-10 rounded-lg bg-gn-soft text-gn-deep-forest flex items-center justify-center mb-4">
              <svg class="w-5 h-5 text-gn-deep-forest" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
              </svg>
            </div>

            <div class="flex items-center justify-between mb-2">
              <h3 class="text-base font-bold text-gn-text">{{ cat.title }}</h3>
              <span class="text-2xs font-mono text-gn-deep-forest bg-gn-soft px-2 py-0.5 rounded">{{ cat.count }}</span>
            </div>

            <p class="text-xs text-gn-text-secondary leading-relaxed mb-4">
              {{ cat.desc }}
            </p>

            <Link href="/data" class="text-xs font-semibold text-gn-deep-forest hover:underline">
              Jelajahi Metadata →
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 6: Geothermal Academy & Education -->
    <section v-if="academyModules && academyModules.length > 0" class="py-16 bg-gn-bg border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10">
          <div>
            <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-1">Pusat Pembelajaran</div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Geothermal Academy</h2>
            <p class="text-sm text-gn-text-secondary mt-1 max-w-xl">
              Kurikulum terstruktur sistem panas bumi nusantara dengan studi kasus WKP dan publikasi riset terindeks.
            </p>
          </div>
          <Link href="/academy" class="text-xs font-semibold text-gn-deep-forest hover:underline mt-4 sm:mt-0">
            Lihat Semua Modul →
          </Link>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <GNCard v-for="mod in academyModules" :key="mod.id" hoverable>
            <div class="flex flex-col h-full justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-2">
                  <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold">
                    {{ mod.category }}
                  </span>
                  <span class="text-2xs text-gn-text-secondary">{{ mod.estimated_minutes }} mnt</span>
                </div>
                <h3 class="text-sm font-bold text-gn-text leading-snug">
                  <Link :href="'/academy/' + mod.slug" class="hover:text-gn-deep-forest">
                    {{ mod.title }}
                  </Link>
                </h3>
                <p class="text-xs text-gn-text-secondary mt-2 line-clamp-3 leading-relaxed">
                  {{ mod.summary }}
                </p>
              </div>

              <div class="pt-3 border-t border-gn-border flex items-center justify-between">
                <span class="text-2xs text-gn-text-secondary">Modul #{{ mod.order_num }}</span>
                <Link :href="'/academy/' + mod.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                  Pelajari →
                </Link>
              </div>
            </div>
          </GNCard>
        </div>
      </div>
    </section>

    <!-- Section: News & Regulatory Updates -->
    <section v-if="latestNews && latestNews.length > 0" class="py-16 bg-white border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10">
          <div>
            <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-1">Informasi Terkini</div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Berita & Regulasi Panas Bumi</h2>
            <p class="text-sm text-gn-text-secondary mt-1 max-w-xl">
              Perkembangan kebijakan, lelang WKP, inovasi teknologi, dan wawasan industri geothermal nasional.
            </p>
          </div>
          <Link href="/news" class="text-xs font-semibold text-gn-deep-forest hover:underline mt-4 sm:mt-0">
            Arsip Berita →
          </Link>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <GNCard v-for="news in latestNews" :key="news.id" hoverable>
            <div class="flex flex-col h-full justify-between space-y-3">
              <div>
                <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border">
                  {{ news.category }}
                </span>
                <h3 class="text-sm font-bold text-gn-text mt-2 leading-snug">
                  <Link :href="'/news/' + news.slug" class="hover:text-gn-deep-forest">
                    {{ news.title }}
                  </Link>
                </h3>
                <p class="text-xs text-gn-text-secondary mt-2 line-clamp-3 leading-relaxed">
                  {{ news.summary }}
                </p>
              </div>

              <div class="pt-3 border-t border-gn-border">
                <Link :href="'/news/' + news.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                  Baca Berita →
                </Link>
              </div>
            </div>
          </GNCard>
        </div>
      </div>
    </section>

    <!-- Section 7: GEONUSA Expedition -->
    <section class="py-16 bg-gn-forest text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
          <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-gn-emerald text-xs font-semibold mb-4 border border-white/10 font-mono">
              PROGRAM RESMI GEONUSA
            </div>

            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4">
              Ekspedisi Panas Bumi Nusantara
            </h2>

            <p class="text-base text-zinc-300 italic mb-6">
              “Mendekatkan Potensi Panas Bumi pada Pemiliknya.”
            </p>

            <p class="text-sm text-zinc-400 leading-relaxed mb-8">
              Program eksplorasi lapangan langsung oleh GEONUSA Institute untuk mendokumentasikan manifestasi panas bumi, kondisi sosiologis masyarakat sekitar wilayah kerja, dan dampak riil transisi energi bersih di tanah air.
            </p>

            <div class="flex items-center gap-4">
              <Link href="/expedition">
                <GNButton variant="primary" size="md" class="bg-gn-emerald text-gn-forest hover:bg-emerald-300 font-semibold">
                  Dokumentasi Ekspedisi
                </GNButton>
              </Link>
              <Link href="/about">
                <GNButton variant="outline" size="md" class="text-white border-zinc-700 hover:bg-white/10">
                  Tentang Institute
                </GNButton>
              </Link>
            </div>
          </div>

          <div class="p-8 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-md">
            <h4 class="text-sm font-bold text-white uppercase tracking-wider mb-4 border-b border-white/10 pb-3">
              Prinsip Integritas Dokumentasi
            </h4>
            <ul class="space-y-4 text-xs text-zinc-300">
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Verifikasi Lapangan:</strong> Setiap catatan ekspedisi disertai titik koordinat GPS riil dan validasi geologi langsung.</span>
              </li>
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Bebas Dari Konten AI Palsu:</strong> Semua visualisasi dan fotografi murni berasal dari observasi lapangan asli berlisensi.</span>
              </li>
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Terhubung Dengan Repositori:</strong> Laporan ekspedisi diarsipkan sebagai bagian dari data intelligence terbuka untuk peneliti.</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

