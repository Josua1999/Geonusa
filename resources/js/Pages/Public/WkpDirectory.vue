<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  wkps: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  allGeojson?: any
  filters: {
    q: string
    island: string
    province: string
    status: string
    developer: string
    sort: string
  }
  options: {
    islands: string[]
    provinces: string[]
    developers: { id: number; name: string }[]
    statuses: { value: string; label: string }[]
  }
  totalCount: number
}>()

const search = ref(props.filters.q)
const island = ref(props.filters.island)
const province = ref(props.filters.province)
const status = ref(props.filters.status)
const developer = ref(props.filters.developer)
const sort = ref(props.filters.sort)
const viewMode = ref<'grid' | 'table' | 'map'>('grid')

// Interactive Map Mode State
const mapContainer = ref<HTMLDivElement | null>(null)
let dirMap: maplibregl.Map | null = null
let dirHoverPopup: maplibregl.Popup | null = null
const activeMapWkp = ref<any | null>(null)

const applyFilters = () => {
  router.get(
    '/wkp',
    {
      q: search.value || undefined,
      island: island.value || undefined,
      province: province.value || undefined,
      status: status.value || undefined,
      developer: developer.value || undefined,
      sort: sort.value || undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

const resetFilters = () => {
  search.value = ''
  island.value = ''
  province.value = ''
  status.value = ''
  developer.value = ''
  sort.value = 'name_asc'
  applyFilters()
}

// Debounced search
let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(() => {
    applyFilters()
  }, 350)
})

watch([island, province, status, developer, sort], () => {
  applyFilters()
})

// Initialize Directory Map when Map View is selected
const initDirectoryMap = async () => {
  await nextTick()
  if (!mapContainer.value) return

  if (dirMap) {
    dirMap.resize()
    return
  }

  const mapStyle = {
    version: 8,
    glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
    sources: {
      'indonesia-land': {
        type: 'geojson',
        data: '/data/indonesia-border.geojson',
      },
      'indonesia-cities': {
        type: 'geojson',
        data: '/data/indonesia-cities.geojson',
      },
      'indonesia-regions': {
        type: 'geojson',
        data: '/data/indonesia-regions.geojson',
      },
      'wkp-geojson': {
        type: 'geojson',
        data: props.allGeojson || { type: 'FeatureCollection', features: [] },
      },
    },
    layers: [
      {
        id: 'ocean-background',
        type: 'background',
        paint: { 'background-color': '#dceef5' },
      },
      {
        id: 'indonesia-shadow',
        type: 'line',
        source: 'indonesia-land',
        paint: {
          'line-color': '#b4d7e6',
          'line-width': 4.0,
          'line-opacity': 0.6,
        },
      },
      {
        id: 'indonesia-land-fill',
        type: 'fill',
        source: 'indonesia-land',
        paint: {
          'fill-color': '#ffffff',
          'fill-opacity': 0.98,
        },
      },
      {
        id: 'indonesia-coastline',
        type: 'line',
        source: 'indonesia-land',
        paint: {
          'line-color': '#8ea89a',
          'line-width': 0.9,
          'line-opacity': 0.85,
        },
      },
      {
        id: 'country-title',
        type: 'symbol',
        source: 'indonesia-regions',
        filter: ['==', ['get', 'type'], 'country'],
        layout: {
          'text-field': ['get', 'name'],
          'text-font': ['Open Sans Bold'],
          'text-size': 20,
          'text-letter-spacing': 0.35,
          'text-anchor': 'center',
        },
        paint: {
          'text-color': '#47697b',
          'text-opacity': 0.55,
        },
      },
      {
        id: 'island-regions-label',
        type: 'symbol',
        source: 'indonesia-regions',
        filter: ['==', ['get', 'type'], 'region'],
        layout: {
          'text-field': ['get', 'name'],
          'text-font': ['Open Sans Semibold'],
          'text-size': 11,
          'text-letter-spacing': 0.2,
          'text-anchor': 'center',
        },
        paint: {
          'text-color': '#698377',
          'text-halo-color': '#ffffff',
          'text-halo-width': 1.5,
          'text-opacity': 0.75,
        },
      },
      {
        id: 'wkp-polygons-fill',
        type: 'fill',
        source: 'wkp-geojson',
        filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
        paint: {
          'fill-color': '#10b981',
          'fill-opacity': 0.35,
        },
      },
      {
        id: 'wkp-polygons-line',
        type: 'line',
        source: 'wkp-geojson',
        filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
        paint: {
          'line-color': '#047857',
          'line-width': 2.2,
        },
      },
      {
        id: 'wkp-polygon-highlight',
        type: 'line',
        source: 'wkp-geojson',
        filter: ['all', ['==', ['get', 'feature_type'], 'wkp_polygon'], ['==', ['get', 'id'], -999]],
        paint: {
          'line-color': '#11D876',
          'line-width': 4.0,
          'line-opacity': 0.95,
        },
      },
      {
        id: 'wkp-points-circle',
        type: 'circle',
        source: 'wkp-geojson',
        filter: ['==', ['get', 'feature_type'], 'wkp_point'],
        paint: {
          'circle-color': ['coalesce', ['get', 'color'], '#004D31'],
          'circle-radius': 5.5,
          'circle-stroke-width': 1.8,
          'circle-stroke-color': '#ffffff',
        },
      },
      {
        id: 'cities-circle',
        type: 'circle',
        source: 'indonesia-cities',
        paint: {
          'circle-color': '#334155',
          'circle-radius': [
            'case',
            ['==', ['get', 'rank'], 1], 3.2,
            2.2,
          ],
          'circle-stroke-width': 1.0,
          'circle-stroke-color': '#ffffff',
        },
      },
      {
        id: 'cities-label',
        type: 'symbol',
        source: 'indonesia-cities',
        layout: {
          'text-field': ['get', 'name'],
          'text-font': ['Open Sans Semibold'],
          'text-size': [
            'case',
            ['==', ['get', 'rank'], 1], 12,
            10.5,
          ],
          'text-anchor': 'left',
          'text-offset': [0.5, 0],
        },
        paint: {
          'text-color': '#1e293b',
          'text-halo-color': '#ffffff',
          'text-halo-width': 2.0,
        },
      },
      {
        id: 'wkp-labels',
        type: 'symbol',
        source: 'wkp-geojson',
        filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
        minzoom: 6.5,
        layout: {
          'text-field': ['get', 'name'],
          'text-font': ['Open Sans Semibold'],
          'text-size': 11,
          'text-anchor': 'center',
        },
        paint: {
          'text-color': '#0B1712',
          'text-halo-color': '#ffffff',
          'text-halo-width': 1.5,
        },
      },
    ],
  }

  dirMap = new maplibregl.Map({
    container: mapContainer.value,
    style: mapStyle as any,
    center: [118.0, -2.5],
    zoom: 4.8,
    minZoom: 4.5,
    maxBounds: [[94.0, -11.5], [141.5, 6.0]],
    attributionControl: false,
  })

  dirMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right')
  dirHoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 })

  dirMap.on('mousemove', (e) => {
    if (!dirMap || !dirHoverPopup) return
    const features = dirMap.queryRenderedFeatures(e.point, {
      layers: ['wkp-polygons-fill', 'wkp-points-circle'],
    })

    if (features && features.length > 0) {
      dirMap.getCanvas().style.cursor = 'pointer'
      const p = features[0].properties
      const html = `
        <div class="p-1.5 text-xs">
          <div class="font-bold text-gn-text">${p.name}</div>
          <div class="text-2xs text-gn-text-secondary">${p.province || ''} &middot; ${p.development_status_label || ''}</div>
          ${p.proven_potential_mwe ? `<div class="text-2xs font-semibold text-[#004D31] mt-0.5">Potensi: ${p.proven_potential_mwe} MWe</div>` : ''}
        </div>
      `
      dirHoverPopup.setLngLat(e.lngLat).setHTML(html).addTo(dirMap)
    } else {
      dirMap.getCanvas().style.cursor = ''
      dirHoverPopup.remove()
    }
  })

  dirMap.on('click', (e) => {
    if (!dirMap) return
    const features = dirMap.queryRenderedFeatures(e.point, {
      layers: ['wkp-polygons-fill', 'wkp-points-circle'],
    })
    if (features && features.length > 0) {
      const p = features[0].properties
      selectWkpOnMap(p)
    }
  })
}

// Select WKP from card or map click
const selectWkpOnMap = (wkpProps: any) => {
  activeMapWkp.value = wkpProps
  if (!dirMap) return

  if (dirMap.getLayer('wkp-polygon-highlight')) {
    dirMap.setFilter('wkp-polygon-highlight', [
      'all',
      ['==', ['get', 'feature_type'], 'wkp_polygon'],
      ['==', ['get', 'id'], wkpProps.id || -999],
    ])
  }

  let bbox = wkpProps.bbox
  if (typeof bbox === 'string') {
    try { bbox = JSON.parse(bbox) } catch (e) {}
  }

  if (Array.isArray(bbox) && bbox.length === 4) {
    dirMap.fitBounds(bbox as [number, number, number, number], {
      padding: 60,
      maxZoom: 11.5,
      duration: 1000,
    })
  } else if (wkpProps.longitude && wkpProps.latitude) {
    dirMap.flyTo({
      center: [Number(wkpProps.longitude), Number(wkpProps.latitude)],
      zoom: 9.5,
      essential: true,
    })
  }
}

watch(viewMode, (newVal) => {
  if (newVal === 'map') {
    initDirectoryMap()
  }
})

onMounted(() => {
  if (viewMode.value === 'map') {
    initDirectoryMap()
  }
})

onUnmounted(() => {
  dirMap?.remove()
  dirMap = null
})
</script>

<template>
  <Head title="Direktori WKP — Wilayah Kerja Panas Bumi Indonesia" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Page Header -->
      <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
          <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
            Database Konsesi Nasional
          </span>
          <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
            Direktori Wilayah Kerja Panas Bumi (WKP)
          </h1>
          <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
            Eksplorasi seluruh wilayah konsesi panas bumi yang tercatat resmi di Indonesia. Dilengkapi data geologis, status operasional, serta pelaku usaha.
          </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
          <Link href="/atlas">
            <GNButton variant="secondary" size="md" class="gap-1.5 font-semibold">
              <svg class="w-4 h-4 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
              </svg>
              Buka Peta Atlas
            </GNButton>
          </Link>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="p-5 bg-white border border-gn-border rounded-2xl shadow-xs mb-8 space-y-4">
        <!-- Top Search Row -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <div class="relative flex-1">
            <input
              v-model="search"
              type="text"
              placeholder="Cari nama WKP, kode lelang, kabupaten..."
              class="w-full text-sm rounded-lg border border-gn-border bg-gn-bg pl-9 pr-4 py-2 text-gn-text placeholder-gn-text-secondary focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            />
            <svg class="w-4 h-4 text-gn-text-secondary absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <!-- Sorting -->
          <select
            v-model="sort"
            class="text-xs rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text focus:outline-none"
          >
            <option value="name_asc">Nama (A - Z)</option>
            <option value="potential_desc">Potensi Teruji (Tertinggi)</option>
            <option value="area_desc">Luas Wilayah (Terluas)</option>
            <option value="newest">Paling Baru Ditambahkan</option>
          </select>

          <!-- View Switcher -->
          <div class="flex items-center rounded-lg border border-gn-border p-0.5 bg-gn-bg">
            <button
              @click="viewMode = 'grid'"
              class="p-1.5 rounded-md text-xs font-medium transition-colors"
              :class="viewMode === 'grid' ? 'bg-white text-gn-text shadow-2xs font-semibold' : 'text-gn-text-secondary'"
              title="Tampilan Grid"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
            </button>
            <button
              @click="viewMode = 'table'"
              class="p-1.5 rounded-md text-xs font-medium transition-colors"
              :class="viewMode === 'table' ? 'bg-white text-gn-text shadow-2xs font-semibold' : 'text-gn-text-secondary'"
              title="Tampilan Tabel"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
              </svg>
            </button>
            <button
              @click="viewMode = 'map'"
              class="p-1.5 rounded-md text-xs font-medium transition-colors flex items-center gap-1"
              :class="viewMode === 'map' ? 'bg-white text-gn-deep-forest shadow-2xs font-bold' : 'text-gn-text-secondary'"
              title="Tampilan Peta Interaktif"
            >
              <svg class="w-4 h-4 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
              </svg>
              <span class="text-2xs uppercase font-mono tracking-wider">Peta</span>
            </button>
          </div>
        </div>

        <!-- Secondary Filters Row -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-gn-border text-xs">
          <div>
            <label class="block text-2xs font-semibold text-gn-text-secondary mb-1">PULAU</label>
            <select v-model="island" class="w-full text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text">
              <option value="">Semua Pulau</option>
              <option v-for="isl in options.islands" :key="isl" :value="isl">{{ isl }}</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-gn-text-secondary mb-1">PROVINSI</label>
            <select v-model="province" class="w-full text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text">
              <option value="">Semua Provinsi</option>
              <option v-for="prv in options.provinces" :key="prv" :value="prv">{{ prv }}</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-gn-text-secondary mb-1">STATUS PENGEMBANGAN</label>
            <select v-model="status" class="w-full text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text">
              <option value="">Semua Status</option>
              <option v-for="st in options.statuses" :key="st.value" :value="st.value">{{ st.label }}</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-gn-text-secondary mb-1">PENGEMBANG</label>
            <select v-model="developer" class="w-full text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text">
              <option value="">Semua Pengembang</option>
              <option v-for="dev in options.developers" :key="dev.id" :value="dev.id">{{ dev.name }}</option>
            </select>
          </div>
        </div>

        <!-- Filter Count & Reset -->
        <div class="flex items-center justify-between text-xs pt-1 text-gn-text-secondary">
          <span>Menampilkan <strong>{{ wkps.total }}</strong> dari total <strong>{{ totalCount }}</strong> Wilayah Kerja</span>
          <button
            v-if="search || island || province || status || developer"
            @click="resetFilters"
            class="text-xs text-gn-deep-forest font-semibold hover:underline"
          >
            Bersihkan Filter
          </button>
        </div>
      </div>

      <!-- Grid View -->
      <div v-if="viewMode === 'grid' && wkps.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <GNCard
          v-for="wkp in wkps.data"
          :key="wkp.id"
          hoverable
          class="flex flex-col justify-between"
        >
          <div>
            <!-- Header status & Code -->
            <div class="flex items-center justify-between mb-3">
              <GNBadge :status="wkp.development_status" />
              <span class="text-2xs font-mono text-gn-text-secondary px-2 py-0.5 rounded bg-gn-bg border border-gn-border">
                {{ wkp.code || 'WKP-' + wkp.id }}
              </span>
            </div>

            <!-- Title & Location -->
            <h3 class="text-lg font-bold text-gn-text mb-1 leading-snug">
              {{ wkp.name }}
            </h3>
            <p class="text-xs text-gn-text-secondary mb-4 flex items-center gap-1.5">
              <svg class="w-3.5 h-3.5 text-gn-deep-forest shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              </svg>
              {{ wkp.province }} {{ wkp.regency ? '· ' + wkp.regency : '' }}
            </p>

            <!-- Metrics bar -->
            <div class="grid grid-cols-2 gap-3 py-3 border-y border-gn-border text-xs mb-4">
              <div>
                <span class="text-2xs text-gn-text-secondary block">Potensi Teruji</span>
                <span class="font-bold text-gn-deep-forest">{{ wkp.proven_potential_mwe ? wkp.proven_potential_mwe + ' MWe' : '—' }}</span>
              </div>
              <div>
                <span class="text-2xs text-gn-text-secondary block">Luas Wilayah</span>
                <span class="font-bold text-gn-text">{{ wkp.area_km2 ? wkp.area_km2 + ' km²' : '—' }}</span>
              </div>
            </div>

            <!-- Entities summary tags -->
            <div class="flex items-center gap-3 text-2xs text-gn-text-secondary mb-4">
              <span v-if="wkp.fields_count" title="Geothermal Fields">📁 {{ wkp.fields_count }} Lapangan</span>
              <span v-if="wkp.power_plants_count" title="Power Plants">⚡ {{ wkp.power_plants_count }} PLTP</span>
              <span v-if="wkp.wells_count" title="Geothermal Wells">📍 {{ wkp.wells_count }} Sumur</span>
            </div>
          </div>

          <!-- Card Footer -->
          <div class="flex items-center justify-between pt-3 border-t border-gn-border">
            <span class="text-2xs text-gn-text-secondary truncate max-w-[150px]">
              {{ wkp.developer?.name || 'Developer Belum Tercatat' }}
            </span>
            <Link :href="'/wkp/' + wkp.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline inline-flex items-center gap-1">
              Buka Profil
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </Link>
          </div>
        </GNCard>
      </div>

      <!-- Table View -->
      <div v-else-if="viewMode === 'table' && wkps.data.length > 0" class="bg-white border border-gn-border rounded-xl shadow-xs overflow-x-auto">
        <table class="min-w-full divide-y divide-gn-border text-xs text-left">
          <thead class="bg-gn-bg text-gn-text-secondary uppercase text-2xs font-semibold">
            <tr>
              <th class="px-6 py-3.5">Nama WKP</th>
              <th class="px-6 py-3.5">Kode</th>
              <th class="px-6 py-3.5">Lokasi</th>
              <th class="px-6 py-3.5">Status</th>
              <th class="px-6 py-3.5 text-right">Potensi (MWe)</th>
              <th class="px-6 py-3.5 text-right">Luas (km²)</th>
              <th class="px-6 py-3.5">Pengembang</th>
              <th class="px-6 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gn-border">
            <tr v-for="wkp in wkps.data" :key="wkp.id" class="hover:bg-gn-bg/50 transition-colors">
              <td class="px-6 py-4 font-bold text-gn-text">{{ wkp.name }}</td>
              <td class="px-6 py-4 font-mono text-2xs text-gn-text-secondary">{{ wkp.code || '—' }}</td>
              <td class="px-6 py-4">{{ wkp.province }}</td>
              <td class="px-6 py-4">
                <GNBadge :status="wkp.development_status" />
              </td>
              <td class="px-6 py-4 text-right font-semibold text-gn-deep-forest">
                {{ wkp.proven_potential_mwe || '—' }}
              </td>
              <td class="px-6 py-4 text-right font-medium">
                {{ wkp.area_km2 || '—' }}
              </td>
              <td class="px-6 py-4 text-gn-text-secondary max-w-[180px] truncate">
                {{ wkp.developer?.name || '—' }}
              </td>
              <td class="px-6 py-4 text-right">
                <Link :href="'/wkp/' + wkp.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                  Detail →
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Map View (Split Directory + Synchronized MapLibre GIS Canvas) -->
      <div v-else-if="viewMode === 'map' && wkps.data.length > 0" class="flex flex-col lg:flex-row gap-6 items-start">
        <!-- Left: List of WKP Cards -->
        <div class="w-full lg:w-5/12 space-y-3.5 max-h-[720px] overflow-y-auto pr-1 scrollbar-thin">
          <div
            v-for="wkp in wkps.data"
            :key="wkp.id"
            class="p-4 rounded-xl border bg-white transition-all cursor-pointer"
            :class="activeMapWkp?.id === wkp.id ? 'border-gn-deep-forest ring-2 ring-gn-deep-forest/20 shadow-md' : 'border-gn-border hover:border-gn-text-secondary/50 shadow-xs'"
            @click="selectWkpOnMap(wkp)"
          >
            <div class="flex items-center justify-between mb-2">
              <GNBadge :status="wkp.development_status" />
              <span class="text-3xs font-mono px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border">
                {{ wkp.code || 'WKP-' + wkp.id }}
              </span>
            </div>

            <h4 class="text-sm font-bold text-gn-text mb-1">
              {{ wkp.name }}
            </h4>
            <p class="text-2xs text-gn-text-secondary mb-3">
              {{ wkp.province }} &middot; Kepulauan {{ wkp.island || 'Nusantara' }}
            </p>

            <div class="grid grid-cols-2 gap-2 text-2xs py-2 border-y border-gn-border mb-3">
              <div>
                <span class="text-3xs text-gn-text-secondary block">Potensi Teruji</span>
                <span class="font-bold text-gn-deep-forest">{{ wkp.proven_potential_mwe ? `${wkp.proven_potential_mwe} MWe` : '—' }}</span>
              </div>
              <div>
                <span class="text-3xs text-gn-text-secondary block">Luas Konsesi</span>
                <span class="font-medium text-gn-text">{{ wkp.area_km2 ? `${wkp.area_km2} km²` : '—' }}</span>
              </div>
            </div>

            <div class="flex items-center justify-between text-2xs pt-1">
              <button
                type="button"
                @click.stop="selectWkpOnMap(wkp)"
                class="font-semibold text-gn-deep-forest hover:underline flex items-center gap-1"
              >
                <svg class="w-3.5 h-3.5 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                Fokus Peta
              </button>
              <Link :href="'/wkp/' + wkp.slug" class="text-gn-text-secondary hover:text-gn-text font-medium flex items-center gap-0.5">
                Buka Profil →
              </Link>
            </div>
          </div>
        </div>

        <!-- Right: Map Canvas -->
        <div class="w-full lg:w-7/12 sticky top-24">
          <div class="relative w-full h-[640px] sm:h-[720px] rounded-2xl border border-gn-border overflow-hidden shadow-sm bg-white">
            <div ref="mapContainer" class="w-full h-full"></div>

            <!-- Active Selected WKP Pill Overlay -->
            <div
              v-if="activeMapWkp"
              class="absolute top-4 left-4 right-4 sm:right-auto sm:max-w-xs bg-white/95 backdrop-blur-md border border-gn-border rounded-xl p-3 shadow-md z-10 text-xs"
            >
              <div class="flex items-center justify-between gap-2 mb-1">
                <span class="font-bold text-gn-text truncate">{{ activeMapWkp.name }}</span>
                <button @click="activeMapWkp = null" class="text-gn-text-secondary hover:text-gn-text text-sm">&times;</button>
              </div>
              <p class="text-2xs text-gn-text-secondary mb-2">{{ activeMapWkp.province }} &middot; {{ activeMapWkp.development_status_label || activeMapWkp.development_status }}</p>
              <div class="flex items-center justify-between text-2xs pt-1 border-t border-gn-border">
                <span class="font-bold text-gn-deep-forest">{{ activeMapWkp.proven_potential_mwe ? `${activeMapWkp.proven_potential_mwe} MWe` : '' }}</span>
                <Link :href="'/wkp/' + (activeMapWkp.slug || '')" class="font-semibold text-gn-deep-forest hover:underline">
                  Lihat Detail Penuh →
                </Link>
              </div>
            </div>

            <!-- Indonesia Navigation Watermark -->
            <div class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm px-2.5 py-1 rounded-md border border-gn-border text-3xs font-mono text-gn-text-secondary z-10">
              GEONUSA GIS &middot; EPSG:4326 (WGS 84)
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <GNEmptyState
        v-else
        title="Tidak Ada WKP yang Cocok"
        description="Tidak ditemukan data Wilayah Kerja Panas Bumi yang memenuhi kriteria pencarian dan filter Anda saat ini."
        actionText="Reset Semua Filter"
        @click="resetFilters"
      />

      <!-- Pagination Links -->
      <div v-if="wkps.last_page > 1" class="mt-8 flex justify-center gap-1.5 text-xs">
        <Link
          v-for="link in wkps.links"
          :key="link.label"
          :href="link.url || '#'"
          v-html="link.label"
          class="px-3 py-2 rounded-lg border transition-colors"
          :class="[
            link.active
              ? 'bg-gn-deep-forest text-white border-gn-deep-forest font-bold'
              : link.url
              ? 'bg-white border-gn-border text-gn-text hover:bg-gn-bg'
              : 'bg-gray-100 border-gray-200 text-gray-400 pointer-events-none'
          ]"
        />
      </div>
    </div>
  </PublicLayout>
</template>
