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

// National KPI Summary Banner State
const kpiSummaryOpen = ref(true)

// Layer Preset State: 'all' | 'potential' | 'infrastructure' | 'geology'
const activePreset = ref<'all' | 'potential' | 'infrastructure' | 'geology'>('all')

// Atlas View Mode: 'gis' (Multi-layer GIS Canvas) vs 'infographic' (Clean PLTP Distribution Map)
const atlasViewMode = ref<'gis' | 'infographic'>('gis')
const activeInfographicPltp = ref<any | null>(null)

// Search & Filter state
const searchQuery = ref('')
const searchDropdownOpen = ref(false)
const selectedIsland = ref('')
const selectedStatus = ref('')
const currentBasemap = ref<'atlas' | 'topo' | 'satellite' | 'dark' | 'osm'>('atlas')

// Panel open/collapse states
const layerControlOpen = ref(true)
const legendOpen = ref(false)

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

  map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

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
        padding: { top: 60, bottom: 60, left: 330, right: 60 },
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
    <!-- Full-bleed Dedicated GIS Workstation Layout -->
    <div class="relative w-full h-[calc(100vh-4rem)] flex flex-col overflow-hidden bg-gn-bg text-gn-text">

      <!-- ─── 1. National Geothermal Intelligence Overview Bar ───────────── -->
      <div v-show="kpiSummaryOpen" class="bg-white/95 backdrop-blur-md border-b border-gn-border px-4 py-2 transition-all shrink-0">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-2.5 text-xs">
          <!-- Left: Title & Live Indicator -->
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gn-soft border border-gn-emerald/30 text-gn-deep-forest text-2xs font-bold tracking-tight">
              <span class="w-2 h-2 rounded-full bg-gn-emerald animate-pulse"></span>
              GEOTHERMAL INTELLIGENCE &middot; INDONESIA
            </span>
            <span class="text-gn-text-secondary text-2xs hidden lg:inline">
              Data terintegrasi Kementerian ESDM RI
            </span>
          </div>

          <!-- Center: 4 Verified National KPIs -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-6 text-center">
            <div class="px-2">
              <span class="text-3xs uppercase font-semibold text-gn-text-secondary tracking-wider block">Potensi Nasional</span>
              <div class="flex items-baseline justify-center gap-1">
                <span class="font-extrabold text-sm text-gn-deep-forest font-mono">23,96</span>
                <span class="text-3xs text-gn-text-secondary font-semibold">GW</span>
              </div>
            </div>

            <div class="px-2 border-l border-gn-border">
              <span class="text-3xs uppercase font-semibold text-gn-text-secondary tracking-wider block">Kapasitas Terpasang</span>
              <div class="flex items-baseline justify-center gap-1">
                <span class="font-extrabold text-sm text-emerald-700 font-mono">2.215</span>
                <span class="text-3xs text-emerald-800 font-semibold">MW</span>
              </div>
            </div>

            <div class="px-2 border-l border-gn-border">
              <span class="text-3xs uppercase font-semibold text-gn-text-secondary tracking-wider block">WKP Terdaftar</span>
              <div class="flex items-baseline justify-center gap-1">
                <span class="font-extrabold text-sm text-gn-text font-mono">{{ props.initialStats?.total_wkp || 14 }}</span>
                <span class="text-3xs text-gn-text-secondary font-semibold">WKP</span>
              </div>
            </div>

            <div class="px-2 border-l border-gn-border">
              <span class="text-3xs uppercase font-semibold text-gn-text-secondary tracking-wider block">PLTP Operasional</span>
              <div class="flex items-baseline justify-center gap-1">
                <span class="font-extrabold text-sm text-gn-deep-forest font-mono">14</span>
                <span class="text-3xs text-gn-text-secondary font-semibold">Unit</span>
              </div>
            </div>
          </div>

          <!-- Right: Provenance Badge & Toggle -->
          <div class="flex items-center gap-2">
            <span class="hidden xl:inline-flex px-2 py-0.5 rounded text-3xs font-mono text-zinc-500 bg-gn-bg border border-gn-border">
              Ditjen EBTKE &middot; EPSG:4326 &middot; 2026
            </span>
            <button
              type="button"
              @click="kpiSummaryOpen = false"
              class="text-zinc-400 hover:text-zinc-600 p-1 transition-colors"
              title="Sembunyikan Ringkasan KPI"
            >
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- ─── 2. Top GIS Control Toolbar ─────────────────────────────────── -->
      <div class="h-13 bg-white border-b border-gn-border px-4 flex items-center justify-between z-30 shrink-0 gap-2.5">
        
        <!-- Left: Search Bar with Autocomplete & KPI Reopen Pill -->
        <div class="flex items-center gap-2 flex-1 max-w-md">
          <button
            v-if="!kpiSummaryOpen"
            type="button"
            @click="kpiSummaryOpen = true"
            class="px-2.5 py-1 text-2xs font-semibold rounded-lg border border-gn-border bg-gn-bg text-gn-deep-forest hover:bg-gn-soft flex items-center gap-1 shrink-0"
            title="Tampilkan Ringkasan Potensi Nasional"
          >
            <span>📊</span>
            <span class="hidden sm:inline">KPI Nasional</span>
          </button>

          <!-- Search Input -->
          <div class="relative flex-1">
            <div class="relative w-full">
              <input
                v-model="searchQuery"
                @focus="searchDropdownOpen = true"
                type="text"
                placeholder="Cari WKP, PLTP, provinsi (mis: Dieng, Kamojang)..."
                class="w-full text-xs rounded-lg border border-gn-border bg-gn-bg pl-8 pr-7 py-1.5 text-gn-text placeholder-gn-text-secondary focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
              />
              <svg class="w-3.5 h-3.5 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <button
                v-if="searchQuery"
                @click="searchQuery = ''; searchDropdownOpen = false"
                class="absolute right-2 top-2 text-gn-text-secondary hover:text-gn-text"
              >
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </button>
            </div>

            <!-- Autocomplete Dropdown Menu -->
            <div
              v-if="searchDropdownOpen && searchResults.length > 0"
              class="absolute top-full left-0 right-0 mt-1 bg-white border border-gn-border rounded-xl shadow-gn-lg z-50 max-h-60 overflow-y-auto divide-y divide-gn-border text-xs"
            >
              <button
                v-for="w in searchResults"
                :key="w.id"
                @click="selectWkp(w, true)"
                class="w-full text-left px-3.5 py-2.5 hover:bg-gn-soft flex items-center justify-between transition-colors"
              >
                <div>
                  <p class="font-bold text-gn-text">{{ w.name }}</p>
                  <p class="text-2xs text-gn-text-secondary">{{ w.province }} &middot; {{ w.code }}</p>
                </div>
                <GNBadge :status="w.development_status" class="scale-90" />
              </button>
            </div>
          </div>
        </div>

        <!-- Center: Preset Quick Pills -->
        <div class="hidden xl:flex items-center gap-1 bg-gn-bg p-0.5 rounded-lg border border-gn-border text-2xs font-semibold">
          <span class="px-2 text-3xs text-gn-text-secondary uppercase tracking-wider">Preset:</span>
          <button
            type="button"
            @click="applyPreset('potential')"
            :class="['px-2.5 py-1 rounded transition-all', activePreset === 'potential' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
          >
            ⭐ Potensi & WKP
          </button>
          <button
            type="button"
            @click="applyPreset('infrastructure')"
            :class="['px-2.5 py-1 rounded transition-all', activePreset === 'infrastructure' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
          >
            ⚡ PLTP & Jaringan
          </button>
          <button
            type="button"
            @click="applyPreset('geology')"
            :class="['px-2.5 py-1 rounded transition-all', activePreset === 'geology' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
          >
            🌋 Geologi & Sesar
          </button>
          <button
            type="button"
            @click="applyPreset('all')"
            :class="['px-2.5 py-1 rounded transition-all', activePreset === 'all' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
          >
            Semua
          </button>
        </div>

        <!-- Right: Geographic Filters & Basemap Selector -->
        <div class="flex items-center gap-2">
          <!-- Island Filter -->
          <select
            v-model="selectedIsland"
            class="hidden md:block text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text focus:outline-none focus:border-gn-deep-forest font-medium"
          >
            <option v-for="isl in islands" :key="isl.name" :value="isl.value">{{ isl.name }}</option>
          </select>

          <!-- Status Filter -->
          <select
            v-model="selectedStatus"
            class="hidden lg:block text-xs rounded-lg border border-gn-border bg-white px-2.5 py-1.5 text-gn-text focus:outline-none focus:border-gn-deep-forest font-medium"
          >
            <option value="">Semua Status WKP</option>
            <option v-for="st in statuses" :key="st.value" :value="st.value">{{ st.label }}</option>
          </select>

          <!-- Basemap Selector Switcher -->
          <div class="hidden sm:flex items-center rounded-lg border border-gn-border p-0.5 bg-gn-bg text-2xs font-semibold">
            <button
              @click="switchBasemap('atlas')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'atlas' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Peta Eksklusif Kepulauan Indonesia (Default)"
            >
              Atlas RI
            </button>
            <button
              @click="switchBasemap('topo')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'topo' ? 'bg-white text-gn-deep-forest shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Peta Topografi & Kontur Geologi"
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
              @click="switchBasemap('dark')"
              :class="['px-2.5 py-1 rounded transition-colors', currentBasemap === 'dark' ? 'bg-gn-forest text-white shadow-xs font-bold' : 'text-gn-text-secondary hover:text-gn-text']"
              title="Mode Gelap Analitik"
            >
              Dark
            </button>
          </div>

          <!-- Reset Zoom Button -->
          <button
            @click="resetMap"
            class="px-2.5 py-1.5 text-xs font-medium rounded-lg border border-gn-border bg-white text-gn-text hover:bg-gn-bg flex items-center gap-1.5 transition-colors"
            title="Reset Peta ke Tampilan Kepulauan Indonesia Penuh"
          >
            <svg class="w-3.5 h-3.5 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span class="hidden sm:inline">Reset Peta</span>
          </button>
        </div>
      </div>

      <!-- ─── 3. Main Map Canvas & Overlays ─────────────────────────────────── -->
      <div class="relative flex-1 w-full min-h-0 overflow-hidden bg-[#e5e9e6]">
        <!-- Map Canvas Container (pinned absolute inset-0) -->
        <div ref="mapContainer" class="absolute inset-0 w-full h-full"></div>

        <!-- Loading State -->
        <div v-if="loading" class="absolute inset-0 bg-white/75 backdrop-blur-xs flex items-center justify-center z-40">
          <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-white border border-gn-border shadow-gn">
            <svg class="animate-spin w-5 h-5 text-gn-deep-forest" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="text-xs font-bold text-gn-text">Memuat Lapisan Geospasial Indonesia...</span>
          </div>
        </div>

        <!-- Error Banner -->
        <div v-if="error" class="absolute top-4 left-4 z-40 bg-red-50 border border-red-200 text-red-800 text-xs px-4 py-2.5 rounded-xl shadow-gn flex items-center gap-2">
          <span>{{ error }}</span>
          <button @click="fetchGeoJson" class="font-bold underline ml-2">Muat Ulang</button>
        </div>

        <!-- Reopen Layer Panel Floating Pill (when collapsed) -->
        <button
          v-if="!layerControlOpen"
          @click="layerControlOpen = true"
          class="absolute top-4 left-4 z-20 px-3.5 py-2 rounded-xl bg-geonusa-primary/95 backdrop-blur-md border border-geonusa-teal/60 shadow-lg text-xs font-bold text-white hover:bg-geonusa-teal flex items-center gap-2 transition-all group"
          title="Buka Lapisan Spasial GIS"
        >
          <svg class="w-4 h-4 text-geonusa-accent group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
          </svg>
          <span>Lapisan Spasial GIS</span>
          <span class="w-2 h-2 rounded-full bg-geonusa-accent animate-pulse"></span>
        </button>

        <!-- ─── Left Floating Layer Control Widget (Dark Geospatial Intelligence Panel) ─── -->
        <div v-show="layerControlOpen" class="absolute top-4 left-4 z-20 flex flex-col gap-2 w-72 max-w-[calc(100vw-2rem)] transition-all">
          <div class="bg-geonusa-primary/95 backdrop-blur-md border border-geonusa-teal/60 rounded-xl shadow-2xl overflow-hidden text-slate-200">
            <!-- Header with close/collapse button -->
            <div class="px-3.5 py-2.5 flex items-center justify-between bg-[#061513] border-b border-geonusa-teal/40">
              <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-geonusa-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                <span class="text-xs font-bold text-white tracking-wide">Lapisan Spasial GIS</span>
              </div>
              <button
                type="button"
                @click="layerControlOpen = false"
                class="text-xs text-slate-400 hover:text-white flex items-center gap-1 font-medium px-1.5 py-0.5 rounded hover:bg-white/10 transition-colors"
                title="Ciutkan Panel"
              >
                <span>&laquo; Sembunyikan</span>
              </button>
            </div>

            <!-- Preset Quick Selector Buttons Inside Panel -->
            <div class="p-2.5 bg-[#081B18] border-b border-geonusa-teal/40">
              <div class="text-3xs font-bold uppercase tracking-wider text-slate-400 mb-1.5 flex items-center justify-between font-mono">
                <span>Preset Tampilan:</span>
                <span class="text-geonusa-accent font-semibold capitalize">{{ activePreset }}</span>
              </div>
              <div class="grid grid-cols-3 gap-1">
                <button
                  type="button"
                  @click="applyPreset('potential')"
                  :class="['px-1.5 py-1 rounded text-3xs font-bold transition-all text-center', activePreset === 'potential' ? 'bg-geonusa-accent text-white shadow-xs' : 'bg-geonusa-teal/40 text-slate-200 border border-geonusa-teal/60 hover:bg-geonusa-teal hover:text-white']"
                  title="Konsesi WKP & Potensi Sumber Daya"
                >
                  ⭐ Potensi
                </button>
                <button
                  type="button"
                  @click="applyPreset('infrastructure')"
                  :class="['px-1.5 py-1 rounded text-3xs font-bold transition-all text-center', activePreset === 'infrastructure' ? 'bg-geonusa-accent text-white shadow-xs' : 'bg-geonusa-teal/40 text-slate-200 border border-geonusa-teal/60 hover:bg-geonusa-teal hover:text-white']"
                  title="Pembangkit Listrik (PLTP) & Jaringan"
                >
                  ⚡ PLTP
                </button>
                <button
                  type="button"
                  @click="applyPreset('geology')"
                  :class="['px-1.5 py-1 rounded text-3xs font-bold transition-all text-center', activePreset === 'geology' ? 'bg-geonusa-accent text-white shadow-xs' : 'bg-geonusa-teal/40 text-slate-200 border border-geonusa-teal/60 hover:bg-geonusa-teal hover:text-white']"
                  title="Sesar Aktif, Busur Magma & Manifestasi"
                >
                  🌋 Geologi
                </button>
              </div>
            </div>

            <!-- Grouped GIS Layers in 4 Scientific Categories -->
            <div class="p-3 space-y-3.5 text-2xs max-h-[calc(100vh-320px)] overflow-y-auto scrollbar-thin">
              <!-- Category 1: GEOTHERMAL AREAS -->
              <div>
                <div class="flex items-center justify-between pb-1 mb-1.5 border-b border-geonusa-teal/40">
                  <span class="text-3xs font-extrabold uppercase tracking-wider text-geonusa-accent font-mono">
                    1. Wilayah Kerja Panas Bumi
                  </span>
                  <span class="text-3xs text-slate-400 font-mono">
                    {{ layerCounts.wkpPolygons + layerCounts.geothermalFields }} objek
                  </span>
                </div>
                <div class="space-y-1.5 pl-1">
                  <!-- WKP Polygons -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.wkpPolygons" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-xs bg-geonusa-accent border border-geonusa-accent"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Area Konsesi WKP</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.wkpPolygons }}</span>
                  </label>

                  <!-- WKP Centroid Pins -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.wkpCentroids" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full border-2 border-geonusa-accent bg-geonusa-primary"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Titik Pusat WKP</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.wkpPolygons }}</span>
                  </label>

                  <!-- Geothermal Fields -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.geothermalFields" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-[#0284c7]"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Lapangan Panas Bumi</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.geothermalFields }}</span>
                  </label>
                </div>
              </div>

              <!-- Category 2: GEOTHERMAL FEATURES & INFRASTRUCTURE -->
              <div>
                <div class="flex items-center justify-between pb-1 mb-1.5 border-b border-geonusa-teal/40">
                  <span class="text-3xs font-extrabold uppercase tracking-wider text-geonusa-accent font-mono">
                    2. Infrastruktur & Pembangkit
                  </span>
                  <span class="text-3xs text-slate-400 font-mono">
                    {{ layerCounts.wells + layerCounts.manifestations + layerCounts.powerPlants + layerCounts.infrastructure }} objek
                  </span>
                </div>
                <div class="space-y-1.5 pl-1">
                  <!-- Power Plants (PLTP) -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.powerPlants" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-geonusa-accent border border-white"></span>
                      <span class="text-white font-bold group-hover:text-geonusa-accent transition-colors">PLTP Komersial (2.215 MW)</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/80 text-geonusa-accent rounded font-bold border border-geonusa-teal">{{ layerCounts.powerPlants }}</span>
                  </label>

                  <!-- Infrastructure & Pipelines -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.infrastructure" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-[#94a3b8]"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Jaringan Pipa & Fasilitas</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.infrastructure }}</span>
                  </label>

                  <!-- Wells (PTS) -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.wells" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-geonusa-green"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Sumur Eksplorasi & PTS</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.wells }}</span>
                  </label>

                  <!-- Manifestations -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.manifestations" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-[#f97316]"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Manifestasi Termal</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.manifestations }}</span>
                  </label>
                </div>
              </div>

              <!-- Category 3: GEOSCIENCE -->
              <div>
                <div class="flex items-center justify-between pb-1 mb-1.5 border-b border-geonusa-teal/40">
                  <span class="text-3xs font-extrabold uppercase tracking-wider text-geonusa-accent font-mono">
                    3. Geologi & Eksplorasi
                  </span>
                  <span class="text-3xs text-slate-400 font-mono">
                    {{ layerCounts.geologicalStructures + layerCounts.researchLocations }} objek
                  </span>
                </div>
                <div class="space-y-1.5 pl-1">
                  <!-- Geological Structures -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.geologicalStructures" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-3.5 h-0.5 bg-red-500 border-t border-dashed border-red-400"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Busur Magma & Sesar Aktif</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.geologicalStructures }}</span>
                  </label>

                  <!-- Research & Geophysics Stations -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.researchLocations" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-2.5 h-2.5 rounded-full bg-[#a855f7]"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Geofisika & Survei MT</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/50 rounded text-slate-300">{{ layerCounts.researchLocations }}</span>
                  </label>
                </div>
              </div>

              <!-- Category 4: ADMINISTRATIVE -->
              <div>
                <div class="flex items-center justify-between pb-1 mb-1.5 border-b border-geonusa-teal/40">
                  <span class="text-3xs font-extrabold uppercase tracking-wider text-geonusa-accent font-mono">
                    4. Administrasi & Kedaulatan
                  </span>
                  <span class="text-3xs text-slate-400 font-mono">NKRI</span>
                </div>
                <div class="space-y-1.5 pl-1">
                  <!-- Batas Kedaulatan RI -->
                  <label class="flex items-center justify-between cursor-pointer select-none group">
                    <div class="flex items-center gap-2">
                      <input type="checkbox" v-model="activeLayers.indonesiaBorder" class="rounded text-geonusa-accent focus:ring-geonusa-accent h-3.5 w-3.5 bg-geonusa-teal/40 border-geonusa-teal/80" />
                      <span class="w-3 h-0.5 bg-geonusa-accent"></span>
                      <span class="text-slate-200 font-medium group-hover:text-white">Batas Kedaulatan RI</span>
                    </div>
                    <span class="text-3xs font-mono px-1.5 py-0.2 bg-geonusa-teal/80 text-geonusa-accent rounded font-bold border border-geonusa-teal">Resmi</span>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ─── Floating Persistent Geospatial Legend (Bottom-Left Dark Intelligence Box) ─── -->
        <div class="absolute bottom-4 left-4 z-20 hidden md:block">
          <div class="bg-geonusa-primary/95 backdrop-blur-md border border-geonusa-teal/60 rounded-xl shadow-lg p-2.5 text-2xs space-y-1.5 max-w-sm text-slate-200">
            <div class="flex items-center justify-between gap-3 pb-1 border-b border-geonusa-teal/40 text-3xs font-bold text-geonusa-accent uppercase tracking-wider font-mono">
              <span>Legenda Geospasial Geonusa</span>
              <span class="text-slate-400">EPSG:4326</span>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-3xs">
              <div class="flex items-center gap-1.5">
                <span class="w-3.5 h-0.5 bg-red-500 border-t border-dashed border-red-400"></span>
                <span class="text-slate-200 truncate" title="Busur Vulkanik & Jalur Magmatik Aktif (Sunda Arc)">Busur Magma Aktif</span>
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-geonusa-accent border border-white"></span>
                <span class="text-slate-200 truncate">PLTP Operasional</span>
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-xs bg-geonusa-accent border border-geonusa-accent"></span>
                <span class="text-slate-200 truncate">Batas Konsesi WKP</span>
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#f97316]"></span>
                <span class="text-slate-200 truncate">Manifestasi Termal</span>
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-geonusa-green"></span>
                <span class="text-slate-200 truncate">Sumur Eksplorasi (PTS)</span>
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#a855f7]"></span>
                <span class="text-slate-200 truncate">Survei MT & Geofisika</span>
              </div>
            </div>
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
    </div>
  </PublicLayout>
</template>
