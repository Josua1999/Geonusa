<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, watch, nextTick } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  initialStats?: {
    total_wkp: number
    total_mwe: number
    provinces_count: number
    total_fields?: number
    total_wells?: number
    total_manifestations?: number
    total_power_plants?: number
  }
  initialGeojson?: any
}>()

const mapContainer = ref<HTMLDivElement | null>(null)
let map: maplibregl.Map | null = null
let resizeObserver: ResizeObserver | null = null
let hoverPopup: maplibregl.Popup | null = null

const loading = ref(false)
const error = ref<string | null>(null)
const selectedWkp = ref<any | null>(null)
const selectedFeature = ref<any | null>(null)
const activeTab = ref<'overview' | 'facilities' | 'geology' | 'provenance'>('overview')

// Progressive Disclosure & Modern De-cluttering States
const filterPopoverOpen = ref(false)
const statsWidgetOpen = ref(false)
const cleanCanvasMode = ref(false)
const legendExpanded = ref(true)

// Accordion sections for Layer Control
const accordionOpen = ref({
  wkp: true,
  infrastructure: true,
  geology: false,
  admin: false,
})

// Layer Preset State: 'all' | 'potential' | 'infrastructure' | 'geology'
const activePreset = ref<'all' | 'potential' | 'infrastructure' | 'geology'>('all')

// Search & Filter state
const searchQuery = ref('')
const searchDropdownOpen = ref(false)
const selectedIsland = ref('')
const selectedStatus = ref('')
const currentBasemap = ref<'atlas' | 'topo' | 'satellite' | 'dark' | 'osm'>('atlas')

// Panel open/collapse states (progressive disclosure: start collapsed for clean view)
const layerControlOpen = ref(false)
const legendOpen = ref(false)

const activeFiltersCount = computed(() => {
  let count = 0
  if (selectedIsland.value) count++
  if (selectedStatus.value) count++
  if (searchQuery.value.trim()) count++
  if (activePreset.value !== 'all') count++
  return count
})

const resetMap = () => {
  clearSelection()
  if (map) {
    map.fitBounds([
      [94.0, -11.5],
      [141.5, 6.0],
    ], {
      padding: { top: 60, bottom: 60, left: layerControlOpen.value ? 330 : 60, right: 60 },
      duration: 1000,
      essential: true,
    })
  }
}

const resetFilters = () => {
  searchQuery.value = ''
  selectedIsland.value = ''
  selectedStatus.value = ''
  applyPreset('all')
  resetMap()
}

// 8 Independent Map Layers + Indonesia Sovereignty Border
const activeLayers = ref({
  indonesiaBorder: false,
  wkpPolygons: true,
  wkpCentroids: true,
  geothermalFields: true,
  wells: true,
  manifestations: true,
  powerPlants: true,
  infrastructure: true,
  geologicalStructures: true,
  researchLocations: true,
})

// Apply Layer Presets (Skenario Cepat)
const applyPreset = (preset: 'all' | 'potential' | 'infrastructure' | 'geology') => {
  activePreset.value = preset
  if (preset === 'potential') {
    activeLayers.value.wkpPolygons = true
    activeLayers.value.wkpCentroids = true
    activeLayers.value.geothermalFields = true
    activeLayers.value.powerPlants = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.infrastructure = false
    activeLayers.value.researchLocations = false
  } else if (preset === 'infrastructure') {
    activeLayers.value.powerPlants = true
    activeLayers.value.infrastructure = true
    activeLayers.value.wkpPolygons = true
    activeLayers.value.wkpCentroids = false
    activeLayers.value.geothermalFields = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.researchLocations = false
  } else if (preset === 'geology') {
    activeLayers.value.geologicalStructures = true
    activeLayers.value.manifestations = true
    activeLayers.value.wells = true
    activeLayers.value.wkpPolygons = true
    activeLayers.value.wkpCentroids = false
    activeLayers.value.geothermalFields = false
    activeLayers.value.powerPlants = false
    activeLayers.value.infrastructure = false
    activeLayers.value.researchLocations = true
  } else {
    activeLayers.value.wkpPolygons = true
    activeLayers.value.wkpCentroids = true
    activeLayers.value.geothermalFields = true
    activeLayers.value.wells = true
    activeLayers.value.manifestations = true
    activeLayers.value.powerPlants = true
    activeLayers.value.infrastructure = true
    activeLayers.value.geologicalStructures = true
    activeLayers.value.researchLocations = true
  }
}

const islands = [
  { name: 'Semua Kepulauan', value: '', center: [118.0, -2.5], zoom: 4.8 },
  { name: 'Sumatera', value: 'Sumatera', center: [101.5, 0.5], zoom: 6.0 },
  { name: 'Jawa', value: 'Jawa', center: [110.0, -7.2], zoom: 6.8 },
  { name: 'Sulawesi', value: 'Sulawesi', center: [121.5, -1.0], zoom: 6.2 },
  { name: 'Bali & Nusa Tenggara', value: 'Bali & Nusa Tenggara', center: [118.5, -8.6], zoom: 6.8 },
  { name: 'Maluku', value: 'Maluku', center: [128.5, -3.2], zoom: 6.5 },
]

const statuses = [
  { value: 'operation', label: 'Operasi Komersial', color: '#004D31' },
  { value: 'construction', label: 'Konstruksi', color: '#11D876' },
  { value: 'development', label: 'Pengembangan', color: '#21C284' },
  { value: 'exploration', label: 'Eksplorasi', color: '#F59E0B' },
  { value: 'preliminary_survey', label: 'Survei Pendahuluan', color: '#3B82F6' },
]

// GeoJSON Raw Cache (populated directly from initialGeojson prop or fetched)
const geojsonData = ref<any>(
  props.initialGeojson || { type: 'FeatureCollection', features: [] }
)

// List of all WKPs for search autocomplete
const allWkps = computed(() => {
  if (!geojsonData.value?.features) return []
  const mapById = new Map<number, any>()
  for (const f of geojsonData.value.features) {
    const p = f.properties
    if (p && (p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point')) {
      if (!mapById.has(p.id) || p.feature_type === 'wkp_polygon') {
        mapById.set(p.id, p)
      }
    }
  }
  return Array.from(mapById.values())
})

// Search match results
const searchResults = computed(() => {
  if (!searchQuery.value.trim()) return []
  const q = searchQuery.value.toLowerCase().trim()
  return allWkps.value.filter((w: any) => {
    return (
      w.name?.toLowerCase().includes(q) ||
      w.code?.toLowerCase().includes(q) ||
      w.province?.toLowerCase().includes(q) ||
      w.island?.toLowerCase().includes(q)
    )
  })
})

// Feature layer filter
const filteredFeatures = computed(() => {
  if (!geojsonData.value || !Array.isArray(geojsonData.value.features)) {
    return []
  }

  return geojsonData.value.features.filter((f: any) => {
    const p = f.properties
    if (!p) return false
    const type = p.feature_type

    // Layer visibility gate
    if (type === 'wkp_polygon' && !activeLayers.value.wkpPolygons) return false
    if (type === 'wkp_point' && !activeLayers.value.wkpCentroids) return false
    if (type === 'geothermal_field' && !activeLayers.value.geothermalFields) return false
    if (type === 'geothermal_well' && !activeLayers.value.wells) return false
    if (type === 'geothermal_manifestation' && !activeLayers.value.manifestations) return false
    if (type === 'power_plant' && !activeLayers.value.powerPlants) return false
    if (type === 'infrastructure' && !activeLayers.value.infrastructure) return false
    if (type === 'geological_structure' && !activeLayers.value.geologicalStructures) return false
    if (type === 'research_location' && !activeLayers.value.researchLocations) return false

    // Geographic Island filter
    if (selectedIsland.value) {
      if (p.island && p.island !== selectedIsland.value) return false
    }

    // Development status filter (applied to WKP boundaries)
    if (selectedStatus.value) {
      if (type === 'wkp_polygon' || type === 'wkp_point') {
        if (p.development_status !== selectedStatus.value) return false
      }
    }

    // Search query filter
    if (searchQuery.value && (type === 'wkp_polygon' || type === 'wkp_point')) {
      const q = searchQuery.value.toLowerCase().trim()
      const matchName = p.name?.toLowerCase().includes(q)
      const matchProv = p.province?.toLowerCase().includes(q)
      const matchCode = p.code?.toLowerCase().includes(q)
      if (!matchName && !matchProv && !matchCode) return false
    }

    return true
  })
})

// Counts of active features in current filtered set
const layerCounts = computed(() => {
  const counts: Record<string, number> = {
    wkpPolygons: 0,
    geothermalFields: 0,
    wells: 0,
    manifestations: 0,
    powerPlants: 0,
    infrastructure: 0,
    geologicalStructures: 0,
    researchLocations: 0,
  }

  if (geojsonData.value?.features) {
    for (const f of geojsonData.value.features) {
      const t = f.properties?.feature_type
      if (t === 'wkp_polygon') counts.wkpPolygons++
      if (t === 'geothermal_field') counts.geothermalFields++
      if (t === 'geothermal_well') counts.wells++
      if (t === 'geothermal_manifestation') counts.manifestations++
      if (t === 'power_plant') counts.powerPlants++
      if (t === 'infrastructure') counts.infrastructure++
      if (t === 'geological_structure') counts.geologicalStructures++
      if (t === 'research_location') counts.researchLocations++
    }
  }

  return counts
})

// Foreign mask color mapping to match active basemap ocean
const getMaskColor = (theme: string) => {
  switch (theme) {
    case 'satellite': return '#081726'
    case 'dark': return '#0b1712'
    case 'topo': return '#d2eef5'
    case 'osm': return '#c5e3f0'
    default: return '#d4e9ec'
  }
}

// Instant 0ms Basemap Switch via Hardware-Accelerated Visibility Toggling
const switchBasemap = (theme: 'atlas' | 'topo' | 'satellite' | 'dark' | 'osm') => {
  currentBasemap.value = theme
  if (!map) return

  // 1. Toggle raster layers
  const rasterThemes: ('topo' | 'satellite' | 'dark' | 'osm')[] = ['topo', 'satellite', 'dark', 'osm']
  for (const t of rasterThemes) {
    const layerId = `base-layer-${t}`
    if (map.getLayer(layerId)) {
      map.setLayoutProperty(layerId, 'visibility', t === theme ? 'visible' : 'none')
    }
  }

  // 2. Adjust mask color to match active basemap
  if (map.getLayer('foreign-mask-fill')) {
    map.setPaintProperty('foreign-mask-fill', 'fill-color', getMaskColor(theme))
  }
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

// Add all GIS Layers, Sovereignty Boundary to MapLibre instance
const addMapLayers = () => {
  if (!map) return

  // 0. Official Sovereignty Border of the Republic of Indonesia (Subtle reference layer)
  if (!map.getSource('indonesia-border')) {
    map.addSource('indonesia-border', {
      type: 'geojson',
      data: '/data/indonesia-border.geojson',
    })
  }

  if (!map.getLayer('indonesia-border-line')) {
    map.addLayer({
      id: 'indonesia-border-line',
      type: 'line',
      source: 'indonesia-border',
      layout: {
        visibility: activeLayers.value.indonesiaBorder ? 'visible' : 'none',
      },
      paint: {
        'line-color': '#004D31',
        'line-width': 1.2,
        'line-opacity': 0.6,
      },
    })
  }

  // 1. Data Source
  if (!map.getSource('wkp-data')) {
    map.addSource('wkp-data', {
      type: 'geojson',
      data: {
        type: 'FeatureCollection',
        features: filteredFeatures.value,
      },
    })
  }

  // 2. Layer 7: Geological Faults & Volcanic Arcs (LineString)
  if (!map.getLayer('geological-structures-line')) {
    map.addLayer({
      id: 'geological-structures-line',
      type: 'line',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'geological_structure'],
      paint: {
        'line-color': [
          'case',
          ['==', ['get', 'structure_type'], 'volcanic_arc'],
          '#ef4444',
          '#dc2626',
        ],
        'line-width': 2.5,
        'line-dasharray': [3, 2],
        'line-opacity': 0.8,
      },
    })
  }

  // 3. Layer 1: WKP Polygons Fill (Natural soft translucent green)
  if (!map.getLayer('wkp-polygons-fill')) {
    map.addLayer({
      id: 'wkp-polygons-fill',
      type: 'fill',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      paint: {
        'fill-color': '#82B82E',
        'fill-opacity': 0.22,
      },
    })
  }

  // 4. Layer 1: WKP Polygons Outline (Crisp teal-forest boundary stroke)
  if (!map.getLayer('wkp-polygons-line')) {
    map.addLayer({
      id: 'wkp-polygons-line',
      type: 'line',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      paint: {
        'line-color': '#114B43',
        'line-width': 2.2,
      },
    })
  }

  // 5. Selected Polygon Dynamic Accent Glow (highlight)
  if (!map.getLayer('wkp-polygon-selected')) {
    map.addLayer({
      id: 'wkp-polygon-selected',
      type: 'line',
      source: 'wkp-data',
      filter: ['all', ['==', ['get', 'feature_type'], 'wkp_polygon'], ['==', ['get', 'id'], selectedWkp.value?.id || -999]],
      paint: {
        'line-color': '#82B82E',
        'line-width': 4.0,
        'line-opacity': 1.0,
      },
    })
  }

  // 5b. WKP Boundary Dynamic Name Labels (Scientific GIS Typography)
  if (!map.getLayer('wkp-polygons-label')) {
    map.addLayer({
      id: 'wkp-polygons-label',
      type: 'symbol',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      minzoom: 6.0,
      layout: {
        'text-field': ['get', 'name'],
        'text-font': ['Open Sans Semibold'],
        'text-size': [
          'interpolate',
          ['linear'],
          ['zoom'],
          6, 10,
          9, 12,
          13, 14,
        ],
        'text-anchor': 'center',
        'text-offset': [0, 0],
        'text-allow-overlap': false,
      },
      paint: {
        'text-color': '#0B2522',
        'text-halo-color': '#ffffff',
        'text-halo-width': 2.0,
        'text-halo-blur': 0.5,
      },
    })
  }

  // 6. Layer 2: Geothermal Fields (Blue pin circles)
  if (!map.getLayer('field-points-circle')) {
    map.addLayer({
      id: 'field-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'geothermal_field'],
      paint: {
        'circle-color': '#0284c7',
        'circle-radius': 5.5,
        'circle-stroke-width': 2,
        'circle-stroke-color': '#ffffff',
      },
    })
  }

  // 7. Layer 3: Geothermal Deep Wells (Green/Amber circles)
  if (!map.getLayer('well-points-circle')) {
    map.addLayer({
      id: 'well-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'geothermal_well'],
      paint: {
        'circle-color': [
          'case',
          ['==', ['get', 'well_type'], 'production'],
          '#16a34a',
          ['==', ['get', 'well_type'], 'injection'],
          '#2563eb',
          '#d97706',
        ],
        'circle-radius': 4.5,
        'circle-stroke-width': 1.5,
        'circle-stroke-color': '#0B1712',
      },
    })
  }

  // 8. Layer 4: Geothermal Manifestations (Orange thermal circles)
  if (!map.getLayer('manifestation-points-circle')) {
    map.addLayer({
      id: 'manifestation-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'geothermal_manifestation'],
      paint: {
        'circle-color': '#ea580c',
        'circle-radius': 5.5,
        'circle-stroke-width': 2,
        'circle-stroke-color': '#ffffff',
      },
    })
  }

  // 9. Layer 5: PLTP Power Plants (Geonusa Accent green circles with primary dark border)
  if (!map.getLayer('pltp-points-circle')) {
    map.addLayer({
      id: 'pltp-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'power_plant'],
      paint: {
        'circle-color': '#82B82E',
        'circle-radius': 7.5,
        'circle-stroke-width': 2.5,
        'circle-stroke-color': '#0B2522',
      },
    })
  }

  // 10. Layer 6: Infrastructure (Slate pipeline/substation circles)
  if (!map.getLayer('infra-points-circle')) {
    map.addLayer({
      id: 'infra-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'infrastructure'],
      paint: {
        'circle-color': '#475569',
        'circle-radius': 5.0,
        'circle-stroke-width': 1.8,
        'circle-stroke-color': '#ffffff',
      },
    })
  }

  // 11. Layer 8: Research Locations (Violet radar survey circles)
  if (!map.getLayer('research-points-circle')) {
    map.addLayer({
      id: 'research-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'research_location'],
      paint: {
        'circle-color': '#8b5cf6',
        'circle-radius': 5.0,
        'circle-stroke-width': 2.0,
        'circle-stroke-color': '#ffffff',
      },
    })
  }

  // 12. Layer 1: WKP Centroid Point Pins (rendered at higher zoom)
  if (!map.getLayer('wkp-points-circle')) {
    map.addLayer({
      id: 'wkp-points-circle',
      type: 'circle',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_point'],
      paint: {
        'circle-color': ['coalesce', ['get', 'color'], '#0B2522'],
        'circle-radius': 6.5,
        'circle-stroke-width': 2.2,
        'circle-stroke-color': '#82B82E',
      },
    })
  }
}

// Show clean lightweight hover tooltip
const showFeaturePopup = (feature: any, lngLat: any) => {
  if (!map || !hoverPopup) return
  const p = feature.properties
  let title = p.name || 'Fitur Geothermal'
  let subtitle = p.location_label || p.province || p.island || ''
  let badge = ''

  if (p.feature_type === 'power_plant') {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0B2522]/90 text-[#82B82E] font-mono shadow-xs border border-[#82B82E]/40">⚡ ${p.installed_capacity_mw} MW</span>`
  } else if (p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point') {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0B2522]/90 text-[#82B82E] shadow-xs border border-[#82B82E]/40">${p.development_status_label || p.development_status || 'Aktif'}</span>`
  } else if (p.feature_type === 'geothermal_manifestation') {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-900 border border-orange-200">${p.type_label || 'Manifestasi'}</span>`
  } else if (p.feature_type === 'geothermal_well') {
    badge = `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-200">${p.well_type_label || 'Sumur'}</span>`
  }

  const imageUrl = p.image_url || (p.feature_type === 'power_plant' ? '/images/pltp/pltp-dieng.jpg' : ((p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point') ? '/images/pltp/pltp-dieng.jpg' : null))

  let html = ''

  if (imageUrl) {
    html = `
      <div class="w-[260px] overflow-hidden rounded-xl bg-[#FFFFFF] shadow-xl text-left select-none font-sans border border-[#D9E2DC]">
        <div class="relative w-full h-[115px] bg-[#0B2522] overflow-hidden">
          <img src="${imageUrl}" alt="${title}" class="w-full h-full object-cover" />
          <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
          
          <div class="absolute top-2 right-2 z-10">
            ${badge}
          </div>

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
            <span class="truncate max-w-[145px]" title="${p.image_source || 'PT Geo Dipa Energi / PGE'}">📷 ${p.image_source || 'Dokumentasi Resmi'}</span>
            <span class="text-[#114B43] font-semibold shrink-0">ESDM Terverifikasi</span>
          </div>
        </div>

        <div class="bg-[#F8F9F8] px-2.5 py-1.5 text-[10px] font-bold text-[#0B2522] hover:text-[#82B82E] text-center border-t border-[#D9E2DC] flex items-center justify-center gap-1 transition-colors">
          <span>Klik untuk eksplorasi detail</span>
          <span>&rarr;</span>
        </div>
      </div>
    `
  } else {
    html = `
      <div class="px-2.5 py-2 text-xs space-y-1 max-w-[220px]">
        <div class="flex items-center justify-between gap-1.5">
          <span class="font-bold text-[#16221D] truncate text-2xs">${title}</span>
          ${badge}
        </div>
        ${subtitle ? `<p class="text-[10px] text-[#6A7B73] truncate">${subtitle}</p>` : ''}
      </div>
    `
  }

  hoverPopup.setLngLat(lngLat).setHTML(html).addTo(map)
}

// Select feature (WKP, PLTP, Field) and open right drawer
const selectWkp = (props: any, zoom = true) => {
  selectedFeature.value = props
  
  // If clicked a PLTP or Field, look up parent WKP
  if (props.feature_type === 'power_plant' || props.wkp_id) {
    const parent = allWkps.value.find((w: any) => w.id === props.wkp_id)
    selectedWkp.value = parent || props
  } else {
    selectedWkp.value = props
  }

  activeTab.value = 'overview'
  searchDropdownOpen.value = false
  hoverPopup?.remove()

  if (!map) return

  // Update selected highlight layer
  if (map.getLayer('wkp-polygon-selected')) {
    map.setFilter('wkp-polygon-selected', [
      'all',
      ['==', ['get', 'feature_type'], 'wkp_polygon'],
      ['==', ['get', 'id'], selectedWkp.value?.id || -999],
    ])
  }

  if (zoom) {
    let bbox = selectedWkp.value?.bbox
    if (typeof bbox === 'string') {
      try { bbox = JSON.parse(bbox) } catch (e) {}
    }

    if (Array.isArray(bbox) && bbox.length === 4) {
      map.fitBounds(bbox as [number, number, number, number], {
        padding: { top: 70, bottom: 70, left: layerControlOpen.value ? 330 : 70, right: 410 },
        maxZoom: 12.5,
        duration: 1200,
        essential: true,
      })
    } else if (props.longitude && props.latitude) {
      map.flyTo({
        center: [Number(props.longitude), Number(props.latitude)],
        zoom: 10.5,
        padding: { top: 70, bottom: 70, left: layerControlOpen.value ? 330 : 70, right: 410 },
        essential: true,
      })
    }
  }
}

// Clear selection
const clearSelection = () => {
  selectedWkp.value = null
  selectedFeature.value = null
  if (map && map.getLayer('wkp-polygon-selected')) {
    map.setFilter('wkp-polygon-selected', ['==', ['get', 'id'], -999])
  }
}

// Global click handler using queryRenderedFeatures
const handleMapClick = (e: maplibregl.MapMouseEvent) => {
  if (!map) return
  hoverPopup?.remove()

  const interactiveLayerIds = [
    'wkp-polygons-fill',
    'wkp-points-circle',
    'field-points-circle',
    'well-points-circle',
    'manifestation-points-circle',
    'pltp-points-circle',
  ].filter(id => map?.getLayer(id))

  const features = map.queryRenderedFeatures(e.point, { layers: interactiveLayerIds })
  if (!features || features.length === 0) return

  const f = features[0]
  const p = f.properties
  selectWkp(p, true)
}

// Global mousemove handler for pointer & hover popup
const handleMapMouseMove = (e: maplibregl.MapMouseEvent) => {
  if (!map) return

  const interactiveLayerIds = [
    'wkp-polygons-fill',
    'wkp-points-circle',
    'field-points-circle',
    'well-points-circle',
    'manifestation-points-circle',
    'pltp-points-circle',
    'infra-points-circle',
    'research-points-circle',
    'geological-structures-line',
  ].filter(id => map?.getLayer(id))

  const features = map.queryRenderedFeatures(e.point, { layers: interactiveLayerIds })
  if (features && features.length > 0) {
    map.getCanvas().style.cursor = 'pointer'
    showFeaturePopup(features[0], e.lngLat)
  } else {
    map.getCanvas().style.cursor = ''
    hoverPopup?.remove()
  }
}

// Watch filters
watch([selectedIsland, selectedStatus, searchQuery, activeLayers], () => {
  updateMapSource()

  const layerMap: Record<string, string[]> = {
    indonesiaBorder: ['indonesia-border-line'],
    wkpPolygons: ['wkp-polygons-fill', 'wkp-polygons-line', 'wkp-polygons-label'],
    wkpCentroids: ['wkp-points-circle'],
    geothermalFields: ['field-points-circle'],
    wells: ['well-points-circle'],
    manifestations: ['manifestation-points-circle'],
    powerPlants: ['pltp-points-circle', 'pltp-glow-circle', 'pltp-callout-label'],
    infrastructure: ['infra-points-circle'],
    geologicalStructures: ['geological-structures-line'],
    researchLocations: ['research-points-circle'],
  }

  for (const [key, layers] of Object.entries(layerMap)) {
    const isVisible = (activeLayers.value as any)[key] ? 'visible' : 'none'
    for (const lid of layers) {
      if (map?.getLayer(lid)) {
        map.setLayoutProperty(lid, 'visibility', isVisible)
      }
    }
  }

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

onMounted(async () => {
  await nextTick()
  if (!mapContainer.value) return

  map = new maplibregl.Map({
    container: mapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    center: [118.0, -2.5],
    zoom: 4.8,
    minZoom: 4.6,
    maxZoom: 18,
    maxBounds: [
      [94.0, -11.5], // Barat Daya: Sabang / Rote Ndao
      [141.5, 6.0],  // Timur Laut: Miangas / Merauke
    ],
  })

  if (typeof window !== 'undefined') {
    ;(window as any)._map = map
    ;(window as any)._geojsonData = geojsonData
  }

  resizeObserver = new ResizeObserver(() => map?.resize())
  resizeObserver.observe(mapContainer.value)

  map.on('load', () => {
    map?.resize()
    setTimeout(() => {
      map?.resize()
      map?.fitBounds([
        [94.0, -11.5],
        [141.5, 6.0],
      ], {
        padding: { top: 60, bottom: 60, left: 60, right: 60 },
        duration: 0,
      })
    }, 200)

    addMapLayers()

    // Hover popup setup with custom styling
    hoverPopup = new maplibregl.Popup({
      closeButton: false,
      closeOnClick: false,
      offset: 14,
      className: 'gn-atlas-popup',
      maxWidth: '300px',
    })

    // Bind resilient map-level click and hover handlers
    map?.on('click', handleMapClick)
    map?.on('mousemove', handleMapMouseMove)
    map?.on('mouseout', () => hoverPopup?.remove())

    // Initial GeoJSON load
    if (!props.initialGeojson || props.initialGeojson.features.length === 0) {
      fetchGeoJson()
    } else {
      updateMapSource()
    }
  })
})

onUnmounted(() => {
  if (resizeObserver && mapContainer.value) {
    resizeObserver.disconnect()
  }
  hoverPopup?.remove()
  map?.remove()
})
</script>

<template>
  <Head title="Geothermal Atlas Indonesia — Peta Intelijen Geospasial Panas Bumi" />

  <PublicLayout>
    <!-- Full-bleed Dedicated GIS Workstation Canvas (Edge-to-Edge) -->
    <div class="relative w-full h-[calc(100vh-4rem)] overflow-hidden bg-[#e5e9e6] text-geonusa-text select-none">
      
      <!-- ─── 1. MapLibre WebGL Canvas Container ─────────────────────────── -->
      <div ref="mapContainer" class="absolute inset-0 w-full h-full"></div>

      <!-- Loading State -->
      <div v-if="loading" class="absolute inset-0 bg-white/70 backdrop-blur-xs flex items-center justify-center z-40">
        <div class="flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-white border border-geonusa-border shadow-xl">
          <svg class="animate-spin w-5 h-5 text-geonusa-primary" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
          </svg>
          <span class="text-xs font-bold text-geonusa-text">Memuat Data Spasial Indonesia...</span>
        </div>
      </div>

      <!-- Error Banner -->
      <div v-if="error" class="absolute top-4 left-4 z-40 bg-red-50 border border-red-200 text-red-800 text-xs px-4 py-2.5 rounded-2xl shadow-xl flex items-center gap-2">
        <span>{{ error }}</span>
        <button @click="fetchGeoJson" class="font-bold underline ml-2">Muat Ulang</button>
      </div>

      <!-- Exit Clean Canvas Mode Button -->
      <button
        v-if="cleanCanvasMode"
        @click="cleanCanvasMode = false"
        class="absolute top-4 left-4 z-30 px-3.5 py-2 rounded-2xl bg-geonusa-primary text-white shadow-xl border border-white/20 text-xs font-bold flex items-center gap-2 hover:bg-geonusa-teal transition-all"
        title="Kembalikan Tampilan Kontrol Normal"
      >
        <svg class="w-4 h-4 text-geonusa-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
        <span>Keluar Mode Fokus</span>
      </button>

      <!-- ─── 2. Top-Left Floating Command, Search & Filter Bar ────────────── -->
      <div v-show="!cleanCanvasMode" class="absolute top-4 left-4 z-20 flex items-center gap-2 max-w-[calc(100vw-2rem)]">
        
        <!-- Search Capsule -->
        <div class="relative flex items-center bg-white/95 backdrop-blur-md rounded-2xl border border-geonusa-border shadow-md px-3 py-1.5 gap-2 w-64 sm:w-80">
          <svg class="w-4 h-4 text-geonusa-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            v-model="searchQuery"
            @focus="searchDropdownOpen = true"
            type="text"
            placeholder="Cari WKP, PLTP, wilayah..."
            class="w-full text-xs bg-transparent border-none text-geonusa-text placeholder:text-geonusa-muted focus:outline-none focus:ring-0 p-0 font-medium"
          />
          <button
            v-if="searchQuery"
            @click="searchQuery = ''; searchDropdownOpen = false"
            class="text-geonusa-muted hover:text-geonusa-text shrink-0"
            title="Hapus pencarian"
          >
            <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
          </button>
          
          <div class="w-px h-4 bg-geonusa-border shrink-0"></div>
          
          <!-- Filter Trigger Button -->
          <button
            type="button"
            @click="filterPopoverOpen = !filterPopoverOpen"
            :class="[
              'flex items-center gap-1.5 px-2 py-1 rounded-xl text-xs font-semibold transition-colors shrink-0',
              filterPopoverOpen || activeFiltersCount > 0
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'text-geonusa-muted hover:text-geonusa-text hover:bg-black/5'
            ]"
            title="Buka Filter Geospasial"
          >
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
            </svg>
            <span class="text-2xs font-bold">Filter</span>
            <span
              v-if="activeFiltersCount > 0"
              class="w-4 h-4 rounded-full bg-geonusa-accent text-geonusa-primary text-[10px] font-bold flex items-center justify-center font-mono"
            >
              {{ activeFiltersCount }}
            </span>
          </button>

          <!-- Autocomplete Search Dropdown -->
          <div
            v-if="searchDropdownOpen && searchResults.length > 0"
            class="absolute top-full left-0 right-0 mt-2 bg-white/98 backdrop-blur-md border border-geonusa-border rounded-2xl shadow-xl z-50 max-h-60 overflow-y-auto divide-y divide-geonusa-border text-xs"
          >
            <button
              v-for="w in searchResults"
              :key="w.id"
              @click="selectWkp(w, true)"
              class="w-full text-left px-3.5 py-2.5 hover:bg-geonusa-bg flex items-center justify-between transition-colors"
            >
              <div>
                <p class="font-bold text-geonusa-text">{{ w.name }}</p>
                <p class="text-2xs text-geonusa-muted">{{ w.province }} &middot; {{ w.code }}</p>
              </div>
              <GNBadge :status="w.development_status" class="scale-90" />
            </button>
          </div>
        </div>

        <!-- Layer Control Toggle Pill -->
        <button
          type="button"
          @click="layerControlOpen = !layerControlOpen"
          :class="[
            'flex items-center gap-1.5 px-3 py-2 rounded-2xl border shadow-md text-xs font-bold transition-all backdrop-blur-md',
            layerControlOpen
              ? 'bg-geonusa-primary text-white border-geonusa-primary'
              : 'bg-white/95 text-geonusa-text border-geonusa-border hover:bg-white'
          ]"
          title="Buka / Tutup Panel Lapisan GIS"
        >
          <svg class="w-4 h-4" :class="layerControlOpen ? 'text-geonusa-accent' : 'text-geonusa-primary'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
          <span class="hidden sm:inline">Layers</span>
          <span v-if="layerControlOpen" class="w-1.5 h-1.5 rounded-full bg-geonusa-accent"></span>
        </button>

        <!-- Clean Canvas Focus Button -->
        <button
          type="button"
          @click="cleanCanvasMode = true"
          class="px-2.5 py-2 rounded-2xl bg-white/95 backdrop-blur-md border border-geonusa-border shadow-md text-xs font-semibold text-geonusa-muted hover:text-geonusa-text hover:bg-white transition-all flex items-center gap-1.5"
          title="Fokus Peta Penuh (Sembunyikan Panel)"
        >
          <svg class="w-4 h-4 text-geonusa-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
          </svg>
          <span class="hidden md:inline text-2xs">Fokus</span>
        </button>
      </div>

      <!-- ─── 3. Floating Filter Popover Card ────────────────────────────── -->
      <transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="opacity-0 -translate-y-2 scale-95"
        enter-to-class="opacity-100 translate-y-0 scale-100"
        leave-active-class="transition duration-100 ease-in"
        leave-from-class="opacity-100 translate-y-0 scale-100"
        leave-to-class="opacity-0 -translate-y-2 scale-95"
      >
        <div
          v-if="filterPopoverOpen && !cleanCanvasMode"
          class="absolute top-16 left-4 z-30 w-80 bg-white/98 backdrop-blur-md border border-geonusa-border rounded-2xl shadow-2xl p-4 space-y-3.5 text-xs text-geonusa-text"
        >
          <div class="flex items-center justify-between pb-2 border-b border-geonusa-border">
            <div class="flex items-center gap-1.5">
              <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
              </svg>
              <span class="font-bold text-geonusa-primary">Filter Geospasial</span>
            </div>
            <div class="flex items-center gap-2">
              <button
                v-if="activeFiltersCount > 0"
                @click="resetFilters"
                class="text-[11px] font-semibold text-geonusa-accent hover:underline"
              >
                Reset
              </button>
              <button
                @click="filterPopoverOpen = false"
                class="text-geonusa-muted hover:text-geonusa-text text-sm p-0.5"
                title="Tutup Filter"
              >
                &times;
              </button>
            </div>
          </div>

          <!-- Filter 1: Kepulauan -->
          <div>
            <label class="text-2xs font-bold text-geonusa-muted uppercase tracking-wider block mb-1">Kepulauan / Wilayah</label>
            <select v-model="selectedIsland" class="w-full text-xs rounded-xl border border-geonusa-border bg-geonusa-bg px-3 py-1.5 text-geonusa-text focus:outline-none focus:border-geonusa-primary font-medium">
              <option v-for="isl in islands" :key="isl.name" :value="isl.value">{{ isl.name }}</option>
            </select>
          </div>

          <!-- Filter 2: Status WKP -->
          <div>
            <label class="text-2xs font-bold text-geonusa-muted uppercase tracking-wider block mb-1">Status Pengembangan WKP</label>
            <select v-model="selectedStatus" class="w-full text-xs rounded-xl border border-geonusa-border bg-geonusa-bg px-3 py-1.5 text-geonusa-text focus:outline-none focus:border-geonusa-primary font-medium">
              <option value="">Semua Status WKP</option>
              <option v-for="st in statuses" :key="st.value" :value="st.value">{{ st.label }}</option>
            </select>
          </div>

          <!-- Filter 3: Preset Skenario -->
          <div>
            <label class="text-2xs font-bold text-geonusa-muted uppercase tracking-wider block mb-1">Preset Skenario Cepat</label>
            <div class="grid grid-cols-2 gap-1.5">
              <button
                type="button"
                @click="applyPreset('all')"
                :class="['px-2.5 py-1.5 rounded-lg text-2xs font-bold transition-all text-center', activePreset === 'all' ? 'bg-geonusa-primary text-white shadow-xs' : 'bg-geonusa-bg text-geonusa-muted hover:text-geonusa-text border border-geonusa-border']"
              >
                Semua Data
              </button>
              <button
                type="button"
                @click="applyPreset('potential')"
                :class="['px-2.5 py-1.5 rounded-lg text-2xs font-bold transition-all text-center', activePreset === 'potential' ? 'bg-geonusa-primary text-white shadow-xs' : 'bg-geonusa-bg text-geonusa-muted hover:text-geonusa-text border border-geonusa-border']"
              >
                ⭐ Potensi & WKP
              </button>
              <button
                type="button"
                @click="applyPreset('infrastructure')"
                :class="['px-2.5 py-1.5 rounded-lg text-2xs font-bold transition-all text-center', activePreset === 'infrastructure' ? 'bg-geonusa-primary text-white shadow-xs' : 'bg-geonusa-bg text-geonusa-muted hover:text-geonusa-text border border-geonusa-border']"
              >
                ⚡ PLTP (2.215 MW)
              </button>
              <button
                type="button"
                @click="applyPreset('geology')"
                :class="['px-2.5 py-1.5 rounded-lg text-2xs font-bold transition-all text-center', activePreset === 'geology' ? 'bg-geonusa-primary text-white shadow-xs' : 'bg-geonusa-bg text-geonusa-muted hover:text-geonusa-text border border-geonusa-border']"
              >
                🌋 Geologi & Sesar
              </button>
            </div>
          </div>
        </div>
      </transition>

      <!-- ─── 4. Left Floating Accordion Layer Panel (Clean White Style) ───── -->
      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-x-3 scale-98"
        enter-to-class="opacity-100 translate-x-0 scale-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-x-0 scale-100"
        leave-to-class="opacity-0 -translate-x-3 scale-98"
      >
        <div
          v-if="layerControlOpen && !cleanCanvasMode"
          class="absolute top-16 left-4 z-20 w-76 max-w-[calc(100vw-2rem)] bg-white/98 backdrop-blur-md border border-geonusa-border rounded-2xl shadow-xl overflow-hidden text-geonusa-text transition-all flex flex-col"
        >
          <!-- Header -->
          <div class="px-4 py-3 flex items-center justify-between border-b border-geonusa-border bg-geonusa-bg/50">
            <div class="flex items-center gap-2">
              <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
              </svg>
              <span class="text-xs font-bold text-geonusa-primary tracking-wide">Lapisan Spasial GIS</span>
            </div>
            <button
              type="button"
              @click="layerControlOpen = false"
              class="p-1 text-geonusa-muted hover:text-geonusa-text rounded-lg hover:bg-black/5 transition-colors"
              title="Sembunyikan Panel"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Accordion Body -->
          <div class="p-3 space-y-2.5 overflow-y-auto max-h-[calc(100vh-220px)] scrollbar-thin">
            
            <!-- Category 1: WILAYAH KERJA PANAS BUMI -->
            <div class="border border-geonusa-border rounded-xl overflow-hidden bg-white">
              <button
                type="button"
                @click="accordionOpen.wkp = !accordionOpen.wkp"
                class="w-full px-3 py-2.5 flex items-center justify-between bg-geonusa-bg/40 hover:bg-geonusa-bg text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                  </svg>
                  <span class="text-2xs font-bold text-geonusa-primary uppercase tracking-wider">1. Wilayah Kerja (WKP)</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-geonusa-muted">{{ layerCounts.wkpPolygons + layerCounts.geothermalFields }}</span>
                  <svg class="w-3.5 h-3.5 text-geonusa-muted transition-transform duration-200" :class="accordionOpen.wkp ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.wkp" class="p-3 space-y-2.5 text-xs">
                <!-- WKP Polygons -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.wkpPolygons" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#82B82E] border border-[#82B82E]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Area Konsesi WKP</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.wkpPolygons }}</span>
                </label>

                <!-- WKP Centroid Pins -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.wkpCentroids" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full border-2 border-[#82B82E] bg-white"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Titik Pusat WKP</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.wkpPolygons }}</span>
                </label>

                <!-- Geothermal Fields -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.geothermalFields" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0284c7]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Lapangan Panas Bumi</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.geothermalFields }}</span>
                </label>
              </div>
            </div>

            <!-- Category 2: INFRASTRUKTUR & PEMBANGKIT -->
            <div class="border border-geonusa-border rounded-xl overflow-hidden bg-white">
              <button
                type="button"
                @click="accordionOpen.infrastructure = !accordionOpen.infrastructure"
                class="w-full px-3 py-2.5 flex items-center justify-between bg-geonusa-bg/40 hover:bg-geonusa-bg text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                  </svg>
                  <span class="text-2xs font-bold text-geonusa-primary uppercase tracking-wider">2. Infrastruktur & PLTP</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-geonusa-muted">{{ layerCounts.wells + layerCounts.manifestations + layerCounts.powerPlants + layerCounts.infrastructure }}</span>
                  <svg class="w-3.5 h-3.5 text-geonusa-muted transition-transform duration-200" :class="accordionOpen.infrastructure ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.infrastructure" class="p-3 space-y-2.5 text-xs">
                <!-- Power Plants (PLTP) -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.powerPlants" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E] border border-[#0B2522]"></span>
                    <span class="text-geonusa-text font-bold group-hover:text-geonusa-primary text-2xs">PLTP Komersial (2.215 MW)</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-accent/20 text-geonusa-primary rounded font-bold">{{ layerCounts.powerPlants }}</span>
                </label>

                <!-- Infrastructure & Pipelines -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.infrastructure" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#94a3b8]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Jaringan Pipa & Fasilitas</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.infrastructure }}</span>
                </label>

                <!-- Wells (PTS) -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.wells" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#4B9B1C]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Sumur Eksplorasi & PTS</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.wells }}</span>
                </label>

                <!-- Manifestations -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.manifestations" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#ea580c]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Manifestasi Termal</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.manifestations }}</span>
                </label>
              </div>
            </div>

            <!-- Category 3: GEOLOGI & EKSPLORASI -->
            <div class="border border-geonusa-border rounded-xl overflow-hidden bg-white">
              <button
                type="button"
                @click="accordionOpen.geology = !accordionOpen.geology"
                class="w-full px-3 py-2.5 flex items-center justify-between bg-geonusa-bg/40 hover:bg-geonusa-bg text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                  </svg>
                  <span class="text-2xs font-bold text-geonusa-primary uppercase tracking-wider">3. Geologi & Eksplorasi</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-geonusa-muted">{{ layerCounts.geologicalStructures + layerCounts.researchLocations }}</span>
                  <svg class="w-3.5 h-3.5 text-geonusa-muted transition-transform duration-200" :class="accordionOpen.geology ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.geology" class="p-3 space-y-2.5 text-xs">
                <!-- Geological Structures -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.geologicalStructures" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-3.5 h-0.5 bg-red-500 border-t border-dashed border-red-400"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Busur Magma & Sesar Aktif</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.geologicalStructures }}</span>
                </label>

                <!-- Research & Geophysics Stations -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.researchLocations" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#a855f7]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Geofisika & Survei MT</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.researchLocations }}</span>
                </label>
              </div>
            </div>

            <!-- Category 4: ADMINISTRASI -->
            <div class="border border-geonusa-border rounded-xl overflow-hidden bg-white">
              <button
                type="button"
                @click="accordionOpen.admin = !accordionOpen.admin"
                class="w-full px-3 py-2.5 flex items-center justify-between bg-geonusa-bg/40 hover:bg-geonusa-bg text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <span class="text-2xs font-bold text-geonusa-primary uppercase tracking-wider">4. Administrasi & Batas RI</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-geonusa-muted">NKRI</span>
                  <svg class="w-3.5 h-3.5 text-geonusa-muted transition-transform duration-200" :class="accordionOpen.admin ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.admin" class="p-3 space-y-2.5 text-xs">
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.indonesiaBorder" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-4 w-4 border-geonusa-border text-[#82B82E]" />
                    <span class="w-3 h-0.5 bg-geonusa-accent"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Batas Kedaulatan RI</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">Resmi</span>
                </label>
              </div>
            </div>
          </div>
        </div>
      </transition>

      <!-- ─── 5. Top-Right Floating National KPI Pill ──────────────────────── -->
      <div v-show="!cleanCanvasMode" class="absolute top-4 right-4 z-20 hidden lg:flex items-center gap-2">
        <button
          type="button"
          @click="statsWidgetOpen = !statsWidgetOpen"
          class="flex items-center gap-2 px-3.5 py-1.5 rounded-2xl bg-white/95 backdrop-blur-md border border-geonusa-border shadow-md hover:bg-white transition-all text-xs"
          title="Klik untuk melihat ringkasan potensi nasional"
        >
          <span class="w-2 h-2 rounded-full bg-geonusa-accent animate-pulse"></span>
          <span class="font-bold text-geonusa-primary">⚡ 2.215 MW</span>
          <span class="text-geonusa-muted">&middot;</span>
          <span class="font-semibold text-geonusa-text">23,96 GW Potensi</span>
          <span class="text-geonusa-muted">&middot;</span>
          <span class="font-semibold text-geonusa-text">{{ props.initialStats?.total_wkp || 14 }} WKP</span>
          <svg class="w-3.5 h-3.5 text-geonusa-muted ml-0.5 transition-transform" :class="statsWidgetOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>

        <!-- Expandable Floating KPI Card -->
        <transition
          enter-active-class="transition duration-150 ease-out"
          enter-from-class="opacity-0 translate-y-1 scale-95"
          enter-to-class="opacity-100 translate-y-0 scale-100"
          leave-active-class="transition duration-100 ease-in"
          leave-from-class="opacity-100 translate-y-0 scale-100"
          leave-to-class="opacity-0 translate-y-1 scale-95"
        >
          <div
            v-if="statsWidgetOpen"
            class="absolute top-full right-0 mt-2 w-80 bg-white/98 backdrop-blur-md border border-geonusa-border rounded-2xl shadow-2xl p-4 text-xs space-y-3 z-30"
          >
            <div class="flex items-center justify-between pb-2 border-b border-geonusa-border">
              <div class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-geonusa-accent"></span>
                <span class="font-bold text-geonusa-primary uppercase tracking-wider text-2xs">Geothermal Intelligence RI</span>
              </div>
              <button @click="statsWidgetOpen = false" class="text-geonusa-muted hover:text-geonusa-text">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-3 text-center">
              <div class="p-2.5 rounded-xl bg-geonusa-bg border border-geonusa-border">
                <span class="text-3xs uppercase font-bold text-geonusa-muted tracking-wider block">Potensi Sumber Daya</span>
                <span class="font-mono font-extrabold text-base text-geonusa-primary">23,96 GW</span>
                <span class="text-3xs text-geonusa-muted block mt-0.5">Estimasi Nasional</span>
              </div>
              <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
                <span class="text-3xs uppercase font-bold text-emerald-800 tracking-wider block">Kapasitas Terpasang</span>
                <span class="font-mono font-extrabold text-base text-emerald-950">2.215 MW</span>
                <span class="text-3xs text-emerald-800 block mt-0.5">14 PLTP Komersial</span>
              </div>
              <div class="p-2.5 rounded-xl bg-geonusa-bg border border-geonusa-border">
                <span class="text-3xs uppercase font-bold text-geonusa-muted tracking-wider block">Wilayah Kerja</span>
                <span class="font-mono font-extrabold text-base text-geonusa-primary">{{ props.initialStats?.total_wkp || 14 }} WKP</span>
                <span class="text-3xs text-geonusa-muted block mt-0.5">Data Terdaftar</span>
              </div>
              <div class="p-2.5 rounded-xl bg-geonusa-bg border border-geonusa-border">
                <span class="text-3xs uppercase font-bold text-geonusa-muted tracking-wider block">Status Produksi</span>
                <span class="font-mono font-extrabold text-base text-geonusa-primary">13 WKP</span>
                <span class="text-3xs text-geonusa-muted block mt-0.5">Tahap Eksploitasi</span>
              </div>
            </div>
            <div class="pt-2 border-t border-geonusa-border flex items-center justify-between text-3xs text-geonusa-muted">
              <span>Sumber: Ditjen EBTKE Kementerian ESDM</span>
              <span class="font-mono text-geonusa-primary font-semibold">EPSG:4326</span>
            </div>
          </div>
        </transition>
      </div>

      <!-- ─── 6. Bottom-Left Floating Geospatial Legend ────────────────────── -->
      <div v-show="!cleanCanvasMode" class="absolute bottom-6 left-4 z-20 hidden md:block">
        <div class="bg-white/95 backdrop-blur-md border border-geonusa-border rounded-2xl shadow-md p-2.5 text-2xs max-w-sm text-geonusa-text">
          <div class="flex items-center justify-between gap-3 pb-1 border-b border-geonusa-border text-3xs font-bold text-geonusa-primary uppercase tracking-wider font-mono">
            <span class="flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-geonusa-accent"></span>
              Legenda Geospasial
            </span>
            <span class="text-geonusa-muted">EPSG:4326</span>
          </div>
          <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 pt-1.5 text-3xs">
            <div class="flex items-center gap-1.5">
              <span class="w-3.5 h-0.5 bg-red-500 border-t border-dashed border-red-400"></span>
              <span class="text-geonusa-text truncate">Busur Magma Aktif</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#82B82E] border border-[#0B2522]"></span>
              <span class="text-geonusa-text truncate font-bold">PLTP Operasional</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-xs bg-[#82B82E] border border-[#82B82E]"></span>
              <span class="text-geonusa-text truncate">Batas Konsesi WKP</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#ea580c]"></span>
              <span class="text-geonusa-text truncate">Manifestasi Termal</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#4B9B1C]"></span>
              <span class="text-geonusa-text truncate">Sumur PTS / Eksplorasi</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#a855f7]"></span>
              <span class="text-geonusa-text truncate">Survei MT & Geofisika</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ─── 7. Bottom-Right Floating Controls (Basemap & Zoom) ───────────── -->
      <div v-show="!cleanCanvasMode" class="absolute bottom-6 right-4 z-20 flex flex-col items-end gap-2.5">
        <!-- Navigation & Zoom Button Group -->
        <div class="flex flex-col bg-white/95 backdrop-blur-md rounded-2xl border border-geonusa-border shadow-md overflow-hidden text-geonusa-text">
          <button
            type="button"
            @click="map?.zoomIn()"
            class="p-2 hover:bg-geonusa-bg text-geonusa-text hover:text-geonusa-primary transition-colors border-b border-geonusa-border"
            title="Perbesar Peta (+)"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
          </button>
          <button
            type="button"
            @click="map?.zoomOut()"
            class="p-2 hover:bg-geonusa-bg text-geonusa-text hover:text-geonusa-primary transition-colors border-b border-geonusa-border"
            title="Perkecil Peta (-)"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
            </svg>
          </button>
          <button
            type="button"
            @click="resetMap"
            class="p-2 hover:bg-geonusa-bg text-geonusa-text hover:text-geonusa-primary transition-colors"
            title="Reset Tampilan Seluruh Nusantara"
          >
            <svg class="w-4 h-4 text-geonusa-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
          </button>
        </div>

        <!-- Floating Basemap Switcher Pill -->
        <div class="flex items-center p-1 bg-white/95 backdrop-blur-md rounded-2xl border border-geonusa-border shadow-lg text-xs font-semibold text-geonusa-muted gap-0.5">
          <button
            type="button"
            @click="switchBasemap('atlas')"
            :class="[
              'px-3 py-1.5 rounded-xl transition-all text-2xs font-bold',
              currentBasemap === 'atlas'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'hover:text-geonusa-primary hover:bg-black/5'
            ]"
            title="Peta Atlas Resmi Nusantara"
          >
            Atlas RI
          </button>
          <button
            type="button"
            @click="switchBasemap('topo')"
            :class="[
              'px-3 py-1.5 rounded-xl transition-all text-2xs font-bold',
              currentBasemap === 'topo'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'hover:text-geonusa-primary hover:bg-black/5'
            ]"
            title="Peta Topografi & Kontur ESDM"
          >
            Topografi
          </button>
          <button
            type="button"
            @click="switchBasemap('satellite')"
            :class="[
              'px-3 py-1.5 rounded-xl transition-all text-2xs font-bold',
              currentBasemap === 'satellite'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'hover:text-geonusa-primary hover:bg-black/5'
            ]"
            title="Citra Satelit Resolusi Tinggi"
          >
            Satelit
          </button>
          <button
            type="button"
            @click="switchBasemap('dark')"
            :class="[
              'px-3 py-1.5 rounded-xl transition-all text-2xs font-bold',
              currentBasemap === 'dark'
                ? 'bg-geonusa-primary text-white shadow-xs'
                : 'hover:text-geonusa-primary hover:bg-black/5'
            ]"
            title="Mode Gelap Analitik"
          >
            Dark
          </button>
        </div>
      </div>

        <!-- ─── Right Slide-Over Detail Drawer (WKP & PLTP Intelligence) ───── -->
        <transition
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="translate-x-full opacity-0"
          enter-to-class="translate-x-0 opacity-100"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="translate-x-0 opacity-100"
          leave-to-class="translate-x-full opacity-0"
        >
          <div
            v-if="selectedWkp || selectedFeature"
            class="absolute top-4 right-4 bottom-4 w-[390px] max-w-[calc(100vw-2rem)] bg-white/95 backdrop-blur-md border border-gn-border rounded-2xl shadow-gn-lg z-30 flex flex-col overflow-hidden"
          >
            <!-- Drawer Header -->
            <div class="p-4 border-b border-geonusa-border bg-geonusa-primary text-white flex items-start justify-between">
              <div class="min-w-0 pr-2">
                <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                  <span
                    v-if="selectedFeature?.feature_type === 'power_plant'"
                    class="text-2xs font-bold px-2 py-0.5 rounded bg-geonusa-accent text-white font-mono shadow-xs"
                  >
                    ⚡ PLTP OPERASIONAL
                  </span>
                  <GNBadge v-else-if="selectedWkp?.development_status" :status="selectedWkp.development_status" />
                  
                  <span class="text-2xs font-semibold px-2 py-0.5 rounded bg-geonusa-teal/80 text-geonusa-accent border border-geonusa-teal font-mono">
                    {{ selectedWkp?.verification_status || 'Official' }}
                  </span>
                </div>

                <h3 class="text-base font-bold text-white leading-tight truncate" :title="selectedFeature?.name || selectedWkp?.name">
                  {{ selectedFeature?.name || selectedWkp?.name }}
                </h3>
                <p class="text-2xs text-slate-300 font-mono mt-0.5">
                  {{ selectedFeature?.code || selectedWkp?.code || 'ESDM-TERVERIFIKASI' }}
                </p>
              </div>

              <button
                @click="clearSelection"
                class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-white/10 transition-colors"
                title="Tutup Panel"
              >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Tab Navigation (Overview, Facilities, Provenance) -->
            <div class="flex border-b border-geonusa-border bg-white text-xs font-medium">
              <button
                @click="activeTab = 'overview'"
                :class="['flex-1 py-2 text-center border-b-2 transition-colors', activeTab === 'overview' ? 'border-geonusa-accent text-geonusa-primary font-bold' : 'border-transparent text-geonusa-muted hover:text-geonusa-text']"
              >
                Ringkasan
              </button>
              <button
                @click="activeTab = 'facilities'"
                :class="['flex-1 py-2 text-center border-b-2 transition-colors', activeTab === 'facilities' ? 'border-geonusa-accent text-geonusa-primary font-bold' : 'border-transparent text-geonusa-muted hover:text-geonusa-text']"
              >
                Fasilitas
              </button>
              <button
                @click="activeTab = 'provenance'"
                :class="['flex-1 py-2 text-center border-b-2 transition-colors', activeTab === 'provenance' ? 'border-geonusa-accent text-geonusa-primary font-bold' : 'border-transparent text-geonusa-muted hover:text-geonusa-text']"
              >
                Provenansi
              </button>
            </div>

            <!-- Drawer Scrollable Body -->
            <div class="flex-1 p-4 overflow-y-auto space-y-4 text-xs scrollbar-thin">
              
              <!-- Tab 1: Overview -->
              <div v-if="activeTab === 'overview'" class="space-y-4">
                
                <!-- Real Verified Photograph Banner -->
                <div v-if="selectedFeature?.image_url || selectedWkp?.image_url" class="relative rounded-xl overflow-hidden border border-gn-border shadow-xs bg-[#0B1712] group">
                  <img
                    :src="selectedFeature?.image_url || selectedWkp?.image_url"
                    :alt="selectedFeature?.name || selectedWkp?.name"
                    class="w-full h-40 object-cover transition-transform duration-500 group-hover:scale-105"
                  />
                  <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                  <div class="absolute bottom-2.5 left-3 right-3 text-white">
                    <p class="text-xs font-bold leading-tight drop-shadow">{{ selectedFeature?.image_caption || selectedWkp?.image_caption || selectedFeature?.name || selectedWkp?.name }}</p>
                    <div class="flex items-center justify-between text-3xs text-white/80 mt-1">
                      <span class="truncate max-w-[210px]" :title="selectedFeature?.image_source || selectedWkp?.image_source">📷 {{ selectedFeature?.image_source || selectedWkp?.image_source || 'Dokumentasi Resmi' }}</span>
                      <span class="bg-black/40 px-1.5 py-0.5 rounded text-emerald-300 font-semibold border border-emerald-500/30">ESDM Terverifikasi</span>
                    </div>
                  </div>
                </div>
                
                <!-- Special PLTP Highlight Card (when a power plant is selected) -->
                <div v-if="selectedFeature?.feature_type === 'power_plant'" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1.5">
                  <div class="flex items-center justify-between">
                    <span class="text-2xs font-bold text-emerald-900 uppercase tracking-wider">Kapasitas Terpasang:</span>
                    <span class="text-sm font-extrabold text-emerald-950 font-mono">⚡ {{ selectedFeature.installed_capacity_mw }} MW</span>
                  </div>
                  <div class="text-2xs text-emerald-800">
                    Lokasi: <strong>{{ selectedFeature.location_label }}</strong> &middot; WKP: <strong>{{ selectedWkp?.name }}</strong>
                  </div>
                </div>

                <!-- Polygon Digitization Notice (if polygon boundary is unavailable) -->
                <div
                  v-if="selectedWkp && !selectedWkp.has_polygon"
                  class="p-3 rounded-xl bg-amber-50/90 border border-amber-200 text-amber-900 space-y-1"
                >
                  <div class="flex items-center gap-1.5 font-bold text-2xs text-amber-800">
                    <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Batas Polygon Sedang Proses Digitalisasi</span>
                  </div>
                  <p class="text-3xs text-amber-700 leading-relaxed">
                    Batas polygon konsesi resmi untuk wilayah ini sedang dalam tahap digitalisasi & verifikasi georeferensi oleh Ditjen EBTKE Kementerian ESDM. Untuk sementara, lokasi ditandai melalui koordinat centroid resmi.
                  </p>
                </div>

                <!-- Key Metrics Grid -->
                <div v-if="selectedWkp" class="grid grid-cols-2 gap-2 text-center">
                  <div class="p-2.5 rounded-xl border border-gn-border bg-white shadow-xs">
                    <span class="text-3xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Potensi Teruji</span>
                    <span class="text-base font-bold text-gn-deep-forest font-mono">
                      {{ selectedWkp.proven_potential_mwe ? `${selectedWkp.proven_potential_mwe} MWe` : '—' }}
                    </span>
                  </div>
                  <div class="p-2.5 rounded-xl border border-gn-border bg-white shadow-xs">
                    <span class="text-3xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Kapasitas PLTP</span>
                    <span class="text-base font-bold text-emerald-700 font-mono">
                      {{ selectedWkp.installed_capacity_mw ? `${selectedWkp.installed_capacity_mw} MW` : (selectedWkp.power_plants_count ? 'Aktif' : '0 MW') }}
                    </span>
                  </div>
                  <div class="p-2.5 rounded-xl border border-gn-border bg-white shadow-xs">
                    <span class="text-3xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Luas Wilayah</span>
                    <span class="text-sm font-bold text-gn-text font-mono">
                      {{ selectedWkp.area_km2 ? `${selectedWkp.area_km2} km²` : '—' }}
                    </span>
                  </div>
                  <div class="p-2.5 rounded-xl border border-gn-border bg-white shadow-xs">
                    <span class="text-3xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Elevasi Rata-rata</span>
                    <span class="text-sm font-bold text-gn-text font-mono">
                      {{ selectedWkp.elevation_m ? `${selectedWkp.elevation_m} mdpl` : '—' }}
                    </span>
                  </div>
                </div>

                <!-- Location Info -->
                <div v-if="selectedWkp" class="p-3 rounded-xl bg-gn-bg border border-gn-border space-y-1.5 text-2xs">
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Provinsi:</span>
                    <span class="font-bold text-gn-text">{{ selectedWkp.province }}</span>
                  </div>
                  <div class="flex justify-between" v-if="selectedWkp.regency">
                    <span class="text-gn-text-secondary">Kabupaten / Kota:</span>
                    <span class="font-semibold text-gn-text">{{ selectedWkp.regency }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Grup Kepulauan:</span>
                    <span class="font-semibold text-gn-text">{{ selectedWkp.island }}</span>
                  </div>
                  <div class="flex justify-between" v-if="selectedWkp.latitude && selectedWkp.longitude">
                    <span class="text-gn-text-secondary">Koordinat Centroid:</span>
                    <span class="font-mono text-gn-text">{{ Number(selectedWkp.latitude).toFixed(4) }}°, {{ Number(selectedWkp.longitude).toFixed(4) }}°</span>
                  </div>
                </div>

                <!-- Reservoir Type -->
                <div v-if="selectedWkp?.reservoir_type" class="space-y-1">
                  <span class="text-3xs font-bold text-gn-text-secondary uppercase tracking-wider block">Karakteristik Reservoir</span>
                  <div class="p-2.5 rounded-xl bg-gn-soft border border-gn-border text-gn-deep-forest font-medium text-2xs">
                    {{ selectedWkp.reservoir_type }}
                  </div>
                </div>

                <!-- Developers & Operators -->
                <div v-if="selectedWkp" class="space-y-1.5">
                  <span class="text-3xs font-bold text-gn-text-secondary uppercase tracking-wider block">Pengembang & Pemegang Izin</span>
                  <div class="p-3 rounded-xl border border-gn-border bg-white space-y-2 text-2xs">
                    <div class="flex justify-between items-start gap-2">
                      <span class="text-gn-text-secondary">Pengembang:</span>
                      <span class="font-bold text-gn-text text-right">{{ selectedWkp.developer_name || 'Dalam Proses Penugasan / Lelang' }}</span>
                    </div>
                    <div class="flex justify-between items-start gap-2 pt-1 border-t border-gn-border">
                      <span class="text-gn-text-secondary">Operator:</span>
                      <span class="font-bold text-gn-text text-right">{{ selectedWkp.operator_name || 'PT Pertamina Geothermal Energy Tbk' }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Tab 2: Inventory & Facilities -->
              <div v-else-if="activeTab === 'facilities'" class="space-y-3">
                <span class="text-3xs font-bold text-gn-text-secondary uppercase tracking-wider block">Fitur Lapangan Terkatalog</span>

                <div v-if="selectedWkp" class="grid grid-cols-2 gap-2 text-2xs">
                  <div class="p-3 rounded-xl border border-gn-border bg-white flex items-center justify-between">
                    <span class="text-gn-text-secondary">Lapangan</span>
                    <span class="font-mono font-bold text-gn-text">{{ selectedWkp.fields_count || 1 }}</span>
                  </div>
                  <div class="p-3 rounded-xl border border-gn-border bg-white flex items-center justify-between">
                    <span class="text-gn-text-secondary">Sumur Dalam</span>
                    <span class="font-mono font-bold text-gn-text">{{ selectedWkp.wells_count || 1 }}</span>
                  </div>
                  <div class="p-3 rounded-xl border border-gn-border bg-white flex items-center justify-between">
                    <span class="text-gn-text-secondary">Unit PLTP</span>
                    <span class="font-mono font-bold text-gn-text">{{ selectedWkp.power_plants_count || 1 }}</span>
                  </div>
                  <div class="p-3 rounded-xl border border-gn-border bg-white flex items-center justify-between">
                    <span class="text-gn-text-secondary">Manifestasi</span>
                    <span class="font-mono font-bold text-gn-text">{{ selectedWkp.manifestations_count || 1 }}</span>
                  </div>
                </div>

                <div v-if="selectedWkp" class="p-3 rounded-xl bg-gn-bg border border-gn-border space-y-2 text-2xs">
                  <div class="flex justify-between items-center">
                    <span class="text-gn-text-secondary">Publikasi Riset Ilmiah:</span>
                    <span class="font-bold text-gn-text">{{ selectedWkp.research_count || 0 }} Makalah</span>
                  </div>
                  <div class="flex justify-between items-center">
                    <span class="text-gn-text-secondary">Dataset Spasial / Teknis:</span>
                    <span class="font-bold text-gn-text">{{ selectedWkp.datasets_count || 0 }} Tersedia</span>
                  </div>
                </div>

                <!-- Guidance tip -->
                <p class="text-3xs text-gn-text-secondary leading-relaxed p-2.5 rounded-lg bg-emerald-50/50 border border-emerald-100">
                  Aktifkan preset layer &ldquo;PLTP&rdquo; atau &ldquo;Geologi&rdquo; pada panel kontrol kiri untuk meninjau sebaran spasial sumur dan manifestasi di wilayah ini.
                </p>
              </div>

              <!-- Tab 3: Provenance & Data Integrity -->
              <div v-else-if="activeTab === 'provenance'" class="space-y-3 text-2xs">
                <span class="text-3xs font-bold text-gn-text-secondary uppercase tracking-wider block">Integritas Data & Geospasial</span>

                <div v-if="selectedWkp" class="p-3 rounded-xl border border-gn-border bg-white space-y-2">
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Rujukan Sumber Data:</span>
                    <span class="font-bold text-gn-text">{{ selectedWkp.data_source || 'Ditjen EBTKE Kementerian ESDM RI' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Tingkat Verifikasi:</span>
                    <span class="font-mono text-gn-deep-forest font-bold uppercase">{{ selectedWkp.verification_status || 'Official' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-gn-text-secondary">Sistem Proyeksi (CRS):</span>
                    <span class="font-mono text-gn-text font-bold">EPSG:4326 (WGS 84)</span>
                  </div>
                  <div class="flex justify-between items-center">
                    <span class="text-gn-text-secondary">Status Geometri Spasial:</span>
                    <span :class="['font-bold', selectedWkp.has_polygon ? 'text-emerald-700' : 'text-amber-700']">
                      {{ selectedWkp.has_polygon ? 'Polygon Resmi Terverifikasi' : 'Digitalisasi Polygon EBTKE' }}
                    </span>
                  </div>
                </div>

                <div class="p-3 rounded-xl bg-gn-bg border border-gn-border text-3xs text-gn-text-secondary space-y-1 leading-relaxed">
                  <p class="font-semibold text-gn-text">Prinsip Provenansi GEONUSA:</p>
                  <p>Seluruh polygon konsesi dan titik koordinat merujuk pada Surat Keputusan Penetapan Wilayah Kerja Panas Bumi oleh Menteri ESDM Republik Indonesia.</p>
                </div>
              </div>
            </div>

            <!-- Drawer Footer Action -->
            <div class="p-4 border-t border-geonusa-border bg-white shrink-0">
              <Link :href="'/wkp/' + (selectedWkp?.slug || selectedFeature?.wkp_slug || 'wkp-kamojang-darajat')" class="block w-full">
                <GNButton variant="accent" size="md" class="w-full font-bold flex items-center justify-center gap-1.5 shadow-md">
                  Buka Dossier WKP Lengkap &rarr;
                </GNButton>
              </Link>
            </div>
          </div>
        </transition>
      </div>
  </PublicLayout>
</template>
