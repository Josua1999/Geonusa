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

// Geothermal Atlas Interactive GIS Map
const homeMapContainer = ref<HTMLDivElement | null>(null)
let homeMap: maplibregl.Map | null = null
let homeHoverPopup: maplibregl.Popup | null = null
let homeResizeObserver: ResizeObserver | null = null
const currentBasemap = ref<'atlas' | 'topo' | 'satellite'>('atlas')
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
  coords: [number, number]
  image: string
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
    coords: [99.0348, 1.8847],
    image: '/images/pltp/pltp-sarulla.jpg',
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
    coords: [99.5516, 0.6974],
    image: '/images/pltp/pltp-sorik-marapi.jpg',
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
    coords: [101.1215, -1.4883],
    image: '/images/pltp/pltp-muara-laboh.jpg',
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
    coords: [103.6821, -4.2464],
    image: '/images/pltp/pltp-lumut-balai.jpg',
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
    coords: [104.5772, -5.2536],
    image: '/images/pltp/pltp-ulubelu.jpg',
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
    coords: [106.6669, -6.7167],
    image: '/images/pltp/pltp-gunung-salak.jpg',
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
    coords: [107.3983, -7.1517],
    image: '/images/pltp/pltp-kamojang.jpg',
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
    coords: [107.6322, -7.2028],
    image: '/images/pltp/pltp-wayang-windu.jpg',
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
    coords: [107.7958, -7.1383],
    image: '/images/pltp/pltp-kamojang.jpg',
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
    coords: [107.7289, -7.2283],
    image: '/images/pltp/pltp-darajat.jpg',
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
    coords: [108.1342, -7.1356],
    image: '/images/pltp/pltp-karaha.jpg',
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
    coords: [109.9082, -7.2185],
    image: '/images/pltp/pltp-dieng.jpg',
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
    coords: [120.4572, -8.6947],
    image: '/images/pltp/pltp-ulumbu.jpg',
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
    coords: [124.8436, 1.3056],
    image: '/images/pltp/pltp-lahendong.jpg',
  },
]

const filteredPltp = computed(() => {
  if (selectedRegion.value === 'all') return pltpList
  return pltpList.filter((p) => p.region === selectedRegion.value)
})

const filterRegion = (reg: string) => {
  selectedRegion.value = reg
  if (!homeMap) return

  if (reg === 'all') {
    homeMap.fitBounds([[94.0, -11.5], [141.5, 6.0]], {
      padding: { top: 40, bottom: 40, left: 40, right: 40 },
      duration: 1000,
    })
  } else if (reg === 'Sumatera') {
    homeMap.flyTo({ center: [101.5, 0.5], zoom: 6.0, duration: 1000 })
  } else if (reg === 'Jawa') {
    homeMap.flyTo({ center: [110.0, -7.2], zoom: 6.8, duration: 1000 })
  } else if (reg === 'Bali & Nusa Tenggara') {
    homeMap.flyTo({ center: [118.5, -8.6], zoom: 6.8, duration: 1000 })
  } else if (reg === 'Sulawesi') {
    homeMap.flyTo({ center: [121.5, -1.0], zoom: 6.2, duration: 1000 })
  }
}

const switchHomeBasemap = (theme: 'atlas' | 'topo' | 'satellite') => {
  currentBasemap.value = theme
  if (!homeMap) return

  const rasterThemes: ('topo' | 'satellite')[] = ['topo', 'satellite']
  for (const t of rasterThemes) {
    const layerId = `base-layer-${t}`
    if (homeMap.getLayer(layerId)) {
      homeMap.setLayoutProperty(layerId, 'visibility', t === theme ? 'visible' : 'none')
    }
  }

  if (homeMap.getLayer('foreign-mask-fill')) {
    const maskColors: Record<string, string> = {
      atlas: '#e5e9e6',
      topo: '#dbe4dc',
      satellite: '#020b14',
    }
    homeMap.setPaintProperty('foreign-mask-fill', 'fill-color', maskColors[theme] || '#e5e9e6')
  }
}

const showHomeFeaturePopup = (feature: any, lngLat: any) => {
  if (!homeMap || !homeHoverPopup) return
  const p = feature.properties
  let title = p.name || 'Fitur Geothermal'
  let subtitle = p.location_label || p.province || p.island || ''
  let badge = ''

  if (p.feature_type === 'power_plant') {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0B2522]/90 text-[#82B82E] font-mono shadow-xs border border-[#82B82E]/40">⚡ ${p.installed_capacity_mw || p.capacityText || ''} MW</span>`
  } else {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0B2522]/90 text-[#82B82E] shadow-xs border border-[#82B82E]/40">${p.development_status_label || p.development_status || 'Operasi'}</span>`
  }

  const imageUrl = p.image_url || p.image || '/images/pltp/pltp-dieng.jpg'

  const html = `
    <div class="w-[260px] overflow-hidden rounded-xl bg-white shadow-xl text-left select-none font-sans border border-[#D9E2DC]">
      <div class="relative w-full h-[115px] bg-[#0B2522] overflow-hidden">
        <img src="${imageUrl}" alt="${title}" class="w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
        <div class="absolute top-2 right-2 z-10">${badge}</div>
        <div class="absolute bottom-2 left-2.5 right-2.5 z-10 text-white">
          <div class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-[#82B82E] shrink-0 animate-pulse"></span>
            <span class="text-[11px] font-bold text-white drop-shadow truncate">${p.power_plant_name || title}</span>
          </div>
        </div>
      </div>
      <div class="p-2.5 space-y-1.5">
        <div class="flex items-baseline justify-between gap-1">
          <h4 class="font-extrabold text-[#16221D] text-xs leading-tight truncate">${title}</h4>
          ${p.installed_capacity_mw ? `
            <span class="text-[11px] font-bold text-[#114B43] bg-[#82B82E]/15 px-1.5 py-0.5 rounded font-mono shrink-0">⚡ ${p.installed_capacity_mw} MW</span>
          ` : (p.proven_potential_mwe ? `
            <span class="text-[10px] font-bold text-[#114B43] bg-[#82B82E]/15 px-1.5 py-0.5 rounded font-mono shrink-0">${p.proven_potential_mwe} MWe</span>
          ` : '')}
        </div>
        ${subtitle ? `
          <div class="flex items-center gap-1 text-[11px] text-[#6A7B73]">
            <svg class="w-3.5 h-3.5 text-[#6A7B73] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span class="truncate">${subtitle}</span>
          </div>
        ` : ''}
        <div class="pt-1.5 border-t border-[#D9E2DC] flex items-center justify-between text-[9px] text-[#6A7B73]">
          <span class="truncate max-w-[145px]" title="${p.image_source || p.operator_name || p.operator || 'ESDM'}">📷 ${p.image_source || p.operator_name || p.operator || 'Dokumentasi Resmi'}</span>
          <span class="text-[#114B43] font-semibold shrink-0">ESDM Terverifikasi</span>
        </div>
      </div>
      <a href="/wkp/${p.wkp_slug || p.slug || 'wkp-dieng'}" class="bg-[#F8F9F8] hover:bg-[#82B82E]/10 px-2.5 py-1.5 text-[10px] font-bold text-[#0B2522] hover:text-[#82B82E] text-center border-t border-[#D9E2DC] flex items-center justify-center gap-1 transition-colors">
        <span>Buka Profil WKP & Fasilitas</span>
        <span>&rarr;</span>
      </a>
    </div>
  `

  homeHoverPopup.setLngLat(lngLat).setHTML(html).addTo(homeMap)
}

const selectPltpFromCard = (p: PltpItem) => {
  activePltp.value = p
  if (!homeMap) return

  homeMap.flyTo({
    center: p.coords,
    zoom: 9.5,
    essential: true,
    duration: 1000,
  })

  const featureObj = {
    properties: {
      name: p.name,
      feature_type: 'power_plant',
      installed_capacity_mw: p.capacity,
      power_plant_name: p.name,
      location_label: p.location,
      image_url: p.image,
      image_source: p.operator,
      wkp_slug: p.wkpSlug,
    }
  }
  showHomeFeaturePopup(featureObj, p.coords)
}

const initGisMap = async () => {
  await nextTick()
  if (!homeMapContainer.value || homeMap) return

  homeMap = new maplibregl.Map({
    container: homeMapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    center: [118.0, -2.5],
    zoom: 4.8,
    minZoom: 4.5,
    maxZoom: 18,
    maxBounds: [
      [94.0, -11.5],
      [141.5, 6.0],
    ],
    scrollZoom: false,
    attributionControl: false,
  })

  homeMap.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

  homeResizeObserver = new ResizeObserver(() => homeMap?.resize())
  homeResizeObserver.observe(homeMapContainer.value)

  homeHoverPopup = new maplibregl.Popup({
    closeButton: true,
    closeOnClick: false,
    offset: 14,
    className: 'gn-atlas-popup',
    maxWidth: '300px',
  })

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
        layers: ['pltp-points-circle', 'wkp-polygons-fill', 'wkp-points-circle', 'field-points-circle'],
      })
      if (!features || features.length === 0) return
      showHomeFeaturePopup(features[0], e.lngLat)
    })

    homeMap!.on('mousemove', (e) => {
      const features = homeMap!.queryRenderedFeatures(e.point, {
        layers: ['pltp-points-circle', 'wkp-polygons-fill', 'wkp-points-circle', 'field-points-circle'],
      })
      homeMap!.getCanvas().style.cursor = (features && features.length > 0) ? 'pointer' : ''
    })
  })
}

onMounted(async () => {
  await initGisMap()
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

const bentoContainer = ref<HTMLDivElement | null>(null)
const scrollBento = (direction: 'left' | 'right') => {
  if (!bentoContainer.value) return
  const scrollAmount = 340
  bentoContainer.value.scrollBy({
    left: direction === 'left' ? -scrollAmount : scrollAmount,
    behavior: 'smooth',
  })
}
</script>

<template>
  <Head title="Geothermal Intelligence Platform Indonesia" />

  <PublicLayout>
    <!-- Section 1: Hero Section with Vivid Daylight Sky Background & Floating Bento Cards -->
    <section
      class="relative min-h-[760px] sm:min-h-[820px] lg:min-h-[880px] bg-cover bg-center overflow-hidden flex flex-col justify-between pt-24 sm:pt-28 pb-6"
      style="background-image: url('/images/hero-sky-bg.jpg');"
    >
      <!-- Subtle multi-directional gradients for optimal text legibility against clouds -->
      <div class="absolute inset-0 bg-gradient-to-r from-slate-950/45 via-slate-900/20 to-transparent pointer-events-none"></div>
      <div class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-black/30 pointer-events-none"></div>

      <!-- Hero Main Display Typography (Matching Nalaraya Reference Layout) -->
      <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-2 sm:mt-4">
        <div class="max-w-4xl">
          <h1
            class="text-4xl sm:text-6xl lg:text-[70px] font-extrabold text-white tracking-tight leading-[1.08] mb-5"
            style="text-shadow: 0 3px 16px rgba(0, 0, 0, 0.45);"
          >
            Menghubungkan Gagasan,<br />
            Menciptakan Dampak.
          </h1>

          <p
            class="text-base sm:text-lg lg:text-xl text-white/95 leading-relaxed max-w-2xl font-normal"
            style="text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);"
          >
            GEONUSA memberdayakan ekosistem panas bumi Indonesia melalui platform geospasial terpadu, data ilmiah terverifikasi, dan kolaborasi strategis lintas sektor.
          </p>
        </div>
      </div>

      <!-- Bottom Horizontal Floating Bento Carousel -->
      <div class="relative z-10 w-full mt-6 sm:mt-8">
        <!-- Optional Carousel controls & subtle hint -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-3 flex items-center justify-between text-white">
          <div
            class="flex items-center gap-2 text-2xs font-bold uppercase tracking-wider"
            style="text-shadow: 0 1px 4px rgba(0, 0, 0, 0.6);"
          >
            <span class="w-2 h-2 rounded-full bg-[#82B82E] animate-pulse"></span>
            <span>GEONUSA Highlights &middot; Geser Kartu</span>
          </div>
          <div class="hidden sm:flex items-center gap-2">
            <button
              type="button"
              @click="scrollBento('left')"
              class="w-8 h-8 rounded-full bg-white/30 backdrop-blur-md hover:bg-white/60 text-white flex items-center justify-center transition-all cursor-pointer shadow-sm"
              aria-label="Scroll left"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
              </svg>
            </button>
            <button
              type="button"
              @click="scrollBento('right')"
              class="w-8 h-8 rounded-full bg-white/30 backdrop-blur-md hover:bg-white/60 text-white flex items-center justify-center transition-all cursor-pointer shadow-sm"
              aria-label="Scroll right"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
              </svg>
            </button>
          </div>
        </div>

        <div
          ref="bentoContainer"
          class="flex items-stretch gap-5 px-4 sm:px-8 overflow-x-auto scrollbar-none pb-4 pt-1 snap-x scroll-smooth"
        >
          <!-- Card 0: Showcase / Riset Lapangan (Left Edge Peek) -->
          <div
            class="snap-start relative w-[240px] sm:w-[280px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] overflow-hidden shadow-2xl border border-white/60 bg-cover bg-center flex flex-col justify-between p-5 text-white"
            style="background-image: url('/images/pltp/pltp-wayang-windu.jpg');"
          >
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/30 pointer-events-none"></div>
            <div class="relative z-10 flex items-center justify-between">
              <span class="px-3 py-1 rounded-full bg-white/90 backdrop-blur-md text-[10px] font-extrabold text-slate-900 uppercase tracking-wider">
                SHOWCASE
              </span>
            </div>
            <div class="relative z-10">
              <div class="text-xs font-bold text-white leading-tight">Eksplorasi Geotermal Nusantara</div>
              <div class="text-[10px] text-slate-300 font-normal mt-0.5">Pemetaan geologi &amp; struktur tektonik</div>
            </div>
          </div>

          <!-- Card 1: GEONUSA Dark Primary Card (Matching Nalaraya black card) -->
          <div
            class="snap-start w-[290px] sm:w-[320px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] bg-[#0B2522] text-white shadow-2xl border border-white/10 p-6 flex flex-col justify-between"
          >
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E]"></span>
              <span class="text-xs font-bold tracking-widest text-[#82B82E] uppercase">GEONUSA</span>
            </div>
            <div class="my-auto py-2">
              <h3 class="text-lg sm:text-xl font-bold leading-snug text-white">
                Strategi, data geospasial, dan sains.
              </h3>
              <p class="text-sm text-slate-300 font-normal mt-1.5">
                Terhubung dalam satu platform terpadu.
              </p>
            </div>
            <div class="text-[10px] sm:text-xs font-mono font-bold tracking-wider text-slate-400 uppercase">
              GEOTHERMAL INTELLIGENCE PLATFORM
            </div>
          </div>

          <!-- Card 2: White Stat Card (Potensi Nasional & PLTP - Matching Sinergy News stat card) -->
          <div
            class="snap-start w-[290px] sm:w-[320px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] bg-white text-slate-900 shadow-2xl border border-white/80 p-6 flex flex-col justify-between"
          >
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E]"></span>
                <span class="text-xs font-extrabold tracking-wider text-slate-800 uppercase">SINERGY DATA</span>
              </div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">DATASET RESMI</span>
            </div>

            <div class="my-auto py-1">
              <div class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-none">
                23,96 <span class="text-2xl font-bold text-slate-400">GW</span>
              </div>
              <div class="text-xs font-semibold text-slate-500 mt-2">
                Total Potensi Panas Bumi Nasional
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-100">
              <div>
                <div class="text-base font-extrabold text-slate-900">2.215 MW</div>
                <div class="text-[10px] text-slate-400 font-medium">Kapasitas Terpasang</div>
              </div>
              <div>
                <div class="text-base font-extrabold text-slate-900">14 PLTP</div>
                <div class="text-[10px] text-slate-400 font-medium">Unit Komersial</div>
              </div>
            </div>
          </div>

          <!-- Card 3: Video / PLTP Photo Card with Play Button (Matching Video Projects card) -->
          <div
            class="snap-start relative w-[290px] sm:w-[320px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] overflow-hidden shadow-2xl border border-white/80 bg-cover bg-center flex flex-col justify-between p-4"
            style="background-image: url('/images/pltp/pltp-dieng.jpg');"
          >
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/30 pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between">
              <span class="px-3 py-1 rounded-full bg-white/95 backdrop-blur-md text-[10px] font-extrabold text-slate-900 uppercase tracking-wider shadow-sm">
                VIDEO PROJECTS
              </span>
              <button
                type="button"
                class="w-8 h-8 rounded-full bg-white/95 backdrop-blur-md flex items-center justify-center text-slate-900 shadow-md hover:scale-105 transition-transform cursor-pointer"
                aria-label="Play video"
              >
                <svg class="w-3.5 h-3.5 fill-current ml-0.5" viewBox="0 0 24 24">
                  <path d="M8 5v14l11-7z" />
                </svg>
              </button>
            </div>

            <div class="relative z-10 bg-white/95 backdrop-blur-md rounded-2xl p-3 shadow-lg border border-white/60">
              <div class="text-xs font-bold text-slate-900">14+ Proyek PLTP</div>
              <div class="text-[10px] text-slate-500 font-medium">Video Production &middot; Visual Storytelling</div>
            </div>
          </div>

          <!-- Card 4: Social / Organization Profile Card (Matching Sinergy News social card) -->
          <div
            class="snap-start w-[290px] sm:w-[320px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] bg-white text-slate-900 shadow-2xl border border-white/80 p-5 flex flex-col justify-between"
          >
            <div class="flex items-start gap-3">
              <div class="w-10 h-10 rounded-full bg-geonusa-primary/10 border border-geonusa-border p-1 shrink-0 flex items-center justify-center">
                <img src="/logo-icon.png" alt="GEONUSA" class="w-7 h-7 object-contain" />
              </div>
              <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1">
                  <span class="text-xs font-bold text-slate-900 truncate">GEONUSA Media</span>
                  <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                </div>
                <div class="text-[10px] text-slate-400">@geonusa.id</div>
              </div>
              <div class="flex items-center gap-2 text-right text-[10px] font-bold text-slate-700">
                <div><div>3,456</div><div class="text-[8px] text-slate-400 font-normal">posts</div></div>
                <div><div>21.8K</div><div class="text-[8px] text-slate-400 font-normal">followers</div></div>
                <div><div>189</div><div class="text-[8px] text-slate-400 font-normal">following</div></div>
              </div>
            </div>

            <div class="text-[11px] text-slate-600 leading-tight space-y-1 my-auto">
              <div class="font-bold text-slate-800">Media Energi, Bisnis &amp; Kebijakan Publik Indonesia.</div>
              <div>Independen &amp; Terpercaya.</div>
              <div>Berita Terbaru Sektor Energi, Geothermal &amp; Renewables.</div>
              <div class="text-geonusa-teal font-medium">#GeonusaAtlas #GeothermalIndonesia</div>
            </div>

            <div class="bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-1.5 flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              <div class="text-[10px]">
                <span class="font-bold text-slate-900">SINERGY NEWS</span>
                <span class="text-slate-400 mx-1">&middot;</span>
                <span class="text-slate-500">Media &middot; Editorial &middot; Digital</span>
              </div>
            </div>
          </div>

          <!-- Card 5: Website Projects / Atlas Card (Matching Website Projects card) -->
          <div
            class="snap-start w-[290px] sm:w-[320px] h-[290px] sm:h-[310px] shrink-0 rounded-[28px] bg-white text-slate-900 shadow-2xl border border-white/80 p-6 flex flex-col justify-between"
          >
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E]"></span>
                <span class="text-xs font-extrabold tracking-wider text-slate-800 uppercase">WEBSITE PROJECTS</span>
              </div>
              <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
            </div>

            <div class="my-auto py-1">
              <div class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-none">
                20+
              </div>
              <div class="text-xs font-semibold text-slate-500 mt-2">
                Website telah dikerjakan &amp; terpetakan
              </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
              <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-[10px] font-bold text-slate-700">
                Web Development
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-[10px] font-bold text-slate-700">
                UI/UX
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-[#82B82E]/15 text-[10px] font-bold text-geonusa-primary">
                WebGIS
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 2: Geothermal Atlas & PLTP Distribution Map -->
    <section id="peta-persebaran" class="py-16 bg-white border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
          <div>
            <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-geonusa-primary uppercase tracking-wider mb-2">
              <span class="w-2 h-2 rounded-full bg-geonusa-accent animate-pulse"></span>
              Modul Inti Geospasial &middot; Live WebGIS Atlas
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-geonusa-text tracking-tight">Geothermal Atlas & Persebaran PLTP Indonesia</h2>
            <p class="text-sm text-geonusa-muted mt-1 max-w-2xl">
              Peta interaktif 14 PLTP komersial terverifikasi (2.215 MW) dan Wilayah Kerja Panas Bumi (WKP) di seluruh kepulauan Nusantara berbasis PostGIS dan standar kartografi nasional.
            </p>
          </div>

          <div class="flex items-center gap-3">
            <Link href="/atlas">
              <GNButton variant="accent" size="md" class="gap-1.5 shrink-0 shadow-md hover:shadow-lg font-bold">
                <span>Buka Geothermal Atlas Penuh</span>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </GNButton>
            </Link>
          </div>
        </div>

        <!-- Filter Wilayah / Kepulauan Pills -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
          <span class="text-xs font-semibold text-geonusa-muted mr-1">Filter Kepulauan:</span>
          <button
            type="button"
            @click="filterRegion('all')"
            :class="[
              'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all',
              selectedRegion === 'all'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'bg-white text-geonusa-muted hover:bg-geonusa-bg hover:text-geonusa-text border border-geonusa-border'
            ]"
          >
            Semua Kepulauan (14 PLTP &middot; 2.215 MW)
          </button>

          <button
            type="button"
            @click="filterRegion('Sumatera')"
            :class="[
              'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all',
              selectedRegion === 'Sumatera'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'bg-white text-geonusa-muted hover:bg-geonusa-bg hover:text-geonusa-text border border-geonusa-border'
            ]"
          >
            Sumatera (5 PLTP &middot; 830 MW)
          </button>

          <button
            type="button"
            @click="filterRegion('Jawa')"
            :class="[
              'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all',
              selectedRegion === 'Jawa'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'bg-white text-geonusa-muted hover:bg-geonusa-bg hover:text-geonusa-text border border-geonusa-border'
            ]"
          >
            Jawa (7 PLTP &middot; 1.255 MW)
          </button>

          <button
            type="button"
            @click="filterRegion('Bali & Nusa Tenggara')"
            :class="[
              'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all',
              selectedRegion === 'Bali & Nusa Tenggara'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'bg-white text-geonusa-muted hover:bg-geonusa-bg hover:text-geonusa-text border border-geonusa-border'
            ]"
          >
            Nusa Tenggara (1 PLTP &middot; 10 MW)
          </button>

          <button
            type="button"
            @click="filterRegion('Sulawesi')"
            :class="[
              'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all',
              selectedRegion === 'Sulawesi'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'bg-white text-geonusa-muted hover:bg-geonusa-bg hover:text-geonusa-text border border-geonusa-border'
            ]"
          >
            Sulawesi (1 PLTP &middot; 120 MW)
          </button>
        </div>

        <!-- MAIN INTERACTIVE ATLAS MAP CONTAINER -->
        <div class="relative w-full h-[580px] sm:h-[640px] rounded-2xl overflow-hidden border border-geonusa-border shadow-xl bg-[#0B2522]">
          <!-- MapLibre WebGL Canvas Container -->
          <div ref="homeMapContainer" class="absolute inset-0 w-full h-full"></div>

          <!-- Top-Left HUD: SRS & Intelligence Indicator -->
          <div class="absolute top-4 left-4 z-10 flex flex-col sm:flex-row items-start sm:items-center gap-2 pointer-events-none">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#0B2522]/90 backdrop-blur-md text-white text-xs border border-white/15 font-mono shadow-md pointer-events-auto">
              <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E] animate-pulse"></span>
              <span class="font-bold">SRS: EPSG:4326 (WGS 84)</span>
              <span class="text-white/30 hidden sm:inline">&middot;</span>
              <span class="text-white/80 hidden sm:inline">Indonesia Geothermal Atlas</span>
            </div>
            <span class="px-2.5 py-1 text-2xs font-mono font-bold text-[#82B82E] bg-[#0B2522]/85 rounded-lg border border-[#82B82E]/30 backdrop-blur-md shadow-xs pointer-events-auto">
              PostGIS Spatial Engine
            </span>
          </div>

          <!-- Top-Right: Basemap Switcher & Atlas Link -->
          <div class="absolute top-4 right-14 z-10 flex items-center gap-2">
            <!-- Basemap Switcher -->
            <div class="inline-flex p-1 bg-[#0B2522]/90 backdrop-blur-md rounded-xl border border-white/15 text-xs shadow-md">
              <button
                type="button"
                @click="switchHomeBasemap('atlas')"
                :class="[
                  'px-3 py-1 rounded-lg transition-all font-semibold text-2xs',
                  currentBasemap === 'atlas'
                    ? 'bg-[#82B82E] text-[#0B2522] font-bold shadow-xs'
                    : 'text-white/80 hover:text-white'
                ]"
              >
                Atlas RI
              </button>
              <button
                type="button"
                @click="switchHomeBasemap('topo')"
                :class="[
                  'px-3 py-1 rounded-lg transition-all font-semibold text-2xs',
                  currentBasemap === 'topo'
                    ? 'bg-[#82B82E] text-[#0B2522] font-bold shadow-xs'
                    : 'text-white/80 hover:text-white'
                ]"
              >
                Topografi
              </button>
              <button
                type="button"
                @click="switchHomeBasemap('satellite')"
                :class="[
                  'px-3 py-1 rounded-lg transition-all font-semibold text-2xs',
                  currentBasemap === 'satellite'
                    ? 'bg-[#82B82E] text-[#0B2522] font-bold shadow-xs'
                    : 'text-white/80 hover:text-white'
                ]"
              >
                Satelit
              </button>
            </div>

            <Link href="/atlas" class="hidden md:inline-flex">
              <GNButton variant="accent" size="sm" class="shadow-md flex items-center gap-1.5 text-xs font-bold hover:shadow-lg">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                Buka Atlas Penuh &rarr;
              </GNButton>
            </Link>
          </div>

          <!-- Bottom-Left HUD: Verified Status Legend -->
          <div class="absolute bottom-4 left-4 z-10 flex flex-wrap items-center gap-2.5 px-3.5 py-2 rounded-xl bg-[#0B2522]/90 backdrop-blur-md text-white text-2xs border border-white/15 font-mono shadow-md">
            <span class="flex items-center gap-1.5 font-bold text-[#82B82E]">
              ⚡ 14 PLTP Komersial (2.215 MW)
            </span>
            <span class="text-white/30">|</span>
            <span class="flex items-center gap-1.5 text-white/90">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              {{ stats.total_wkp || 14 }} WKP Terverifikasi
            </span>
            <span class="text-white/30 hidden sm:inline">|</span>
            <span class="text-white/70 hidden sm:inline">Klik pin PLTP atau poligon WKP untuk detail & foto</span>
          </div>
        </div>

        <!-- QUICK SELECTOR CARDS FOR ALL 14 PLTPs -->
        <div id="pltp-quick-selector" class="mt-8">
          <div class="flex items-center justify-between mb-4">
            <div>
              <span class="text-xs font-bold text-geonusa-primary uppercase tracking-wider block">
                14 Pembangkit Listrik Tenaga Panas Bumi (PLTP) Indonesia
              </span>
              <span class="text-2xs text-geonusa-muted">Klik kartu pembangkit untuk mengarahkan kamera atlas secara langsung</span>
            </div>
            <span class="text-xs font-mono font-bold text-geonusa-primary bg-geonusa-accent/15 px-2.5 py-1 rounded-md border border-geonusa-accent/40">
              Total Kapasitas: 2.215 MW
            </span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3">
            <button
              v-for="p in pltpList"
              :key="p.id"
              type="button"
              @click="selectPltpFromCard(p)"
              :class="[
                'group rounded-xl border text-left transition-all overflow-hidden flex flex-col',
                activePltp?.id === p.id
                  ? 'border-geonusa-accent ring-2 ring-geonusa-accent shadow-md bg-geonusa-accent/5'
                  : 'border-geonusa-border bg-white hover:border-geonusa-accent/60 hover:shadow-sm'
              ]"
            >
              <div class="relative w-full h-20 bg-geonusa-primary overflow-hidden">
                <img :src="p.image" :alt="p.name" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" />
                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent"></div>
                <div class="absolute top-1.5 left-1.5">
                  <span class="text-[9px] font-bold text-white/90 bg-black/60 px-1.5 py-0.5 rounded font-mono backdrop-blur-xs">
                    {{ p.region.split(' ')[0] }}
                  </span>
                </div>
                <div class="absolute bottom-1 right-1.5">
                  <span class="text-[10px] font-bold text-geonusa-accent font-mono bg-geonusa-primary/95 px-1.5 py-0.5 rounded border border-geonusa-accent/40 shadow-xs">
                    ⚡ {{ p.capacityText }}
                  </span>
                </div>
              </div>
              <div class="p-2 flex-1 flex flex-col justify-between">
                <p class="font-bold text-xs text-geonusa-text truncate leading-tight group-hover:text-geonusa-teal" :title="p.name">{{ p.name.replace('PLTP ', '') }}</p>
                <p class="text-[10px] text-geonusa-muted truncate mt-0.5">{{ p.location.split(',')[0] }}</p>
              </div>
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
            class="flex flex-col justify-between overflow-hidden group border border-geonusa-border"
          >
            <div>
              <!-- Authentic Photography Header -->
              <div v-if="wkp.image_url" class="relative h-44 w-full overflow-hidden bg-geonusa-primary -mx-5 -mt-5 mb-4 border-b border-geonusa-border">
                <img :src="wkp.image_url" :alt="wkp.name" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" />
                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent"></div>
                <div class="absolute top-3 left-3 z-10">
                  <GNBadge :status="wkp.development_status" />
                </div>
                <div class="absolute top-3 right-3 z-10">
                  <span class="text-2xs font-mono font-bold text-white bg-black/70 px-2 py-0.5 rounded backdrop-blur-xs border border-white/20">{{ wkp.code || 'WKP-' + wkp.id }}</span>
                </div>
                <div class="absolute bottom-2.5 left-3 right-3 z-10 text-white">
                  <p v-if="wkp.power_plant_name" class="text-xs font-bold text-white drop-shadow truncate">⚡ {{ wkp.power_plant_name }}</p>
                  <p v-if="wkp.installed_capacity_mw" class="text-[11px] text-geonusa-accent font-mono font-semibold">Kapasitas: {{ wkp.installed_capacity_mw }} MW</p>
                </div>
              </div>

              <div v-else class="flex items-center justify-between mb-3">
                <GNBadge :status="wkp.development_status" />
                <span class="text-2xs font-mono text-geonusa-muted">{{ wkp.code || 'WKP-' + wkp.id }}</span>
              </div>

              <h3 class="text-lg font-bold text-geonusa-text mb-1 group-hover:text-geonusa-teal transition-colors">{{ wkp.name }}</h3>
              <p class="text-xs text-geonusa-muted mb-4 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                </svg>
                {{ wkp.province }} {{ wkp.regency ? '· ' + wkp.regency : '' }}
              </p>

              <div class="grid grid-cols-2 gap-3 py-3 border-y border-geonusa-border text-xs mb-4">
                <div>
                  <span class="text-2xs text-geonusa-muted block">Estimasi Potensi</span>
                  <span class="font-semibold text-geonusa-text font-mono">{{ wkp.estimated_potential_mwe ? wkp.estimated_potential_mwe + ' MWe' : '—' }}</span>
                </div>
                <div>
                  <span class="text-2xs text-geonusa-muted block">Luas Wilayah</span>
                  <span class="font-semibold text-geonusa-text font-mono">{{ wkp.area_km2 ? wkp.area_km2 + ' km²' : '—' }}</span>
                </div>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2">
              <span class="text-2xs text-geonusa-muted truncate max-w-[150px]">
                {{ wkp.developer?.name || 'Developer Terdaftar' }}
              </span>
              <Link :href="'/wkp/' + wkp.slug" class="text-xs font-bold text-geonusa-primary hover:text-geonusa-accent flex items-center gap-1 transition-colors">
                <span>Buka Profil</span>
                <span>&rarr;</span>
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
    <section id="profil" class="py-16 bg-white border-b border-gn-border">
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

