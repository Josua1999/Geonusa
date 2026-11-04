<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, watch, nextTick } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'

const props = defineProps<{
  initialStats?: {
    total_wkp: number
    total_mwe: number
    provinces_count: number
  }
  initialGeojson?: any
}>()

const mapContainer = ref<HTMLDivElement | null>(null)
let map: maplibregl.Map | null = null
let resizeObserver: ResizeObserver | null = null

const loading = ref(false)
const error = ref<string | null>(null)
const selectedWkp = ref<any | null>(null)
const searchQuery = ref('')
const selectedIsland = ref('')
const selectedStatus = ref('')
const currentBasemap = ref<'topo' | 'satellite' | 'light' | 'dark' | 'osm'>('topo')

const activeLayers = ref({
  polygons: true,
  points: true,
  powerPlants: true,
})

const islands = [
  { name: 'Semua Pulau', value: '', center: [118.0, -2.5], zoom: 4.8 },
  { name: 'Sumatera', value: 'Sumatera', center: [101.5, 0.5], zoom: 6.0 },
  { name: 'Jawa', value: 'Jawa', center: [110.0, -7.2], zoom: 6.8 },
  { name: 'Sulawesi', value: 'Sulawesi', center: [121.5, -1.0], zoom: 6.2 },
  { name: 'Bali & Nusa Tenggara', value: 'Bali & Nusa Tenggara', center: [118.5, -8.6], zoom: 6.8 },
  { name: 'Maluku', value: 'Maluku', center: [128.5, -3.2], zoom: 6.5 },
]

const statuses = [
  { value: 'operation', label: 'Operation', color: '#004D31' },
  { value: 'construction', label: 'Construction', color: '#11D876' },
  { value: 'development', label: 'Development', color: '#21C284' },
  { value: 'exploration', label: 'Exploration', color: '#f59e0b' },
  { value: 'preliminary_survey', label: 'Preliminary Survey', color: '#3b82f6' },
]

// GeoJSON Raw Cache (populated directly from initialGeojson prop or fetched)
const geojsonData = ref<any>(
  props.initialGeojson || { type: 'FeatureCollection', features: [] }
)

const filteredFeatures = computed(() => {
  if (!geojsonData.value || !Array.isArray(geojsonData.value.features)) {
    return []
  }

  return geojsonData.value.features.filter((f: any) => {
    const p = f.properties
    if (!p) return false

    if (f.geometry?.type === 'Point' && p.feature_type === 'power_plant') {
      return activeLayers.value.powerPlants
    }

    if (p.feature_type === 'wkp_polygon' && !activeLayers.value.polygons) return false
    if (p.feature_type === 'wkp_point' && !activeLayers.value.points) return false

    if (selectedIsland.value && p.island !== selectedIsland.value) return false
    if (selectedStatus.value && p.development_status !== selectedStatus.value) return false

    if (searchQuery.value) {
      const q = searchQuery.value.toLowerCase().trim()
      const matchName = p.name?.toLowerCase().includes(q)
      const matchProv = p.province?.toLowerCase().includes(q)
      const matchCode = p.code?.toLowerCase().includes(q)
      if (!matchName && !matchProv && !matchCode) return false
    }

    return true
  })
})

const getBasemapStyle = (theme: 'topo' | 'satellite' | 'light' | 'dark' | 'osm') => {
  let tiles: string[] = []
  let attribution = '&copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, USGS, METI'
  let maxzoom = 18

  switch (theme) {
    case 'satellite':
      tiles = [
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
      ]
      attribution = '&copy; Esri, Maxar, Earthstar Geographics, CNES/Airbus DS, USGS'
      break
    case 'light':
      tiles = [
        'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
      ]
      attribution = '&copy; Esri, HERE, Garmin, &copy; OpenStreetMap contributors'
      break
    case 'dark':
      tiles = [
        'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
      ]
      attribution = '&copy; Esri, HERE, Garmin, &copy; OpenStreetMap contributors'
      break
    case 'osm':
      tiles = ['https://tile.openstreetmap.org/{z}/{x}/{y}.png']
      attribution = '&copy; OpenStreetMap contributors'
      maxzoom = 19
      break
    case 'topo':
    default:
      tiles = [
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
      ]
      attribution = '&copy; Esri, DeLorme, NAVTEQ, TomTom, Intermap, USGS'
      break
  }

  return {
    version: 8,
    sources: {
      'base-tiles': {
        type: 'raster',
        tiles,
        tileSize: 256,
        attribution,
      },
    },
    layers: [
      {
        id: 'base-tiles-layer',
        type: 'raster',
        source: 'base-tiles',
        minzoom: 0,
        maxzoom,
      },
    ],
  }
}

const switchBasemap = (theme: 'topo' | 'satellite' | 'light' | 'dark' | 'osm') => {
  currentBasemap.value = theme
  if (!map) return

  const style = getBasemapStyle(theme) as any
  map.setStyle(style)

  map.once('style.load', () => {
    addWkpLayers()
    updateMapSource()
  })
}

const fetchGeoJson = async () => {
  loading.value = true
  error.value = null
  try {
    const res = await fetch('/api/v1/atlas/wkp')
    if (!res.ok) throw new Error('Gagal memuat data spasial WKP')
    const data = await res.json()
    geojsonData.value = data
    updateMapSource()
  } catch (err: any) {
    error.value = err.message || 'Terjadi kesalahan memuat data peta'
  } finally {
    loading.value = false
  }
}

const updateMapSource = () => {
  if (!map) return
  const source = map.getSource('wkp-data') as maplibregl.GeoJSONSource
  if (source) {
    source.setData({
      type: 'FeatureCollection',
      features: filteredFeatures.value,
    })
  }
}

const addWkpLayers = () => {
  if (!map) return

  // Source
  if (!map.getSource('wkp-data')) {
    map.addSource('wkp-data', {
      type: 'geojson',
      data: {
        type: 'FeatureCollection',
        features: filteredFeatures.value,
      },
    })
  }

  // 1. Polygon Fill Layer
  if (!map.getLayer('wkp-polygons-fill')) {
    map.addLayer({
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

  // 2. Polygon Outline Layer
  if (!map.getLayer('wkp-polygons-line')) {
    map.addLayer({
      id: 'wkp-polygons-line',
      type: 'line',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      paint: {
        'line-color': ['coalesce', ['get', 'color'], '#004D31'],
        'line-width': 2.5,
      },
    })
  }

  // 3. WKP Center Point Circle Pins
  if (!map.getLayer('wkp-points-circle')) {
    map.addLayer({
      id: 'wkp-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_point'],
      paint: {
        'circle-color': ['coalesce', ['get', 'color'], '#004D31'],
        'circle-radius': 7,
        'circle-stroke-width': 2.5,
        'circle-stroke-color': '#ffffff',
      },
    })
  }

  // 4. Power Plant Icon Pins
  if (!map.getLayer('pltp-points-circle')) {
    map.addLayer({
      id: 'pltp-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'power_plant'],
      paint: {
        'circle-color': '#11D876',
        'circle-radius': 5.5,
        'circle-stroke-width': 2,
        'circle-stroke-color': '#0B1712',
      },
    })
  }
}

watch([selectedIsland, selectedStatus, searchQuery, activeLayers], () => {
  updateMapSource()

  // Fly to island if changed
  if (selectedIsland.value) {
    const found = islands.find(i => i.value === selectedIsland.value)
    if (found && map) {
      map.flyTo({
        center: found.center as [number, number],
        zoom: found.zoom,
        essential: true,
      })
    }
  }
}, { deep: true })

const resetMap = () => {
  selectedIsland.value = ''
  selectedStatus.value = ''
  searchQuery.value = ''
  selectedWkp.value = null

  if (map) {
    map.flyTo({
      center: [118.0, -2.5],
      zoom: 4.8,
      pitch: 0,
      bearing: 0,
      essential: true,
    })
  }
}

const selectFeature = (properties: any, geometry?: any) => {
  selectedWkp.value = properties

  if (map && properties) {
    let targetLng: number | null = null
    let targetLat: number | null = null

    if (geometry && geometry.type === 'Point') {
      targetLng = geometry.coordinates[0]
      targetLat = geometry.coordinates[1]
    } else if (geometry && geometry.type === 'Polygon') {
      const coords = geometry.coordinates[0]
      let sumLng = 0
      let sumLat = 0
      for (const pt of coords) {
        sumLng += pt[0]
        sumLat += pt[1]
      }
      targetLng = sumLng / coords.length
      targetLat = sumLat / coords.length
    }

    if (targetLng !== null && targetLat !== null) {
      map.flyTo({
        center: [targetLng, targetLat],
        zoom: 9.8,
        essential: true,
      })
    }
  }
}

onMounted(async () => {
  await nextTick()
  if (!mapContainer.value) return

  const initialStyle = getBasemapStyle(currentBasemap.value) as any

  map = new maplibregl.Map({
    container: mapContainer.value,
    style: initialStyle,
    center: [118.0, -2.5],
    zoom: 4.8,
    minZoom: 3,
    maxZoom: 18,
  })

  map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

  // Responsive canvas resize listener
  resizeObserver = new ResizeObserver(() => {
    map?.resize()
  })
  resizeObserver.observe(mapContainer.value)

  map.on('load', () => {
    map?.resize()
    setTimeout(() => map?.resize(), 200)

    addWkpLayers()

    // Hover popup
    const popup = new maplibregl.Popup({
      closeButton: false,
      closeOnClick: false,
      offset: 14,
    })

    const onMouseEnter = (e: any) => {
      if (!map) return
      map.getCanvas().style.cursor = 'pointer'
      const feature = e.features[0]
      const props = feature.properties
      const coords = e.lngLat

      let html = `<div class="p-1 text-xs">
        <p class="font-bold text-gn-text">${props.name}</p>
        <p class="text-2xs text-gn-text-secondary">${props.province || ''}</p>
        ${props.proven_potential_mwe ? `<p class="text-2xs font-semibold text-gn-deep-forest mt-1">Potensi: ${props.proven_potential_mwe} MWe</p>` : ''}
        ${props.installed_capacity_mw ? `<p class="text-2xs font-semibold text-gn-deep-forest mt-1">Kapasitas: ${props.installed_capacity_mw} MW</p>` : ''}
      </div>`

      popup.setLngLat(coords).setHTML(html).addTo(map)
    }

    const onMouseLeave = () => {
      if (!map) return
      map.getCanvas().style.cursor = ''
      popup.remove()
    }

    map.on('mouseenter', 'wkp-polygons-fill', onMouseEnter)
    map.on('mouseleave', 'wkp-polygons-fill', onMouseLeave)
    map.on('mouseenter', 'wkp-points-circle', onMouseEnter)
    map.on('mouseleave', 'wkp-points-circle', onMouseLeave)
    map.on('mouseenter', 'pltp-points-circle', onMouseEnter)
    map.on('mouseleave', 'pltp-points-circle', onMouseLeave)

    // Click to select
    map.on('click', 'wkp-polygons-fill', (e: any) => {
      if (e.features && e.features[0]) {
        selectFeature(e.features[0].properties, e.features[0].geometry)
      }
    })

    map.on('click', 'wkp-points-circle', (e: any) => {
      if (e.features && e.features[0]) {
        selectFeature(e.features[0].properties, e.features[0].geometry)
      }
    })

    map.on('click', 'pltp-points-circle', (e: any) => {
      if (e.features && e.features[0]) {
        selectFeature(e.features[0].properties, e.features[0].geometry)
      }
    })

    // If initialGeojson wasn't passed, fetch from endpoint
    if (!props.initialGeojson || props.initialGeojson.features.length === 0) {
      fetchGeoJson()
    } else {
      updateMapSource()
    }
  })
})

onUnmounted(() => {
  if (resizeObserver && mapContainer.value) {
    resizeObserver.unobserve(mapContainer.value)
    resizeObserver.disconnect()
  }
  map?.remove()
})
</script>

<template>
  <Head title="Geothermal Atlas Indonesia — Peta Interaktif WKP" />

  <PublicLayout>
    <!-- Atlas Container (Map-centric full-screen layout) -->
    <div class="relative w-full h-[calc(100vh-4rem)] flex flex-col overflow-hidden bg-gn-forest text-gn-text">
      <!-- Top Atlas Toolbar -->
      <div class="h-14 bg-white border-b border-gn-border px-4 flex items-center justify-between z-20 shrink-0">
        <!-- Search bar -->
        <div class="flex items-center gap-3 flex-1 max-w-md">
          <div class="relative w-full">
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Cari nama WKP, provinsi, kode lelang..."
              class="w-full text-xs rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-1.5 text-gn-text placeholder-gn-text-secondary focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            />
            <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>
        </div>

        <!-- Filter Dropdowns & Controls -->
        <div class="flex items-center gap-2">
          <!-- Island filter -->
          <select
            v-model="selectedIsland"
            class="hidden sm:block text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text focus:outline-none"
          >
            <option v-for="isl in islands" :key="isl.name" :value="isl.value">{{ isl.name }}</option>
          </select>

          <!-- Status filter -->
          <select
            v-model="selectedStatus"
            class="hidden md:block text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text focus:outline-none"
          >
            <option value="">Semua Status WKP</option>
            <option v-for="st in statuses" :key="st.value" :value="st.value">{{ st.label }}</option>
          </select>

          <!-- Basemap Switcher -->
          <div class="hidden lg:flex items-center rounded-lg border border-gn-border p-0.5 bg-gn-bg text-2xs font-semibold">
            <button
              @click="switchBasemap('topo')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'topo' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Peta Topografi & Kontur ESDM"
            >
              Topografi
            </button>
            <button
              @click="switchBasemap('satellite')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'satellite' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Citra Satelit Resolusi Tinggi"
            >
              Satelit
            </button>
            <button
              @click="switchBasemap('light')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'light' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Peta Terang Minimalis"
            >
              Light
            </button>
            <button
              @click="switchBasemap('dark')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'dark' ? 'bg-gn-forest text-white shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Mode Gelap Analitik"
            >
              Dark
            </button>
            <button
              @click="switchBasemap('osm')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'osm' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="OpenStreetMap Standar"
            >
              OSM
            </button>
          </div>

          <!-- Reset Zoom Button -->
          <button
            @click="resetMap"
            class="px-2.5 py-1.5 text-xs font-medium rounded-lg border border-gn-border bg-white text-gn-text hover:bg-gn-bg flex items-center gap-1.5"
            title="Reset Peta ke Tampilan Nasional"
          >
            <svg class="w-3.5 h-3.5 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span class="hidden sm:inline">Reset Zoom</span>
          </button>
        </div>
      </div>

      <!-- Main Map Canvas & Overlays (Pinned with absolute inset-0) -->
      <div class="relative flex-1 w-full min-h-0 overflow-hidden bg-[#0a1410]">
        <!-- Map Canvas Container -->
        <div ref="mapContainer" class="absolute inset-0 w-full h-full"></div>

        <!-- Loading Spinner Overlay -->
        <div v-if="loading" class="absolute inset-0 bg-white/70 backdrop-blur-xs flex items-center justify-center z-30">
          <div class="flex items-center gap-3 px-4 py-2 rounded-xl bg-white border border-gn-border shadow-gn">
            <svg class="animate-spin w-5 h-5 text-gn-deep-forest" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="text-xs font-semibold text-gn-text">Memuat Data Spasial WKP...</span>
          </div>
        </div>

        <!-- Error State -->
        <div v-if="error" class="absolute top-4 left-4 z-30 bg-red-50 border border-red-200 text-red-800 text-xs px-4 py-2.5 rounded-xl shadow-gn flex items-center gap-2">
          <span>{{ error }}</span>
          <button @click="fetchGeoJson" class="font-bold underline ml-2">Coba Lagi</button>
        </div>

        <!-- Left Floating Layer Control & Legend -->
        <div class="absolute bottom-6 left-6 z-20 flex flex-col gap-2 max-w-xs">
          <!-- Layer Toggles -->
          <div class="bg-white/95 backdrop-blur-md border border-gn-border rounded-xl p-3 shadow-gn text-xs space-y-2">
            <span class="text-2xs font-bold text-gn-text-secondary uppercase tracking-wider block">Layer Kontrol</span>
            <label class="flex items-center gap-2 cursor-pointer select-none">
              <input type="checkbox" v-model="activeLayers.polygons" class="rounded text-gn-deep-forest focus:ring-gn-emerald h-3.5 w-3.5" />
              <span class="text-gn-text text-2xs font-medium">Batas Konsesi WKP (Polygon)</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer select-none">
              <input type="checkbox" v-model="activeLayers.points" class="rounded text-gn-deep-forest focus:ring-gn-emerald h-3.5 w-3.5" />
              <span class="text-gn-text text-2xs font-medium">Titik Pusat WKP</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer select-none">
              <input type="checkbox" v-model="activeLayers.powerPlants" class="rounded text-gn-deep-forest focus:ring-gn-emerald h-3.5 w-3.5" />
              <span class="text-gn-text text-2xs font-medium">Fasilitas PLTP Operasional</span>
            </label>
          </div>

          <!-- Color Legend -->
          <div class="bg-white/95 backdrop-blur-md border border-gn-border rounded-xl p-3 shadow-gn text-2xs space-y-1.5">
            <span class="font-bold text-gn-text-secondary uppercase tracking-wider block">Status Wilayah</span>
            <div v-for="st in statuses" :key="st.value" class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: st.color }"></span>
              <span class="text-gn-text">{{ st.label }}</span>
            </div>
            <div class="flex items-center gap-2 pt-1 border-t border-gn-border">
              <span class="w-2.5 h-2.5 rounded-full bg-gn-emerald border border-black"></span>
              <span class="text-gn-text">PLTP Beroperasi</span>
            </div>
          </div>
        </div>

        <!-- Right Side Slide-Over Detail Panel (Progressive Disclosure) -->
        <transition
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="translate-x-full"
          enter-to-class="translate-x-0"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="translate-x-0"
          leave-to-class="translate-x-full"
        >
          <div
            v-if="selectedWkp"
            class="absolute top-4 right-4 bottom-4 w-96 max-w-[calc(100vw-2rem)] bg-white/95 backdrop-blur-md border border-gn-border rounded-2xl shadow-gn-lg z-30 flex flex-col overflow-hidden"
          >
            <!-- Panel Header -->
            <div class="p-5 border-b border-gn-border flex items-start justify-between bg-gn-bg/50">
              <div class="min-w-0 pr-3">
                <GNBadge :status="selectedWkp.development_status" class="mb-2" />
                <h3 class="text-base font-bold text-gn-text leading-snug">{{ selectedWkp.name }}</h3>
                <p class="text-2xs text-gn-text-secondary font-mono mt-0.5">{{ selectedWkp.code || 'Tanpa Kode' }}</p>
              </div>
              <button
                @click="selectedWkp = null"
                class="p-1.5 text-gn-text-secondary hover:text-gn-text rounded-lg hover:bg-black/5"
              >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Panel Scrollable Body -->
            <div class="flex-1 p-5 overflow-y-auto space-y-4 text-xs scrollbar-thin">
              <!-- Location details -->
              <div class="p-3 rounded-lg bg-gn-bg border border-gn-border space-y-1.5">
                <div class="flex justify-between">
                  <span class="text-gn-text-secondary">Provinsi:</span>
                  <span class="font-semibold text-gn-text">{{ selectedWkp.province }}</span>
                </div>
                <div class="flex justify-between" v-if="selectedWkp.island">
                  <span class="text-gn-text-secondary">Kepulauan:</span>
                  <span class="font-semibold text-gn-text">{{ selectedWkp.island }}</span>
                </div>
                <div class="flex justify-between" v-if="selectedWkp.elevation_m">
                  <span class="text-gn-text-secondary">Elevasi Rata-rata:</span>
                  <span class="font-semibold text-gn-text">{{ selectedWkp.elevation_m }} mdpl</span>
                </div>
              </div>

              <!-- Technical & Capacity -->
              <div>
                <h4 class="text-2xs font-bold text-gn-text-secondary uppercase tracking-wider mb-2">Potensi & Spesifikasi</h4>
                <div class="grid grid-cols-2 gap-2 text-center">
                  <div class="p-2.5 rounded-lg border border-gn-border bg-white">
                    <span class="text-2xs text-gn-text-secondary block">Potensi Teruji</span>
                    <span class="text-sm font-bold text-gn-deep-forest">{{ selectedWkp.proven_potential_mwe || selectedWkp.installed_capacity_mw || '—' }} MWe</span>
                  </div>
                  <div class="p-2.5 rounded-lg border border-gn-border bg-white">
                    <span class="text-2xs text-gn-text-secondary block">Luas Konsesi</span>
                    <span class="text-sm font-bold text-gn-text">{{ selectedWkp.area_km2 || '—' }} km²</span>
                  </div>
                </div>
              </div>

              <!-- Reservoir Type -->
              <div v-if="selectedWkp.reservoir_type">
                <span class="text-2xs text-gn-text-secondary block mb-1">Tipe Reservoir Geothermal</span>
                <p class="font-medium text-gn-text bg-gn-soft p-2.5 rounded-lg border border-gn-border">
                  {{ selectedWkp.reservoir_type }}
                </p>
              </div>

              <!-- Developers & Operators -->
              <div>
                <h4 class="text-2xs font-bold text-gn-text-secondary uppercase tracking-wider mb-2">Pelaku Industri</h4>
                <div class="space-y-1.5">
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Pengembang:</span>
                    <span class="font-semibold text-gn-text truncate max-w-[180px]">{{ selectedWkp.developer_name || '—' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Operator:</span>
                    <span class="font-semibold text-gn-text truncate max-w-[180px]">{{ selectedWkp.operator_name || '—' }}</span>
                  </div>
                </div>
              </div>

              <!-- Provenance Info -->
              <div class="pt-3 border-t border-gn-border">
                <div class="flex items-center justify-between text-2xs text-gn-text-secondary">
                  <span>Sumber Data:</span>
                  <span class="font-mono">{{ selectedWkp.data_source || 'Ditjen EBTKE ESDM' }}</span>
                </div>
              </div>
            </div>

            <!-- Panel Footer Action -->
            <div class="p-4 border-t border-gn-border bg-white">
              <Link :href="'/wkp/' + selectedWkp.slug" class="block w-full">
                <GNButton variant="primary" size="md" class="w-full font-semibold">
                  Buka Profil WKP Lengkap →
                </GNButton>
              </Link>
            </div>
          </div>
        </transition>
      </div>
    </div>
  </PublicLayout>
</template>
