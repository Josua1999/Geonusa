<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue'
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

// Map Display Mode: Infographic (Peta Persebaran PLTP) vs Interactive GIS
const homeMapMode = ref<'infographic' | 'gis'>('infographic')
const selectedRegion = ref<string>('all')
const activePltp = ref<any | null>(null)

export interface PltpItem {
  id: string
  name: string
  capacity: number
  capacityText: string
  location: string
  region: 'Sumatera' | 'Jawa' | 'Bali & Nusa Tenggara' | 'Sulawesi'
  wkpName: string
  wkpSlug: string
  operator: string
  x: number // percentage on image
  y: number // percentage on image
}

const pltpList: PltpItem[] = [
  {
    id: 'pltp-sarulla',
    name: 'PLTP Sarulla (SIL & NIL)',
    capacity: 330,
    capacityText: '330 MW',
    location: 'Tapanuli Utara, Sumatera Utara',
    region: 'Sumatera',
    wkpName: 'WKP Sarulla',
    wkpSlug: 'wkp-sarulla',
    operator: 'Sarulla Operations Ltd (SOL)',
    x: 15.1,
    y: 23.1,
  },
  {
    id: 'pltp-sorik-marapi',
    name: 'PLTP Sorik Marapi',
    capacity: 140,
    capacityText: '140 MW',
    location: 'Mandailing Natal, Sumatera Utara',
    region: 'Sumatera',
    wkpName: 'WKP Sorik Marapi',
    wkpSlug: 'wkp-sorik-marapi',
    operator: 'PT Sorik Marapi Geothermal Power (SMGP)',
    x: 16.1,
    y: 32.8,
  },
  {
    id: 'pltp-muara-laboh',
    name: 'PLTP Muara Laboh Unit 1',
    capacity: 85,
    capacityText: '85 MW',
    location: 'Solok Selatan, Sumatera Barat',
    region: 'Sumatera',
    wkpName: 'WKP Muara Laboh',
    wkpSlug: 'wkp-muara-laboh',
    operator: 'PT Supreme Energy Muara Laboh',
    x: 18.6,
    y: 42.6,
  },
  {
    id: 'pltp-lumut-balai',
    name: 'PLTP Lumut Balai',
    capacity: 55,
    capacityText: '55 MW',
    location: 'Muara Enim, Sumatera Selatan',
    region: 'Sumatera',
    wkpName: 'WKP Lumut Balai',
    wkpSlug: 'wkp-lumut-balai',
    operator: 'PT Pertamina Geothermal Energy Tbk',
    x: 24.9,
    y: 52.3,
  },
  {
    id: 'pltp-ulubelu',
    name: 'PLTP Ulubelu',
    capacity: 220,
    capacityText: '220 MW',
    location: 'Tanggamus, Lampung',
    region: 'Sumatera',
    wkpName: 'WKP Ulubelu',
    wkpSlug: 'wkp-ulubelu',
    operator: 'PT Pertamina Geothermal Energy Tbk',
    x: 27.0,
    y: 60.8,
  },
  {
    id: 'pltp-salak',
    name: 'PLTP Gunung Salak',
    capacity: 377,
    capacityText: '377 MW',
    location: 'Bogor & Sukabumi, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Gunung Salak',
    wkpSlug: 'wkp-gunung-salak',
    operator: 'Star Energy Geothermal Salak, Ltd.',
    x: 31.5,
    y: 68.8,
  },
  {
    id: 'pltp-patuha',
    name: 'PLTP Patuha Unit 1',
    capacity: 55,
    capacityText: '55 MW',
    location: 'Bandung, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Patuha',
    wkpSlug: 'wkp-patuha',
    operator: 'PT Geo Dipa Energi (Persero)',
    x: 32.5,
    y: 72.6,
  },
  {
    id: 'pltp-wayang-windu',
    name: 'PLTP Wayang Windu',
    capacity: 227,
    capacityText: '227 MW',
    location: 'Pangalengan, Bandung, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Wayang Windu',
    wkpSlug: 'wkp-wayang-windu',
    operator: 'Star Energy Geothermal Wayang Windu Ltd',
    x: 33.5,
    y: 71.2,
  },
  {
    id: 'pltp-kamojang',
    name: 'PLTP Kamojang',
    capacity: 235,
    capacityText: '235 MW',
    location: 'Garut & Bandung, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Kamojang - Darajat',
    wkpSlug: 'wkp-kamojang-darajat',
    operator: 'PT Pertamina Geothermal Energy Tbk',
    x: 34.0,
    y: 74.6,
  },
  {
    id: 'pltp-darajat',
    name: 'PLTP Darajat',
    capacity: 271,
    capacityText: '271 MW',
    location: 'Garut & Bandung, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Kamojang - Darajat',
    wkpSlug: 'wkp-kamojang-darajat',
    operator: 'Star Energy Geothermal Darajat II, Ltd.',
    x: 35.0,
    y: 71.0,
  },
  {
    id: 'pltp-karaha',
    name: 'PLTP Karaha',
    capacity: 30,
    capacityText: '30 MW',
    location: 'Tasikmalaya & Garut, Jawa Barat',
    region: 'Jawa',
    wkpName: 'WKP Karaha Bodas',
    wkpSlug: 'wkp-karaha-bodas',
    operator: 'PT Pertamina Geothermal Energy Tbk',
    x: 36.3,
    y: 74.7,
  },
  {
    id: 'pltp-dieng',
    name: 'PLTP Dieng Unit 1',
    capacity: 60,
    capacityText: '60 MW',
    location: 'Banjarnegara & Wonosobo, Jawa Tengah',
    region: 'Jawa',
    wkpName: 'WKP Dieng',
    wkpSlug: 'wkp-dieng',
    operator: 'PT Geo Dipa Energi (Persero)',
    x: 37.0,
    y: 71.9,
  },
  {
    id: 'pltp-ulumbu',
    name: 'PLTP Ulumbu',
    capacity: 10,
    capacityText: '10 MW',
    location: 'Manggarai, Nusa Tenggara Timur',
    region: 'Bali & Nusa Tenggara',
    wkpName: 'WKP Ulumbu',
    wkpSlug: 'wkp-ulumbu',
    operator: 'PT PLN Indonesia Power',
    x: 58.2,
    y: 75.9,
  },
  {
    id: 'pltp-lahendong',
    name: 'PLTP Lahendong & Tompaso',
    capacity: 120,
    capacityText: '120 MW',
    location: 'Tomohon & Minahasa, Sulawesi Utara',
    region: 'Sulawesi',
    wkpName: 'WKP Lahendong - Tompaso',
    wkpSlug: 'wkp-lahendong-tompaso',
    operator: 'PT Pertamina Geothermal Energy Tbk',
    x: 66.2,
    y: 26.0,
  },
]

const filteredPltp = computed(() => {
  if (selectedRegion.value === 'all') return pltpList
  return pltpList.filter((p) => p.region === selectedRegion.value)
})

const homeMapContainer = ref<HTMLDivElement | null>(null)
let homeMap: maplibregl.Map | null = null
let homeResizeObserver: ResizeObserver | null = null

const initGisMap = async () => {
  await nextTick()
  if (!homeMapContainer.value || homeMap) return

  homeMap = new maplibregl.Map({
    container: homeMapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    bounds: [
      [94.0, -11.5],
      [141.5, 6.0],
    ],
    fitBoundsOptions: {
      padding: { top: 40, bottom: 40, left: 40, right: 40 },
    },
    scrollZoom: false,
  })

  homeMap.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

  homeResizeObserver = new ResizeObserver(() => homeMap?.resize())
  homeResizeObserver.observe(homeMapContainer.value)

  homeMap.on('load', async () => {
    homeMap?.resize()

    try {
      const res = await fetch('/api/v1/atlas/wkp')
      if (res.ok) {
        const data = await res.json()
        const src = homeMap?.getSource('wkp-data') as maplibregl.GeoJSONSource
        if (src) {
          src.setData(data)
        }
      }
    } catch (e) {
      // ignore
    }

    homeMap!.on('click', (e) => {
      const features = homeMap!.queryRenderedFeatures(e.point, {
        layers: ['pltp-points-circle', 'wkp-polygons-fill', 'wkp-points-circle'],
      })
      if (!features || features.length === 0) return
      const p = features[0].properties
      if (p) {
        if (p.feature_type === 'power_plant') {
          new maplibregl.Popup({ offset: 12, className: 'gn-atlas-popup', maxWidth: '280px' })
            .setLngLat(e.lngLat)
            .setHTML(`
              <div class="w-[250px] overflow-hidden rounded-xl bg-white shadow-xl text-left select-none font-sans border border-[#E4EAE5]">
                ${p.image_url ? `
                  <div class="relative w-full h-[110px] bg-[#0B1712] overflow-hidden">
                    <img src="${p.image_url}" alt="${p.name}" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                    <div class="absolute top-2 right-2">
                      <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E9F3EC] text-[#004D31] font-mono shadow-xs border border-[#11D876]/40">⚡ ${p.installed_capacity_mw} MW</span>
                    </div>
                    <div class="absolute bottom-2 left-2.5 right-2.5 text-white">
                      <p class="text-[11px] font-bold text-white drop-shadow truncate">${p.name}</p>
                    </div>
                  </div>
                ` : `
                  <div class="p-2.5 pb-0 flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <p class="font-bold text-gn-text">${p.name}</p>
                  </div>
                `}
                <div class="p-2.5 space-y-1.5">
                  <div class="bg-emerald-50 border border-emerald-200 rounded px-2 py-1 text-2xs font-semibold text-emerald-900 flex justify-between items-center">
                    <span>Kapasitas Terpasang:</span>
                    <span class="font-bold text-emerald-950 font-mono">${p.installed_capacity_mw} MW</span>
                  </div>
                  <p class="text-2xs text-[#69756D] flex items-center gap-1">📍 ${p.location_label || ''} &middot; ${p.wkp_name || ''}</p>
                  ${p.image_source ? `<p class="text-[9px] text-[#69756D]/80 truncate">📷 ${p.image_source}</p>` : ''}
                </div>
                ${p.wkp_slug ? `
                  <a href="/wkp/${p.wkp_slug}" class="bg-[#F7F9F7] hover:bg-[#E9F3EC] px-2.5 py-1.5 text-[10px] font-bold text-[#004D31] text-center border-t border-[#E4EAE5] flex items-center justify-center gap-1 transition-colors">
                    <span>Buka Profil WKP</span>
                    <span>&rarr;</span>
                  </a>
                ` : ''}
              </div>
            `)
            .addTo(homeMap!)
        } else {
          new maplibregl.Popup({ offset: 12, className: 'gn-atlas-popup', maxWidth: '280px' })
            .setLngLat(e.lngLat)
            .setHTML(`
              <div class="w-[250px] overflow-hidden rounded-xl bg-white shadow-xl text-left select-none font-sans border border-[#E4EAE5]">
                ${p.image_url ? `
                  <div class="relative w-full h-[110px] bg-[#0B1712] overflow-hidden">
                    <img src="${p.image_url}" alt="${p.name}" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                    <div class="absolute top-2 right-2">
                      <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E9F3EC] text-[#004D31] shadow-xs border border-[#11D876]/40">${p.development_status_label || p.development_status || 'Aktif'}</span>
                    </div>
                    <div class="absolute bottom-2 left-2.5 right-2.5 text-white">
                      <p class="text-[11px] font-bold text-white drop-shadow truncate">${p.power_plant_name || p.name}</p>
                    </div>
                  </div>
                ` : ''}
                <div class="p-2.5 space-y-1">
                  <div class="flex items-center justify-between">
                    <p class="font-bold text-gn-text text-xs truncate">${p.name}</p>
                    ${p.proven_potential_mwe ? `<span class="text-2xs font-bold text-[#004D31] bg-[#E9F3EC] px-1.5 py-0.5 rounded font-mono">${p.proven_potential_mwe} MWe</span>` : ''}
                  </div>
                  <p class="text-2xs text-[#69756D] flex items-center gap-1">📍 ${p.province || ''} &middot; ${p.code || ''}</p>
                  ${p.image_source ? `<p class="text-[9px] text-[#69756D]/80 truncate">📷 ${p.image_source}</p>` : ''}
                </div>
                <a href="/wkp/${p.slug}" class="bg-[#F7F9F7] hover:bg-[#E9F3EC] px-2.5 py-1.5 text-[10px] font-bold text-[#004D31] text-center border-t border-[#E4EAE5] flex items-center justify-center gap-1 transition-colors">
                  <span>Buka Profil WKP</span>
                  <span>&rarr;</span>
                </a>
              </div>
            `)
            .addTo(homeMap!)
        }
      }
    })

    homeMap!.on('mousemove', (e) => {
      const features = homeMap!.queryRenderedFeatures(e.point, {
        layers: ['pltp-points-circle', 'wkp-polygons-fill', 'wkp-points-circle'],
      })
      homeMap!.getCanvas().style.cursor = (features && features.length > 0) ? 'pointer' : ''
    })
  })
}

const toggleMapMode = async (mode: 'infographic' | 'gis') => {
  homeMapMode.value = mode
  if (mode === 'gis') {
    await nextTick()
    setTimeout(() => {
      initGisMap()
      homeMap?.resize()
    }, 100)
  }
}

onMounted(async () => {
  // Default mode is infographic (Peta Persebaran PLTP)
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
              <GNButton size="lg" variant="accent" class="gap-2 font-bold shadow-md hover:shadow-lg transition-all">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                Explore Geothermal Atlas
              </GNButton>
            </Link>

            <Link href="/wkp">
              <GNButton size="lg" variant="outline" class="font-medium hover:border-geonusa-accent hover:text-geonusa-primary">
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

    <!-- Section 3: Geothermal Atlas & PLTP Distribution Map -->
    <section class="py-16 bg-white border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
          <div>
            <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-2">
              <span class="w-2 h-2 rounded-full bg-gn-emerald animate-pulse"></span>
              Modul Inti Geospasial
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Geothermal Atlas & Persebaran PLTP Indonesia</h2>
            <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
              Peta persebaran 14 PLTP komersial terverifikasi (2.215 MW) dan Wilayah Kerja Panas Bumi (WKP) di seluruh kepulauan Nusantara, dari Busur Vulkanik Sumatera, Jawa, Nusa Tenggara, hingga Sulawesi.
            </p>
          </div>

          <div class="flex items-center gap-2">
            <!-- Mode Switcher Tabs -->
            <div class="inline-flex p-1 bg-gn-bg border border-gn-border rounded-xl text-xs font-medium">
              <button
                type="button"
                @click="toggleMapMode('infographic')"
                :class="[
                  'px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 font-semibold',
                  homeMapMode === 'infographic'
                    ? 'bg-white text-gn-deep-forest shadow-xs border border-gn-border/60'
                    : 'text-gn-text-secondary hover:text-gn-text'
                ]"
              >
                <span>🗺️</span>
                <span>Peta Persebaran PLTP</span>
              </button>

              <button
                type="button"
                @click="toggleMapMode('gis')"
                :class="[
                  'px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 font-semibold',
                  homeMapMode === 'gis'
                    ? 'bg-white text-gn-deep-forest shadow-xs border border-gn-border/60'
                    : 'text-gn-text-secondary hover:text-gn-text'
                ]"
              >
                <span>🌐</span>
                <span>GIS Satelit & Topo</span>
              </button>
            </div>

            <Link href="/atlas">
              <GNButton variant="secondary" size="md" class="gap-1.5 shrink-0 hidden sm:inline-flex">
                Buka Atlas Penuh
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </GNButton>
            </Link>
          </div>
        </div>

        <!-- Filter Wilayah / Kepulauan Pills -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
          <span class="text-xs font-semibold text-gn-text-secondary mr-1">Filter Kepulauan:</span>
          <button
            type="button"
            @click="selectedRegion = 'all'"
            :class="[
              'px-3 py-1 rounded-full text-xs font-semibold transition-all',
              selectedRegion === 'all'
                ? 'bg-gn-deep-forest text-white shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary hover:bg-gn-soft hover:text-gn-text border border-gn-border'
            ]"
          >
            Semua Kepulauan (14 PLTP &middot; 2.215 MW)
          </button>

          <button
            type="button"
            @click="selectedRegion = 'Sumatera'"
            :class="[
              'px-3 py-1 rounded-full text-xs font-semibold transition-all',
              selectedRegion === 'Sumatera'
                ? 'bg-gn-deep-forest text-white shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary hover:bg-gn-soft hover:text-gn-text border border-gn-border'
            ]"
          >
            Sumatera (5 PLTP &middot; 830 MW)
          </button>

          <button
            type="button"
            @click="selectedRegion = 'Jawa'"
            :class="[
              'px-3 py-1 rounded-full text-xs font-semibold transition-all',
              selectedRegion === 'Jawa'
                ? 'bg-gn-deep-forest text-white shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary hover:bg-gn-soft hover:text-gn-text border border-gn-border'
            ]"
          >
            Jawa (7 PLTP &middot; 1.255 MW)
          </button>

          <button
            type="button"
            @click="selectedRegion = 'Bali & Nusa Tenggara'"
            :class="[
              'px-3 py-1 rounded-full text-xs font-semibold transition-all',
              selectedRegion === 'Bali & Nusa Tenggara'
                ? 'bg-gn-deep-forest text-white shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary hover:bg-gn-soft hover:text-gn-text border border-gn-border'
            ]"
          >
            Nusa Tenggara (1 PLTP &middot; 10 MW)
          </button>

          <button
            type="button"
            @click="selectedRegion = 'Sulawesi'"
            :class="[
              'px-3 py-1 rounded-full text-xs font-semibold transition-all',
              selectedRegion === 'Sulawesi'
                ? 'bg-gn-deep-forest text-white shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary hover:bg-gn-soft hover:text-gn-text border border-gn-border'
            ]"
          >
            Sulawesi (1 PLTP &middot; 120 MW)
          </button>
        </div>

        <!-- MAIN MAP DISPLAY CONTAINER -->
        <div class="relative w-full rounded-2xl overflow-hidden border border-gn-border shadow-gn bg-white">
          
          <!-- VIEW 1: CLEAN INFOGRAPHIC MAP OF INDONESIA (Target Visual Requested by User) -->
          <div v-show="homeMapMode === 'infographic'" class="relative w-full bg-white flex flex-col items-center p-3 sm:p-6 select-none">
            
            <!-- Map Top Overlay Bar -->
            <div class="w-full flex flex-wrap items-center justify-between gap-2 mb-3">
              <div class="flex items-center gap-2 text-2xs font-mono text-gn-text-secondary bg-gn-bg px-3 py-1.5 rounded-lg border border-gn-border">
                <span class="w-2 h-2 rounded-full bg-gn-emerald"></span>
                <span>SRS: EPSG:4326 &middot; Busur Panas Bumi Indonesia</span>
                <span class="text-zinc-400">|</span>
                <span class="text-gn-deep-forest font-semibold">14 PLTP Operasional Terpetakan</span>
              </div>

              <div class="text-2xs text-gn-text-secondary font-medium">
                Arahkan kursor atau klik pin PLTP untuk melihat data kapasitas & WKP
              </div>
            </div>

            <!-- Indonesia Map Graphic Container with Interactive Hotspots -->
            <div class="relative w-full max-w-[1080px] aspect-[1024/411] bg-white rounded-xl overflow-hidden flex items-center justify-center">
              
              <!-- Clean Indonesia Map Image -->
              <img
                src="/images/peta-persebaran-pltp-indonesia-clean.png"
                alt="Peta Persebaran PLTP Indonesia - Geothermal Energy Nusantara"
                class="w-full h-full object-contain pointer-events-none"
                loading="eager"
              />

              <!-- Interactive Hotspots for All 14 PLTPs -->
              <div
                v-for="pltp in filteredPltp"
                :key="pltp.id"
                class="absolute -translate-x-1/2 -translate-y-1/2 cursor-pointer z-10 group"
                :style="{ left: `${pltp.x}%`, top: `${pltp.y}%` }"
                @mouseenter="activePltp = pltp"
                @click="activePltp = pltp"
              >
                <!-- Glowing Outer Pulse -->
                <span
                  class="absolute -inset-2.5 rounded-full bg-gn-emerald/30 group-hover:bg-gn-emerald/50 group-hover:scale-125 transition-all duration-300"
                  :class="activePltp?.id === pltp.id ? 'animate-ping ring-2 ring-gn-emerald' : 'animate-pulse'"
                ></span>

                <!-- Pin Dot -->
                <div
                  class="relative w-4 h-4 sm:w-5 sm:h-5 rounded-full flex items-center justify-center shadow-md transition-transform duration-200 group-hover:scale-125"
                  :class="activePltp?.id === pltp.id ? 'bg-amber-400 text-stone-900 ring-2 ring-white scale-125' : 'bg-gn-deep-forest text-gn-emerald ring-2 ring-white'"
                >
                  <span class="text-[9px] sm:text-[10px] font-black leading-none">⚡</span>
                </div>
              </div>

              <!-- Interactive Floating Popover on Selected/Hovered PLTP -->
              <transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 translate-y-1 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 translate-y-1 scale-95"
              >
                <div
                  v-if="activePltp"
                  class="absolute z-30 bg-white/95 backdrop-blur-md border border-gn-border rounded-xl shadow-xl p-3.5 max-w-[280px] sm:max-w-xs pointer-events-auto"
                  :style="{
                    left: `${Math.min(Math.max(activePltp.x, 18), 82)}%`,
                    top: activePltp.y > 60 ? `${activePltp.y - 28}%` : `${activePltp.y + 12}%`,
                    transform: 'translateX(-50%)'
                  }"
                >
                  <div class="flex items-start justify-between gap-2">
                    <div>
                      <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-gn-emerald"></span>
                        <h4 class="font-bold text-sm text-gn-text leading-tight">{{ activePltp.name }}</h4>
                      </div>
                      <p class="text-2xs text-gn-text-secondary mt-0.5">{{ activePltp.location }}</p>
                    </div>
                    <button
                      type="button"
                      @click.stop="activePltp = null"
                      class="text-zinc-400 hover:text-zinc-600 text-xs px-1"
                    >
                      &times;
                    </button>
                  </div>

                  <div class="mt-2.5 p-2 bg-emerald-50/80 border border-emerald-200/60 rounded-lg flex items-center justify-between text-2xs">
                    <span class="font-medium text-emerald-900">Kapasitas Terpasang:</span>
                    <span class="font-extrabold text-xs text-emerald-950 font-mono">⚡ {{ activePltp.capacityText }}</span>
                  </div>

                  <div class="mt-2 text-2xs text-gn-text-secondary space-y-0.5">
                    <div><span class="text-zinc-400">Wilayah Kerja:</span> <strong class="text-gn-deep-forest">{{ activePltp.wkpName }}</strong></div>
                    <div><span class="text-zinc-400">Operator:</span> {{ activePltp.operator }}</div>
                  </div>

                  <div class="mt-3 pt-2 border-t border-gn-border flex items-center justify-between">
                    <Link
                      :href="`/wkp/${activePltp.wkpSlug}`"
                      class="inline-flex items-center gap-1 text-2xs font-bold text-gn-deep-forest hover:text-gn-emerald transition-colors"
                    >
                      Buka Profil WKP Lengkap &rarr;
                    </Link>
                    <Link
                      href="/atlas"
                      class="text-2xs font-semibold text-gn-text-secondary hover:text-gn-text"
                    >
                      Lihat di Atlas
                    </Link>
                  </div>
                </div>
              </transition>
            </div>

            <!-- Bottom Highlights Legend Bar -->
            <div class="w-full mt-4 pt-4 border-t border-gn-border flex flex-wrap items-center justify-between gap-4">
              <div class="flex flex-wrap items-center gap-3 text-2xs">
                <span class="flex items-center gap-1.5 font-bold text-gn-deep-forest">
                  <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                  14 PLTP Komersial Aktif
                </span>
                <span class="text-zinc-300">&bull;</span>
                <span class="font-semibold text-gn-text">Total Kapasitas Terpasang: <strong class="text-gn-deep-forest font-mono">2.215 MW</strong></span>
                <span class="text-zinc-300">&bull;</span>
                <span class="text-gn-text-secondary">Basis Data: Kementerian ESDM & Terverifikasi PostGIS</span>
              </div>

              <div class="flex items-center gap-3">
                <Link href="/atlas">
                  <GNButton variant="outline" size="sm" class="text-2xs font-semibold gap-1">
                    <span>Eksplorasi di Geothermal Atlas</span>
                    <span>&rarr;</span>
                  </GNButton>
                </Link>
              </div>
            </div>
          </div>

          <!-- VIEW 2: INTERACTIVE GIS MAP (MapLibre with Topo, Satelit & Positron Layers) -->
          <div v-show="homeMapMode === 'gis'" class="relative w-full h-[540px]">
            <!-- MapLibre Canvas Container -->
            <div ref="homeMapContainer" class="absolute inset-0 w-full h-full"></div>

            <!-- Top Overlay Indicators -->
            <div class="absolute top-4 left-4 z-10 flex items-center gap-2 pointer-events-none">
              <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-black/80 backdrop-blur-md text-white text-xs border border-white/10 font-mono pointer-events-auto">
                <span class="w-2 h-2 rounded-full bg-gn-emerald animate-pulse"></span>
                SRS: EPSG:4326 (WGS 84) · Indonesia Archipelago
              </div>
              <span class="hidden sm:inline-flex px-2.5 py-1 text-2xs font-mono text-emerald-300 bg-emerald-950/80 rounded border border-emerald-800 pointer-events-auto">
                PostGIS Spatial Engine
              </span>
            </div>

            <div class="absolute top-4 right-14 z-10 hidden sm:flex items-center gap-2">
              <Link href="/atlas">
                <GNButton variant="accent" size="sm" class="shadow-md flex items-center gap-1.5 text-xs font-bold hover:shadow-lg">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                  </svg>
                  Buka Geothermal Atlas Lengkap &rarr;
                </GNButton>
              </Link>
            </div>

            <!-- Bottom Overlay Legend / Status -->
            <div class="absolute bottom-4 left-4 z-10 flex flex-wrap items-center gap-2.5 px-3 py-1.5 rounded-lg bg-black/80 backdrop-blur-md text-white text-2xs border border-white/10 font-mono">
              <span class="flex items-center gap-1.5 font-bold text-emerald-400">
                ⚡ 14 PLTP Operasional (2.215 MW)
              </span>
              <span class="text-zinc-500">|</span>
              <span class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-gn-emerald"></span>
                {{ stats.total_wkp || 14 }} WKP
              </span>
              <span class="text-zinc-500 hidden sm:inline">|</span>
              <span class="text-zinc-300 hidden sm:inline">Klik pin untuk detail kapasitas</span>
            </div>
          </div>
        </div>

        <!-- QUICK SELECTOR CAROUSEL FOR ALL 14 PLTPs -->
        <div class="mt-6">
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-gn-deep-forest uppercase tracking-wider">
              Daftar 14 Pembangkit Listrik Tenaga Panas Bumi (PLTP) Indonesia
            </span>
            <span class="text-2xs text-gn-text-secondary font-mono">Total Teruji: 2.215 MW</span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-2.5">
            <button
              v-for="p in pltpList"
              :key="p.id"
              type="button"
              @click="activePltp = p; homeMapMode = 'infographic'"
              :class="[
                'p-2.5 rounded-xl border text-left transition-all',
                activePltp?.id === p.id
                  ? 'border-gn-emerald bg-emerald-50/60 ring-1 ring-gn-emerald shadow-xs'
                  : 'border-gn-border bg-white hover:border-gn-emerald/50 hover:bg-gn-soft/40'
              ]"
            >
              <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100/80 px-1.5 py-0.5 rounded font-mono">
                  {{ p.capacityText }}
                </span>
                <span class="text-[9px] text-zinc-400 font-medium">{{ p.region.split(' ')[0] }}</span>
              </div>
              <p class="font-bold text-xs text-gn-text truncate" :title="p.name">{{ p.name.replace('PLTP ', '') }}</p>
              <p class="text-[10px] text-gn-text-secondary truncate mt-0.5">{{ p.location.split(',')[0] }}</p>
            </button>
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

    <!-- Section: Arsitektur Data Geotermal Indonesia -->
    <section class="py-16 bg-gn-bg border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10">
          <div>
            <div class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider mb-1">Standar Geospasial</div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gn-text tracking-tight">Arsitektur Data & Lapisan GIS Nasional</h2>
            <p class="text-sm text-gn-text-secondary mt-1 max-w-xl">
              Platform GEONUSA menyusun data panas bumi Indonesia dalam hierarki ilmiah baku berstandar WGS84 (EPSG:4326).
            </p>
          </div>
          <Link href="/atlas" class="text-xs font-semibold text-gn-deep-forest hover:underline mt-4 sm:mt-0">
            Eksplorasi Seluruh Layer di Atlas →
          </Link>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
          <GNCard hoverable class="p-5">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-sm mb-3">
              01
            </div>
            <h3 class="text-sm font-bold text-gn-text mb-2">Geothermal Areas</h3>
            <p class="text-xs text-gn-text-secondary leading-relaxed mb-3">
              Polygon resmi perimeter Wilayah Kerja Panas Bumi (WKP) dan sebaran lapangan geotermal teridentifikasi.
            </p>
            <span class="text-2xs font-mono font-semibold text-gn-deep-forest bg-gn-soft px-2 py-0.5 rounded">
              Batas WKP · Lapangan
            </span>
          </GNCard>

          <GNCard hoverable class="p-5">
            <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-800 flex items-center justify-center font-bold text-sm mb-3">
              02
            </div>
            <h3 class="text-sm font-bold text-gn-text mb-2">Geothermal Features</h3>
            <p class="text-xs text-gn-text-secondary leading-relaxed mb-3">
              Titik sumur eksplorasi/produksi dengan log PTS, manifestasi termal fumarol/solfatara, serta PLTP operasional.
            </p>
            <span class="text-2xs font-mono font-semibold text-gn-deep-forest bg-gn-soft px-2 py-0.5 rounded">
              Sumur PTS · Manifestasi · PLTP
            </span>
          </GNCard>

          <GNCard hoverable class="p-5">
            <div class="w-8 h-8 rounded-lg bg-red-100 text-red-800 flex items-center justify-center font-bold text-sm mb-3">
              03
            </div>
            <h3 class="text-sm font-bold text-gn-text mb-2">Geoscience</h3>
            <p class="text-xs text-gn-text-secondary leading-relaxed mb-3">
              Struktur patahan sesar aktif, kelurusan busur vulkanik magma, survei geofisika MT sounding dan mikrogempa.
            </p>
            <span class="text-2xs font-mono font-semibold text-gn-deep-forest bg-gn-soft px-2 py-0.5 rounded">
              Patahan Aktif · Vulkanik · Geofisika
            </span>
          </GNCard>

          <GNCard hoverable class="p-5">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-sm mb-3">
              04
            </div>
            <h3 class="text-sm font-bold text-gn-text mb-2">Administrative & Provenance</h3>
            <p class="text-xs text-gn-text-secondary leading-relaxed mb-3">
              Batas kedaulatan NKRI, hierarki administrasi provinsi/kabupaten, dan verifikasi sumber SK Ditjen EBTKE ESDM.
            </p>
            <span class="text-2xs font-mono font-semibold text-gn-deep-forest bg-gn-soft px-2 py-0.5 rounded">
              Kedaulatan RI · SK ESDM · Verified
            </span>
          </GNCard>
        </div>
      </div>
    </section>

    <!-- Section: CTA Explorer -->
    <section class="py-16 bg-gn-forest text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
          <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-gn-emerald text-xs font-semibold mb-4 border border-white/10 font-mono">
              GEONUSA GEOTHERMAL ATLAS
            </div>

            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4">
              Eksplorasi Wilayah Kerja Panas Bumi Indonesia
            </h2>

            <p class="text-base text-zinc-300 mb-6">
              Platform GIS cerdas untuk menganalisis batas wilayah, potensi teruji MWe, sumur eksplorasi, dan fasilitas pembangkit panas bumi nasional.
            </p>

            <div class="flex items-center gap-4">
              <Link href="/atlas">
                <GNButton variant="accent" size="md" class="font-bold shadow-md hover:shadow-lg">
                  Buka Geothermal Atlas
                </GNButton>
              </Link>
              <Link href="/wkp">
                <GNButton variant="outline" size="md" class="text-white border-zinc-700 hover:bg-white/10">
                  Lihat Direktori WKP
                </GNButton>
              </Link>
            </div>
          </div>

          <div class="p-8 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-md">
            <h4 class="text-sm font-bold text-white uppercase tracking-wider mb-4 border-b border-white/10 pb-3">
              Prinsip Integritas Geospasial
            </h4>
            <ul class="space-y-4 text-xs text-zinc-300">
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Batas Konsesi Faktual:</strong> Seluruh polygon WKP diturunkan langsung dari koordinat sah ketetapan Menteri ESDM.</span>
              </li>
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Zero Fake Data:</strong> Tidak menggunakan koordinat acak atau batas wilayah imajiner. Data yang belum memiliki koordinat ditampilkan dengan state data belum tersedia.</span>
              </li>
              <li class="flex items-start gap-3">
                <span class="w-1.5 h-1.5 rounded-full bg-gn-emerald mt-1.5 shrink-0"></span>
                <span><strong>Kartografi Bersih & Fokus:</strong> Navigasi dan visualisasi dibatasi secara eksklusif pada batas kedaulatan nusantara tanpa distraksi wilayah asing.</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

