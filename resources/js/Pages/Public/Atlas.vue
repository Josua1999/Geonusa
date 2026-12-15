<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted, computed, watch, nextTick } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import {
  FUEL_HEX_THEMES,
  HEX_ICON_SVG_PATH,
  LEGEND_PLANT_NODES,
  PLANT_COLORS,
  VOLT_COLORS,
  plantHexImageExpr,
  plantHexScaleExpr,
  registerAtlasMapImages,
  type GeneratorFuelKey,
} from '@/Utils/atlasMapStyles'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  initialStats?: {
    total_wkp: number
    operating_wkp_count?: number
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

// Hover Popup state (distinct pinned card for Power Grid elements)
let pinnedPowerPopup: maplibregl.Popup | null = null

// Accordion sections for Layer Control
const accordionOpen = ref({
  wkp: true,
  infrastructure: true,
  powerGrid: true,
  geology: false,
  admin: false,
})

// Layer Preset State: 'all' | 'potential' | 'infrastructure' | 'geology' | 'powergrid'
const activePreset = ref<'all' | 'potential' | 'infrastructure' | 'geology' | 'powergrid'>('all')

// Search & Filter state
const searchQuery = ref('')
const searchDropdownOpen = ref(false)
const selectedIsland = ref('')
const selectedStatus = ref('')
const selectedDeveloper = ref('')
const minCapacityMw = ref<number>(0)
const capacityThresholds = [0, 20, 50, 100, 200]
const currentBasemap = ref<'atlas' | 'topo' | 'satellite' | 'dark' | 'osm'>('atlas')

// Panel open/collapse states (progressive disclosure: start collapsed for clean view)
const filterActiveTab = ref<'wkp' | 'layers' | 'grid'>('wkp')
const layerControlOpen = ref(false)
const legendOpen = ref(false)

const toggleGeologyAll = () => {
  const anyOn = activeLayers.value.volcanicArcs || activeLayers.value.activeFaults
  const next = !anyOn
  activeLayers.value.volcanicArcs = next
  activeLayers.value.activeFaults = next
  activeLayers.value.geologicalStructures = true
}

const activeFiltersCount = computed(() => {
  let count = 0
  if (selectedIsland.value) count++
  if (selectedStatus.value) count++
  if (selectedDeveloper.value) count++
  if (minCapacityMw.value > 0) count++
  if (searchQuery.value.trim()) count++
  if (activePreset.value !== 'all') count++
  if (activeLayers.value.wkpPolygons) count++
  if (!activeLayers.value.pltpOperational) count++
  if (!activeLayers.value.wkpExploration) count++
  if (!activeLayers.value.volcanicArcs || !activeLayers.value.activeFaults) count++
  if (activeLayers.value.indonesiaBorder) count++
  if (activeLayers.value.powerGrid) count++
  return count
})

const PRESET_LABELS: Record<string, string> = {
  potential: 'Eksplorasi WKP',
  infrastructure: 'Fokus PLTP',
  geology: 'Geologi & Sesar',
  powergrid: 'Integrasi PLN',
}

const activeFilterChips = computed(() => {
  const chips: Array<{ key: string; label: string; clear: () => void }> = []
  if (activePreset.value !== 'all') {
    chips.push({
      key: 'preset',
      label: `Mode: ${PRESET_LABELS[activePreset.value] || activePreset.value}`,
      clear: () => applyPreset('all'),
    })
  }
  if (selectedIsland.value) {
    chips.push({
      key: 'island',
      label: `Pulau: ${selectedIsland.value}`,
      clear: () => { selectedIsland.value = '' },
    })
  }
  if (selectedStatus.value) {
    chips.push({
      key: 'status',
      label: `Status: ${getStatusLabel(selectedStatus.value)}`,
      clear: () => { selectedStatus.value = '' },
    })
  }
  if (selectedDeveloper.value) {
    chips.push({
      key: 'developer',
      label: `Operator: ${selectedDeveloper.value}`,
      clear: () => { selectedDeveloper.value = '' },
    })
  }
  if (minCapacityMw.value > 0) {
    chips.push({
      key: 'capacity',
      label: `Min: ${minCapacityMw.value}+ MW`,
      clear: () => { minCapacityMw.value = 0 },
    })
  }
  if (searchQuery.value.trim()) {
    chips.push({
      key: 'search',
      label: `Cari: "${searchQuery.value.trim()}"`,
      clear: () => { searchQuery.value = '' },
    })
  }
  if (activeLayers.value.wkpPolygons) {
    chips.push({
      key: 'poly',
      label: 'Polygon WKP',
      clear: () => { activeLayers.value.wkpPolygons = false },
    })
  }
  if (!activeLayers.value.pltpOperational) {
    chips.push({
      key: 'no-pltp',
      label: 'PLTP Tersembunyi',
      clear: () => {
        activeLayers.value.pltpOperational = true
        activeLayers.value.wkpCentroids = true
      },
    })
  }
  if (!activeLayers.value.wkpExploration) {
    chips.push({
      key: 'no-exp',
      label: 'Eksplorasi Tersembunyi',
      clear: () => {
        activeLayers.value.wkpExploration = true
        activeLayers.value.wkpCentroids = true
      },
    })
  }
  if (!activeLayers.value.volcanicArcs || !activeLayers.value.activeFaults) {
    chips.push({
      key: 'geo',
      label: !activeLayers.value.volcanicArcs && !activeLayers.value.activeFaults ? 'Geologi OFF' : 'Geologi Parsial',
      clear: () => {
        activeLayers.value.volcanicArcs = true
        activeLayers.value.activeFaults = true
        activeLayers.value.geologicalStructures = true
      },
    })
  }
  if (activeLayers.value.indonesiaBorder) {
    chips.push({
      key: 'border',
      label: 'Batas NKRI',
      clear: () => { activeLayers.value.indonesiaBorder = false },
    })
  }
  if (activeLayers.value.powerGrid) {
    chips.push({
      key: 'grid',
      label: 'Jaringan PLN',
      clear: () => { togglePowerGrid(false) },
    })
  }
  return chips
})

const INDONESIA_BOUNDS: [[number, number], [number, number]] = [
  [94.5, -11.5], // Barat Daya: Sabang / Rote Ndao
  [141.2, 6.2],  // Timur Laut: Miangas / Merauke
]

const fitAllIndonesia = (duration = 0) => {
  if (!map) return
  map.fitBounds(INDONESIA_BOUNDS, {
    padding: {
      top: 110,
      bottom: 70,
      left: layerControlOpen.value ? 330 : 50,
      right: 50,
    },
    duration,
    essential: true,
  })
}

const resetMap = () => {
  clearSelection()
  if (map) {
    fitAllIndonesia(1000)
  }
}

const resetFilters = () => {
  searchQuery.value = ''
  selectedIsland.value = ''
  selectedStatus.value = ''
  selectedDeveloper.value = ''
  minCapacityMw.value = 0
  activeGeneratorFuels.value = generatorFuelCatalog.map((f) => f.key)
  applyPreset('all')
  activeLayers.value.wkpPolygons = false
  activeLayers.value.indonesiaBorder = false
  activeLayers.value.gridPlanned = false
  activeLayers.value.gridPltpConnections = true
  resetMap()
}

// Independent Map Layers + National Power Grid & Indonesia Sovereignty Border
const activeLayers = ref({
  indonesiaBorder: false,
  wkpPolygons: false,
  wkpCentroids: true,
  pltpOperational: true,
  wkpExploration: true,
  geothermalFields: true,
  wells: true,
  manifestations: true,
  powerPlants: true,
  infrastructure: true,
  geologicalStructures: false,
  volcanicArcs: false,
  activeFaults: false,
  researchLocations: false,
  powerGrid: false,
  gridPltpConnections: true,
  grid500: true,
  grid275: true,
  grid150: true,
  grid70: true,
  gridPlanned: false,
  gridSubstations: true,
  gridGenerators: true,
})

// Palet & node heksagonal khas GEONUSA per teknologi pembangkit
const generatorFuelCatalog = reactive<Array<{
  key: GeneratorFuelKey
  label: string
  count: number
  color: string
  stroke: string
}>>([
  { key: 'geothermal', label: 'Panas Bumi (PLTP)', count: 0, color: FUEL_HEX_THEMES.geothermal.top, stroke: FUEL_HEX_THEMES.geothermal.bottom },
  { key: 'solar', label: 'Surya (PLTS)', count: 0, color: FUEL_HEX_THEMES.solar.top, stroke: FUEL_HEX_THEMES.solar.bottom },
  { key: 'coal', label: 'Batubara (PLTU)', count: 0, color: FUEL_HEX_THEMES.coal.top, stroke: FUEL_HEX_THEMES.coal.bottom },
  { key: 'hydro', label: 'Hidro (PLTA/M)', count: 0, color: FUEL_HEX_THEMES.hydro.top, stroke: FUEL_HEX_THEMES.hydro.bottom },
  { key: 'gas', label: 'Gas & Uap (PLTGU)', count: 0, color: FUEL_HEX_THEMES.gas.top, stroke: FUEL_HEX_THEMES.gas.bottom },
  { key: 'diesel', label: 'Diesel (PLTD)', count: 0, color: FUEL_HEX_THEMES.diesel.top, stroke: FUEL_HEX_THEMES.diesel.bottom },
  { key: 'wind', label: 'Angin / Bayu', count: 0, color: FUEL_HEX_THEMES.wind.top, stroke: FUEL_HEX_THEMES.wind.bottom },
  { key: 'other', label: 'Biomassa / Lainnya', count: 0, color: FUEL_HEX_THEMES.other.top, stroke: FUEL_HEX_THEMES.other.bottom },
])
const generatorTotal = ref(0)
const legendPlants = LEGEND_PLANT_NODES

const activeGeneratorFuels = ref<string[]>(generatorFuelCatalog.map((f) => f.key))
const powerGridLoading = ref(false)
const powerGridLoaded = ref(false)
let powerGridLoadPromise: Promise<void> | null = null

const toggleGeneratorFuel = (fuelKey: string) => {
  const idx = activeGeneratorFuels.value.indexOf(fuelKey)
  if (idx >= 0) {
    if (activeGeneratorFuels.value.length > 1) {
      activeGeneratorFuels.value.splice(idx, 1)
    }
  } else {
    activeGeneratorFuels.value.push(fuelKey)
  }
  if (!activeLayers.value.powerGrid) {
    activeLayers.value.powerGrid = true
    activeLayers.value.gridGenerators = true
  }
}

const enablePowerGridLayer = (
  layerKey: 'grid500' | 'grid275' | 'grid150' | 'grid70' | 'gridPlanned' | 'gridPltpConnections' | 'gridSubstations' | 'gridGenerators',
) => {
  if (activeLayers.value[layerKey] && !activeLayers.value.powerGrid) {
    activeLayers.value.powerGrid = true
    ensurePowerGridLoaded()
  }
}

const togglePowerGrid = async (force?: boolean) => {
  const next = typeof force === 'boolean' ? force : !activeLayers.value.powerGrid
  activeLayers.value.powerGrid = next
  if (next) {
    if (
      !activeLayers.value.grid500 &&
      !activeLayers.value.grid275 &&
      !activeLayers.value.grid150 &&
      !activeLayers.value.grid70 &&
      !activeLayers.value.gridSubstations &&
      !activeLayers.value.gridGenerators
    ) {
      activeLayers.value.grid500 = true
      activeLayers.value.grid275 = true
      activeLayers.value.grid150 = true
      activeLayers.value.grid70 = true
      activeLayers.value.gridPltpConnections = true
      activeLayers.value.gridSubstations = true
      activeLayers.value.gridGenerators = true
    }
    await ensurePowerGridLoaded()
  } else {
    pinnedPowerPopup?.remove()
  }
}

// Apply Layer Presets (Skenario Cepat — terhubung langsung ke semua layer di peta)
const applyPreset = (preset: 'all' | 'potential' | 'infrastructure' | 'geology' | 'powergrid') => {
  activePreset.value = preset
  if (preset === 'potential') {
    activeLayers.value.wkpCentroids = true
    activeLayers.value.pltpOperational = false
    activeLayers.value.wkpExploration = true
    activeLayers.value.geothermalFields = false
    activeLayers.value.powerPlants = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.volcanicArcs = false
    activeLayers.value.activeFaults = false
    activeLayers.value.infrastructure = false
    activeLayers.value.researchLocations = false
    activeLayers.value.powerGrid = false
  } else if (preset === 'infrastructure') {
    activeLayers.value.powerPlants = true
    activeLayers.value.infrastructure = false
    activeLayers.value.wkpCentroids = true
    activeLayers.value.pltpOperational = true
    activeLayers.value.wkpExploration = false
    activeLayers.value.geothermalFields = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.volcanicArcs = false
    activeLayers.value.activeFaults = false
    activeLayers.value.researchLocations = false
    activeLayers.value.powerGrid = true
    activeLayers.value.gridPltpConnections = true
    activeLayers.value.grid500 = true
    activeLayers.value.grid275 = true
    activeLayers.value.grid150 = true
    activeLayers.value.grid70 = true
    activeLayers.value.gridSubstations = true
    activeLayers.value.gridGenerators = false
    ensurePowerGridLoaded()
  } else if (preset === 'powergrid') {
    activeLayers.value.powerGrid = true
    activeLayers.value.gridPltpConnections = true
    activeLayers.value.grid500 = true
    activeLayers.value.grid275 = true
    activeLayers.value.grid150 = true
    activeLayers.value.grid70 = true
    activeLayers.value.gridSubstations = true
    activeLayers.value.gridGenerators = true
    activeLayers.value.powerPlants = true
    activeLayers.value.wkpCentroids = true
    activeLayers.value.pltpOperational = true
    activeLayers.value.wkpExploration = false
    activeLayers.value.geothermalFields = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.infrastructure = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.volcanicArcs = false
    activeLayers.value.activeFaults = false
    activeLayers.value.researchLocations = false
    accordionOpen.value.powerGrid = true
    filterActiveTab.value = 'grid'
    ensurePowerGridLoaded()
  } else if (preset === 'geology') {
    activeLayers.value.geologicalStructures = true
    activeLayers.value.volcanicArcs = true
    activeLayers.value.activeFaults = true
    activeLayers.value.manifestations = false
    activeLayers.value.wells = false
    activeLayers.value.wkpCentroids = true
    activeLayers.value.pltpOperational = true
    activeLayers.value.wkpExploration = true
    activeLayers.value.geothermalFields = false
    activeLayers.value.powerPlants = false
    activeLayers.value.infrastructure = false
    activeLayers.value.researchLocations = false
    activeLayers.value.powerGrid = false
  } else {
    activeLayers.value.wkpCentroids = true
    activeLayers.value.pltpOperational = true
    activeLayers.value.wkpExploration = true
    activeLayers.value.geothermalFields = false
    activeLayers.value.wells = false
    activeLayers.value.manifestations = false
    activeLayers.value.powerPlants = true
    activeLayers.value.infrastructure = false
    activeLayers.value.geologicalStructures = false
    activeLayers.value.volcanicArcs = false
    activeLayers.value.activeFaults = false
    activeLayers.value.researchLocations = false
    activeLayers.value.powerGrid = false
  }
}

const islands = [
  { name: 'Semua Kepulauan', value: '', center: [118.0, -2.5], zoom: 4.3 },
  { name: 'Sumatera', value: 'Sumatera', center: [101.5, 0.5], zoom: 6.0 },
  { name: 'Jawa', value: 'Jawa', center: [110.0, -7.2], zoom: 6.8 },
  { name: 'Kalimantan', value: 'Kalimantan', center: [114.2, -0.8], zoom: 5.8 },
  { name: 'Sulawesi', value: 'Sulawesi', center: [121.5, -1.0], zoom: 6.2 },
  { name: 'Bali & Nusa Tenggara', value: 'Bali & Nusa Tenggara', center: [118.5, -8.6], zoom: 6.8 },
  { name: 'Maluku', value: 'Maluku', center: [128.5, -3.2], zoom: 6.5 },
  { name: 'Papua', value: 'Papua', center: [136.5, -4.0], zoom: 6.0 },
]

const statuses = [
  { value: 'operation', label: 'Operasi Komersial', color: '#16A34A' },
  { value: 'development', label: 'Pengembangan', color: '#65A30D' },
  { value: 'exploration', label: 'Eksplorasi', color: '#F59E0B' },
  { value: 'preliminary_survey', label: 'Survei Pendahuluan', color: '#3B82F6' },
  { value: 'identification', label: 'Identifikasi Awal', color: '#0284C7' },
]

const getStatusLabel = (status?: string) => {
  if (!status) return 'Aktif'
  const found = statuses.find(s => s.value === status)
  return found ? found.label : status.replace(/_/g, ' ')
}

// GeoJSON Raw Cache (populated directly from initialGeojson prop or fetched)
const geojsonData = ref<any>(
  props.initialGeojson || { type: 'FeatureCollection', features: [] }
)

const GEO_STRUCTURE_ISLANDS: Record<string, string[]> = {
  'geo-sunda-arc': ['Sumatera', 'Jawa', 'Bali & Nusa Tenggara'],
  'geo-sumatra-fault': ['Sumatera'],
  'geo-cimandiri-fault': ['Jawa'],
  'geo-sangihe-arc': ['Sulawesi'],
}

// List of unique WKPs & searchable items (including unit PLTP names)
const allWkps = computed(() => {
  if (!geojsonData.value?.features) return []
  const mapById = new Map<number, any>()
  for (const f of geojsonData.value.features) {
    const p = f.properties
    if (p && (p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point')) {
      if (!mapById.has(p.id) || (p.feature_type === 'wkp_point' && p.is_primary_wkp_point)) {
        mapById.set(p.id, p)
      }
    }
  }
  return Array.from(mapById.values())
})

const searchableMapItems = computed(() => {
  if (!geojsonData.value?.features) return []
  const items: any[] = []
  const seenKey = new Set<string>()
  for (const f of geojsonData.value.features) {
    const p = f.properties
    if (!p || p.feature_type !== 'wkp_point') continue
    const label = p.power_plant_name || p.name
    const key = `${p.id}-${label}`
    if (!seenKey.has(key)) {
      seenKey.add(key)
      items.push(p)
    }
  }
  return items
})

// Dynamic options for Filter dropdowns (accurate counts from actual map data)
const developerOptions = computed(() => {
  const counts = new Map<string, number>()
  for (const w of allWkps.value) {
    const dev = String(w.developer_name || w.operator_name || '').trim()
    if (!dev) continue
    counts.set(dev, (counts.get(dev) || 0) + 1)
  }
  return Array.from(counts.entries())
    .map(([name, count]) => ({ name, count }))
    .sort((a, b) => b.count - a.count || a.name.localeCompare(b.name))
})

const islandCounts = computed(() => {
  const counts: Record<string, number> = {}
  for (const w of allWkps.value) {
    if (w.island) counts[w.island] = (counts[w.island] || 0) + 1
  }
  return counts
})

const statusCounts = computed(() => {
  const counts: Record<string, number> = {}
  for (const w of allWkps.value) {
    if (w.development_status) counts[w.development_status] = (counts[w.development_status] || 0) + 1
  }
  return counts
})

// Search match results
const searchResults = computed(() => {
  if (!searchQuery.value.trim()) return []
  const q = searchQuery.value.toLowerCase().trim()
  return searchableMapItems.value.filter((w: any) => {
    return (
      w.power_plant_name?.toLowerCase().includes(q) ||
      w.name?.toLowerCase().includes(q) ||
      w.code?.toLowerCase().includes(q) ||
      w.province?.toLowerCase().includes(q) ||
      w.regency?.toLowerCase().includes(q) ||
      w.island?.toLowerCase().includes(q) ||
      w.developer_name?.toLowerCase().includes(q) ||
      w.operator_name?.toLowerCase().includes(q)
    )
  })
})

const isOperationalPointProps = (p: any): boolean => {
  return p?.development_status === 'operation' || Number(p?.installed_capacity_mw || 0) > 0
}

// Feature layer filter (every map feature & filter control synchronized)
const filteredFeatures = computed(() => {
  if (!geojsonData.value || !Array.isArray(geojsonData.value.features)) {
    return []
  }

  return geojsonData.value.features.filter((f: any) => {
    const p = f.properties
    if (!p) return false
    const type = p.feature_type

    // Layer visibility gate per actual map feature type
    if (type === 'wkp_polygon' && !activeLayers.value.wkpPolygons) return false
    if (type === 'wkp_point') {
      if (!activeLayers.value.wkpCentroids) return false
      const isOp = isOperationalPointProps(p)
      if (isOp && !activeLayers.value.pltpOperational) return false
      if (!isOp && !activeLayers.value.wkpExploration) return false
    }
    if (type === 'geothermal_field' && !activeLayers.value.geothermalFields) return false
    if (type === 'geothermal_well' && !activeLayers.value.wells) return false
    if (type === 'geothermal_manifestation' && !activeLayers.value.manifestations) return false
    if (type === 'power_plant' && !activeLayers.value.powerPlants) return false
    if (type === 'infrastructure' && !activeLayers.value.infrastructure) return false
    if (type === 'geological_structure') {
      if (!activeLayers.value.geologicalStructures) return false
      const isArc = p.structure_type === 'volcanic_arc'
      if (isArc && !activeLayers.value.volcanicArcs) return false
      if (!isArc && !activeLayers.value.activeFaults) return false
      if (selectedIsland.value) {
        const mappedIslands = GEO_STRUCTURE_ISLANDS[String(p.id || f.id)]
        if (mappedIslands && !mappedIslands.includes(selectedIsland.value)) return false
      }
      return true
    }
    if (type === 'research_location' && !activeLayers.value.researchLocations) return false

    // Geographic Island filter
    if (selectedIsland.value) {
      if (p.island && p.island !== selectedIsland.value) return false
    }

    // Development status filter (applied to WKP boundaries & points)
    if (selectedStatus.value && (type === 'wkp_polygon' || type === 'wkp_point')) {
      if (p.development_status !== selectedStatus.value) return false
    }

    // Developer / Operator filter
    if (selectedDeveloper.value && (type === 'wkp_polygon' || type === 'wkp_point')) {
      if (p.developer_name !== selectedDeveloper.value && p.operator_name !== selectedDeveloper.value) {
        return false
      }
    }

    // Minimum Capacity / Potential MW filter
    if (minCapacityMw.value > 0 && (type === 'wkp_polygon' || type === 'wkp_point')) {
      const val = Number(
        p.installed_capacity_mw ||
          p.wkp_installed_capacity_mw ||
          p.proven_potential_mwe ||
          p.estimated_potential_mwe ||
          0,
      )
      if (val < minCapacityMw.value) return false
    }

    // Search query filter
    if (searchQuery.value && (type === 'wkp_polygon' || type === 'wkp_point')) {
      const q = searchQuery.value.toLowerCase().trim()
      const matchName = p.name?.toLowerCase().includes(q) || p.power_plant_name?.toLowerCase().includes(q)
      const matchProv = p.province?.toLowerCase().includes(q) || p.regency?.toLowerCase().includes(q)
      const matchCode = p.code?.toLowerCase().includes(q)
      const matchDev = p.developer_name?.toLowerCase().includes(q) || p.operator_name?.toLowerCase().includes(q)
      if (!matchName && !matchProv && !matchCode && !matchDev) return false
    }

    return true
  })
})

// Counts of features in the actual GeoJSON map dataset
const layerCounts = computed(() => {
  const counts: Record<string, number> = {
    wkpPolygons: 0,
    pltpOperational: 0,
    wkpExploration: 0,
    geothermalFields: 0,
    wells: 0,
    manifestations: 0,
    powerPlants: 0,
    infrastructure: 0,
    geologicalStructures: 0,
    volcanicArcs: 0,
    activeFaults: 0,
    researchLocations: 0,
  }

  if (geojsonData.value?.features) {
    for (const f of geojsonData.value.features) {
      const p = f.properties
      const t = p?.feature_type
      if (t === 'wkp_polygon') counts.wkpPolygons++
      if (t === 'wkp_point') {
        if (isOperationalPointProps(p)) counts.pltpOperational++
        else counts.wkpExploration++
      }
      if (t === 'geothermal_field') counts.geothermalFields++
      if (t === 'geothermal_well') counts.wells++
      if (t === 'geothermal_manifestation') counts.manifestations++
      if (t === 'power_plant' || (t === 'wkp_point' && Number(p?.installed_capacity_mw || 0) > 0)) {
        counts.powerPlants++
      }
      if (t === 'infrastructure') counts.infrastructure++
      if (t === 'geological_structure') {
        counts.geologicalStructures++
        if (p?.structure_type === 'volcanic_arc') counts.volcanicArcs++
        else counts.activeFaults++
      }
      if (t === 'research_location') counts.researchLocations++
    }
  }

  return counts
})

const filteredSummary = computed(() => {
  let pltpCount = 0
  let explorationCount = 0
  let geoCount = 0
  for (const f of filteredFeatures.value) {
    const p = f.properties
    if (p?.feature_type === 'wkp_point') {
      if (isOperationalPointProps(p)) pltpCount++
      else explorationCount++
    } else if (p?.feature_type === 'geological_structure') {
      geoCount++
    }
  }
  return { pltpCount, explorationCount, totalPoints: pltpCount + explorationCount, geoCount }
})

// Dynamic total operational PLTP capacity (MW)
const totalPltpCapacity = computed(() => {
  if (!geojsonData.value?.features) return 2323
  let sum = 0
  for (const f of geojsonData.value.features) {
    if (f.properties?.feature_type === 'wkp_point' && f.properties?.is_primary_wkp_point !== false) {
      sum += Number(f.properties.wkp_installed_capacity_mw ?? f.properties.installed_capacity_mw ?? 0)
    }
  }
  return sum > 0 ? Math.round(sum) : 2323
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
  registerAtlasMapImages(map)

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
        'line-color': '#5C9A11',
        'line-width': 1.2,
        'line-opacity': 0.55,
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
      layout: {
        visibility:
          activeLayers.value.geologicalStructures && (activeLayers.value.volcanicArcs || activeLayers.value.activeFaults)
            ? 'visible'
            : 'none',
      },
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

  const wkpPolyVis = activeLayers.value.wkpPolygons ? 'visible' : 'none'

  // 3. Layer 1: WKP Polygons Fill (Natural soft translucent green - hidden by default until toggled in Filter)
  if (!map.getLayer('wkp-polygons-fill')) {
    map.addLayer({
      id: 'wkp-polygons-fill',
      type: 'fill',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      layout: { visibility: wkpPolyVis },
      paint: {
        'fill-color': '#82B82E',
        'fill-opacity': 0.22,
      },
    })
  } else {
    map.setLayoutProperty('wkp-polygons-fill', 'visibility', wkpPolyVis)
  }

  // 4. Layer 1: WKP Polygons Outline (Crisp teal-forest boundary stroke)
  if (!map.getLayer('wkp-polygons-line')) {
    map.addLayer({
      id: 'wkp-polygons-line',
      type: 'line',
      source: 'wkp-data',
      filter: ['==', ['get', 'feature_type'], 'wkp_polygon'],
      layout: { visibility: wkpPolyVis },
      paint: {
        'line-color': '#114B43',
        'line-width': 2.2,
      },
    })
  } else {
    map.setLayoutProperty('wkp-polygons-line', 'visibility', wkpPolyVis)
  }

  // 5. Selected Polygon Dynamic Accent Glow (highlight)
  if (!map.getLayer('wkp-polygon-selected')) {
    map.addLayer({
      id: 'wkp-polygon-selected',
      type: 'line',
      source: 'wkp-data',
      filter: ['all', ['==', ['get', 'feature_type'], 'wkp_polygon'], ['==', ['get', 'id'], selectedWkp.value?.id || -999]],
      layout: { visibility: wkpPolyVis },
      paint: {
        'line-color': '#82B82E',
        'line-width': 4.0,
        'line-opacity': 1.0,
      },
    })
  } else {
    map.setLayoutProperty('wkp-polygon-selected', 'visibility', wkpPolyVis)
  }

  // 5b. Label WKP non-operasional (WKP operasional diberi label PLTP agar fokus tidak bertabrakan)
  upsertLayer({
    id: 'wkp-polygons-label',
    type: 'symbol',
    source: 'wkp-data',
    filter: [
      'all',
      ['==', ['get', 'feature_type'], 'wkp_polygon'],
      ['!=', ['get', 'development_status'], 'operation'],
      ['<=', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0],
    ],
    minzoom: 6.2,
    layout: {
      'text-field': ['get', 'name'],
      'text-font': ['Noto Sans Bold'],
      'text-size': ['interpolate', ['linear'], ['zoom'], 6, 10, 9, 11.5, 13, 13.5],
      'text-anchor': 'center',
      'text-offset': [0, 0],
      'text-allow-overlap': false,
      visibility: activeLayers.value.wkpPolygons ? 'visible' : 'none',
    },
    paint: {
      'text-color': '#111C10',
      'text-halo-color': '#ffffff',
      'text-halo-width': 2.0,
      'text-halo-blur': 0.5,
    },
  })

  // 6. WKP & Unit PLTP: operasional menggunakan pin lokasi modern premium, eksplorasi memakai lingkaran hijau halus
  const operationalPointExpr: any = [
    'any',
    ['==', ['get', 'development_status'], 'operation'],
    ['>', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0],
  ]
  const operationalPointsVisibility =
    activeLayers.value.wkpCentroids && activeLayers.value.pltpOperational ? 'visible' : 'none'
  const explorationPointsVisibility =
    activeLayers.value.wkpCentroids && activeLayers.value.wkpExploration ? 'visible' : 'none'

  if (map.getLayer('wkp-points-pltp-letter')) {
    map.removeLayer('wkp-points-pltp-letter')
  }

  upsertLayer({
    id: 'wkp-points-circle',
    type: 'circle',
    source: 'wkp-data',
    filter: ['all', ['==', ['get', 'feature_type'], 'wkp_point'], ['!', operationalPointExpr]],
    layout: { visibility: explorationPointsVisibility },
    paint: {
      'circle-color': [
        'case',
        ['==', ['get', 'development_status'], 'construction'], '#65a30d',
        ['==', ['get', 'development_status'], 'development'], '#65a30d',
        '#74c476',
      ],
      'circle-radius': [
        'interpolate', ['linear'], ['zoom'],
        3.5, 3.5,
        6.0, 4.8,
        9.0, 6.0,
        12.0, 7.2,
      ],
      'circle-stroke-width': 1.5,
      'circle-stroke-color': '#FFFFFF',
    },
  })

  // 6a. Pin lokasi modern premium untuk setiap unit PLTP operasional (anchored tepat di tip koordinat)
  upsertLayer({
    id: 'wkp-points-pin',
    type: 'symbol',
    source: 'wkp-data',
    filter: ['all', ['==', ['get', 'feature_type'], 'wkp_point'], operationalPointExpr],
    layout: {
      'icon-image': 'pltp-pin-operational',
      'icon-size': [
        'interpolate', ['linear'], ['zoom'],
        3.5, 0.48,
        5.5, 0.62,
        8.0, ['step', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0.76, 100, 0.84, 200, 0.92],
        11.0, ['step', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0.90, 100, 0.98, 200, 1.06],
      ],
      'icon-anchor': 'bottom',
      'icon-offset': [0, 3],
      'icon-allow-overlap': true,
      'icon-ignore-placement': true,
      visibility: operationalPointsVisibility,
    },
  })

  // 6b. Label PLTP (nama & kapasitas) tepat di bawah ujung pin lokasi
  upsertLayer({
    id: 'wkp-points-pltp-label',
    type: 'symbol',
    source: 'wkp-data',
    filter: ['all', ['==', ['get', 'feature_type'], 'wkp_point'], operationalPointExpr],
    minzoom: 5.8,
    layout: {
      'text-field': ['get', 'pltp_label'],
      'text-font': ['Noto Sans Bold'],
      'text-size': ['interpolate', ['linear'], ['zoom'], 5.8, 10, 8, 11.5, 11, 13],
      'text-offset': [0, 0.35],
      'text-anchor': 'top',
      'text-padding': 4,
      'text-allow-overlap': false,
      'text-line-height': 1.15,
      visibility: operationalPointsVisibility,
    },
    paint: {
      'text-color': '#142608',
      'text-halo-color': '#FFFFFF',
      'text-halo-width': 2.2,
      'text-halo-blur': 0.4,
    },
  })
}

const parseJsonProp = <T = any>(val: unknown, fallback: T): T => {
  if (val === null || val === undefined || val === '') return fallback
  if (typeof val === 'string') {
    try {
      return JSON.parse(val) as T
    } catch {
      return fallback
    }
  }
  return val as T
}

const RUPTL_TIER_LABELS: Record<string, string> = {
  CONFIRMED_MATCH: 'Cocok pasti (RUPTL 2025–2034)',
  PROBABLE_MATCH: 'Kemungkinan cocok (RUPTL)',
  AMBIGUOUS: 'Perlu verifikasi (Ambigu)',
  CONFLICT: 'Konflik kapasitas/koordinat',
  UPRATE_TARGET: 'Target uprating',
  PLANNED_RUPTL: 'Rencana baru RUPTL',
  UNMATCHED_RUPTL: 'Rencana baru RUPTL',
  UNMATCHED_IPM: 'Operasional eksisting (OSM/IPM)',
  PLANNED_NEW_BUILD: 'Rencana baru',
  PLANNED_EXISTING_EXT: 'Penambahan kapasitas (RUPTL)',
  PLANNED_EXISTING_UPRATE: 'Upgrade tegangan/kapasitas',
}

const formatRuptlTier = (tier?: string | null): string => {
  if (!tier) return ''
  return RUPTL_TIER_LABELS[tier] || tier.replace(/_/g, ' ')
}

const highlightedTransmissionIds = ref<string[]>([])

const setHighlightedTransmissionIds = (ids: string[]) => {
  const cleanIds = Array.from(new Set(ids.filter((id) => typeof id === 'string' && id.trim().length > 0)))
  highlightedTransmissionIds.value = cleanIds
  if (!map || !map.getLayer('power-transmission-highlight')) return
  if (cleanIds.length === 0 || !activeLayers.value.powerGrid) {
    map.setFilter('power-transmission-highlight', ['in', ['get', 'id'], ['literal', ['__none__']]])
    map.setLayoutProperty('power-transmission-highlight', 'visibility', 'none')
  } else {
    map.setFilter('power-transmission-highlight', ['in', ['get', 'id'], ['literal', cleanIds]])
    map.setLayoutProperty('power-transmission-highlight', 'visibility', 'visible')
  }
}

const escapeHtml = (val: unknown): string => {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

const fuelMetaMap: Record<string, { label: string; bg: string; fg: string; dot: string }> = {
  geothermal: { label: 'Panas Bumi · PLTP', bg: FUEL_HEX_THEMES.geothermal.softBg, fg: FUEL_HEX_THEMES.geothermal.textFg, dot: FUEL_HEX_THEMES.geothermal.bottom },
  hydro: { label: 'Hidro · PLTA/M', bg: FUEL_HEX_THEMES.hydro.softBg, fg: FUEL_HEX_THEMES.hydro.textFg, dot: FUEL_HEX_THEMES.hydro.bottom },
  solar: { label: 'Surya · PLTS', bg: FUEL_HEX_THEMES.solar.softBg, fg: FUEL_HEX_THEMES.solar.textFg, dot: FUEL_HEX_THEMES.solar.bottom },
  wind: { label: 'Angin · PLTB', bg: FUEL_HEX_THEMES.wind.softBg, fg: FUEL_HEX_THEMES.wind.textFg, dot: FUEL_HEX_THEMES.wind.bottom },
  gas: { label: 'Gas & Uap · PLTG/GU', bg: FUEL_HEX_THEMES.gas.softBg, fg: FUEL_HEX_THEMES.gas.textFg, dot: FUEL_HEX_THEMES.gas.bottom },
  coal: { label: 'Batubara · PLTU', bg: FUEL_HEX_THEMES.coal.softBg, fg: FUEL_HEX_THEMES.coal.textFg, dot: FUEL_HEX_THEMES.coal.bottom },
  diesel: { label: 'Diesel · PLTD', bg: FUEL_HEX_THEMES.diesel.softBg, fg: FUEL_HEX_THEMES.diesel.textFg, dot: FUEL_HEX_THEMES.diesel.bottom },
  other: { label: 'Biomassa / Lainnya', bg: FUEL_HEX_THEMES.other.softBg, fg: FUEL_HEX_THEMES.other.textFg, dot: FUEL_HEX_THEMES.other.bottom },
}

const getPowerGridRegionFilter = (): any[] | null => {
  switch (selectedIsland.value) {
    case 'Sumatera':
      return ['==', ['get', 'region'], 'sumatra']
    case 'Jawa':
      return ['==', ['get', 'region'], 'jamali']
    case 'Sulawesi':
      return ['==', ['get', 'region'], 'sulawesi']
    case 'Bali & Nusa Tenggara':
      return ['in', ['get', 'region'], ['literal', ['jamali', 'ntb', 'ntt']]]
    case 'Maluku':
      return ['==', ['get', 'region'], 'maluku']
    case 'Papua':
      return ['==', ['get', 'region'], 'papua']
    case 'Kalimantan':
      return ['==', ['get', 'region'], 'kalimantan']
    default:
      return null
  }
}

const upsertLayer = (spec: any, beforeId?: string) => {
  if (!map) return
  if (map.getLayer(spec.id)) map.removeLayer(spec.id)
  map.addLayer(spec, beforeId && map.getLayer(beforeId) ? beforeId : undefined)
}

// Ekspresi gaya bersama untuk lapisan transmisi & gardu induk
const voltColorExpr: any = [
  'match', ['get', 'kv'],
  750, VOLT_COLORS[500], 500, VOLT_COLORS[500],
  275, VOLT_COLORS[275], 230, VOLT_COLORS[275],
  150, VOLT_COLORS[150], 70, VOLT_COLORS[70],
  VOLT_COLORS.other,
]
const isPlannedExpr: any = ['==', ['get', 'planned'], true]
const isIcExpr: any = ['==', ['get', 'ic'], true]
const isIcLowExpr: any = ['==', ['get', 'ic_low'], true]
// Bobot dari properti data (500 kV=3.0, 275 kV=2.5, 150 kV=1.8, 70 kV=1.2; interconnector +1.4)
const baseLineWExpr: any = ['case', isIcExpr, ['+', ['coalesce', ['get', 'weight'], 1.5], 1.4], ['coalesce', ['get', 'weight'], 1.5]]
const lineWidthExpr: any = ['interpolate', ['linear'], ['zoom'], 4, ['*', 0.72, baseLineWExpr], 7, baseLineWExpr, 11, ['*', 1.35, baseLineWExpr]]
const glowOffsetExpr: any = ['case', isIcExpr, 3.2, 2.2]
const lineCasingWidthExpr: any = [
  'interpolate', ['linear'], ['zoom'],
  4, ['+', ['*', 0.72, baseLineWExpr], glowOffsetExpr],
  7, ['+', baseLineWExpr, glowOffsetExpr],
  11, ['+', ['*', 1.35, baseLineWExpr], glowOffsetExpr],
]
const lineHighlightWidthExpr: any = [
  'interpolate', ['linear'], ['zoom'],
  4, ['+', ['*', 0.72, baseLineWExpr], 2.8],
  7, ['+', baseLineWExpr, 3.0],
  11, ['+', ['*', 1.35, baseLineWExpr], 3.4],
]
const giClassExpr: any = ['match', ['get', 'kv_max'], 750, '500', 500, '500', 275, '275', 230, '275', 150, '150', 70, '70', '0']
const giBaseScale: any = ['/', ['max', 11, ['min', 22, ['/', ['sqrt', ['coalesce', ['get', 'mva'], 0]], 3]]], 20]

const syncPowerGridLayers = () => {
  if (!map) return
  const masterVisible = activeLayers.value.powerGrid
  const plannedOn = activeLayers.value.gridPlanned
  const regionFilter = getPowerGridRegionFilter()

  const allowedKvs: number[] = []
  if (activeLayers.value.grid500) allowedKvs.push(500, 750)
  if (activeLayers.value.grid275) allowedKvs.push(275, 230)
  if (activeLayers.value.grid150) allowedKvs.push(150, 0)
  if (activeLayers.value.grid70) allowedKvs.push(70)

  const txVisible = masterVisible && allowedKvs.length > 0 ? 'visible' : 'none'
  const txPlannedVisible = masterVisible && plannedOn && allowedKvs.length > 0 ? 'visible' : 'none'
  const withRegion = (base: any[]): any => {
    const parts = regionFilter ? [...base, regionFilter] : base
    return parts.length > 1 ? ['all', ...parts] : parts[0]
  }
  const notPlannedExpr: any = ['!=', ['get', 'planned'], true]
  const kvIn = ['in', ['get', 'kv'], ['literal', allowedKvs.length > 0 ? allowedKvs : [-1]]]
  const existingSolidExpr = withRegion([kvIn, notPlannedExpr, ['!=', ['get', 'ic_low'], true]])
  const existingIcLowExpr = withRegion([kvIn, notPlannedExpr, isIcLowExpr])
  const plannedExpr = withRegion([kvIn, isPlannedExpr])

  const casingExpr = withRegion([
    kvIn,
    notPlannedExpr,
    ['any', isIcExpr, ['>=', ['get', 'kv'], 150]],
  ])

  const setLayer = (id: string, visibility: string, filter: any) => {
    if (!map?.getLayer(id)) return
    map.setLayoutProperty(id, 'visibility', visibility)
    map.setFilter(id, filter)
  }
  setLayer('power-transmission-glow', txVisible, casingExpr)
  setLayer('power-transmission-line', txVisible, existingSolidExpr)
  setLayer('power-transmission-ic-low', txVisible, existingIcLowExpr)
  setLayer('power-transmission-planned', txPlannedVisible, plannedExpr)

  // Saluran koneksi PLTP -> jaringan transmisi / GI & highlight oranye (#ff6600)
  const connFilters: any[] = []
  if (!plannedOn) connFilters.push(notPlannedExpr)
  if (regionFilter) connFilters.push(regionFilter)
  const connFilter = connFilters.length > 1 ? ['all', ...connFilters] : (connFilters[0] || null)
  const connVisible = masterVisible && activeLayers.value.gridPltpConnections ? 'visible' : 'none'
  setLayer('power-pltp-connections-line', connVisible, connFilter)

  if (map.getLayer('power-transmission-highlight')) {
    const hlIds = highlightedTransmissionIds.value
    const hlVis = masterVisible && hlIds.length > 0 ? 'visible' : 'none'
    setLayer('power-transmission-highlight', hlVis, ['in', ['get', 'id'], ['literal', hlIds.length > 0 ? hlIds : ['__none__']]])
  }

  const subVisible = masterVisible && activeLayers.value.gridSubstations ? 'visible' : 'none'
  const subParts = plannedOn ? [] : [notPlannedExpr]
  if (regionFilter) subParts.push(regionFilter)
  const subFilter = subParts.length > 1 ? ['all', ...subParts] : (subParts[0] || null)
  setLayer('power-substations-circle', subVisible, subFilter)

  // Titik PLTP operasional dari WKP (pin lokasi hijau) menjadi fokus; tampilkan PLTP rencana RUPTL saat Rencana RUPTL aktif
  const wantsGeo = activeGeneratorFuels.value.includes('geothermal')
  const nonGeoFuels = activeGeneratorFuels.value.filter((f) => f !== 'geothermal')
  const hasWkpPltpPins = activeLayers.value.wkpCentroids && activeLayers.value.pltpOperational
  let genFilterCore: any
  if (!hasWkpPltpPins) {
    const fuels = activeGeneratorFuels.value.length > 0 ? activeGeneratorFuels.value : ['__none__']
    genFilterCore = ['in', ['get', 'fuel'], ['literal', fuels]]
  } else if (plannedOn && wantsGeo) {
    const nonGeoCond: any = ['in', ['get', 'fuel'], ['literal', nonGeoFuels.length > 0 ? nonGeoFuels : ['__none__']]]
    const plannedGeoCond: any = ['all', ['==', ['get', 'fuel'], 'geothermal'], isPlannedExpr]
    genFilterCore = nonGeoFuels.length > 0 ? ['any', nonGeoCond, plannedGeoCond] : plannedGeoCond
  } else {
    const fuels = nonGeoFuels.length > 0 ? nonGeoFuels : ['__none__']
    genFilterCore = ['in', ['get', 'fuel'], ['literal', fuels]]
  }

  const genVisible =
    masterVisible && activeLayers.value.gridGenerators && activeGeneratorFuels.value.length > 0 ? 'visible' : 'none'
  const genBase: any[] = [genFilterCore]
  if (!plannedOn) genBase.push(notPlannedExpr)
  const genExpr = withRegion(genBase)
  setLayer('power-generators-circle', genVisible, genExpr)
}

const ensurePowerGridLoaded = async () => {
  if (!map) return
  if (powerGridLoaded.value && map.getSource('power-transmission')) {
    syncPowerGridLayers()
    return
  }
  if (powerGridLoadPromise) {
    await powerGridLoadPromise
    syncPowerGridLayers()
    return
  }

  powerGridLoading.value = true
  powerGridLoadPromise = (async () => {
    try {
      const [txRes, subRes, genRes, connRes] = await Promise.all([
        fetch('/data/power-transmission.geojson'),
        fetch('/data/power-substations.geojson'),
        fetch('/data/power-generators.geojson'),
        fetch('/data/power-pltp-connections.geojson'),
      ])
      if (!txRes.ok || !subRes.ok || !genRes.ok) {
        throw new Error('Gagal memuat layer GeoJSON jaringan listrik nasional')
      }
      const [txData, subData, genData, connData] = await Promise.all([
        txRes.json(),
        subRes.json(),
        genRes.json(),
        connRes.ok ? connRes.json() : Promise.resolve({ type: 'FeatureCollection', features: [] }),
      ])
      if (!map) return

      // Hitung jumlah pembangkit aktual per jenis dari dokumen data
      const fuelCounts: Record<string, number> = {}
      for (const f of genData.features || []) {
        const fuel = f.properties?.fuel || 'other'
        fuelCounts[fuel] = (fuelCounts[fuel] || 0) + 1
      }
      generatorFuelCatalog.forEach((item) => {
        item.count = fuelCounts[item.key] || 0
      })
      generatorTotal.value = (genData.features || []).length

      registerAtlasMapImages(map)

      if (!map.getSource('power-transmission')) {
        map.addSource('power-transmission', { type: 'geojson', data: txData })
      }
      if (!map.getSource('power-substations')) {
        map.addSource('power-substations', { type: 'geojson', data: subData })
      }
      if (!map.getSource('power-generators')) {
        map.addSource('power-generators', { type: 'geojson', data: genData })
      }
      if (!map.getSource('power-pltp-connections')) {
        map.addSource('power-pltp-connections', { type: 'geojson', data: connData })
      }

      const beforeId = map.getLayer('wkp-points-circle') ? 'wkp-points-circle' : undefined
      const hidden = { visibility: 'none' as const }

      // 1. Halo putih untuk interconnector (semua zoom) + casing halus di zoom detail
      if (!map.getLayer('power-transmission-glow')) {
        map.addLayer(
          {
            id: 'power-transmission-glow',
            type: 'line',
            source: 'power-transmission',
            layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
            paint: {
              'line-color': '#FFFFFF',
              'line-width': lineCasingWidthExpr,
              'line-opacity': ['interpolate', ['linear'], ['zoom'], 8.5, ['case', isIcExpr, 0.55, 0], 10.5, ['case', isIcExpr, 0.55, 0.45]],
            },
          },
          beforeId,
        )
      }

      // 2. Jalur transmisi eksisting (solid) - warna & bobot per kelas tegangan + interconnector
      if (!map.getLayer('power-transmission-line')) {
        map.addLayer(
          {
            id: 'power-transmission-line',
            type: 'line',
            source: 'power-transmission',
            layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
            paint: { 'line-color': voltColorExpr, 'line-width': lineWidthExpr, 'line-opacity': 0.85 },
          },
          beforeId,
        )
      }

      // 2b. Interconnector dengan geometri aproksimasi (solid kontinu untuk jaringan operasional)
      if (!map.getLayer('power-transmission-ic-low')) {
        map.addLayer(
          {
            id: 'power-transmission-ic-low',
            type: 'line',
            source: 'power-transmission',
            layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
            paint: {
              'line-color': voltColorExpr,
              'line-width': lineWidthExpr,
              'line-opacity': 0.85,
            },
          },
          beforeId,
        )
      }

      // 3. Jalur rencana RUPTL (putus-putus, lebih transparan, opt-in)
      if (!map.getLayer('power-transmission-planned')) {
        map.addLayer(
          {
            id: 'power-transmission-planned',
            type: 'line',
            source: 'power-transmission',
            layout: { 'line-cap': 'butt', 'line-join': 'round', ...hidden },
            paint: {
              'line-color': voltColorExpr,
              'line-width': lineWidthExpr,
              'line-opacity': 0.55,
              'line-dasharray': [3, 3],
            },
          },
          beforeId,
        )
      }

      // 3b. Jalur penghubung (evacuation feeder) PLTP -> jaringan transmisi / GI terdekat (garis kontinu)
      if (!map.getLayer('power-pltp-connections-line')) {
        map.addLayer(
          {
            id: 'power-pltp-connections-line',
            type: 'line',
            source: 'power-pltp-connections',
            layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
            paint: {
              'line-color': ['coalesce', ['get', 'color'], '#2ca02c'],
              'line-width': ['interpolate', ['linear'], ['zoom'], 6, 1.8, 10, 2.8],
              'line-opacity': 0.9,
            },
          },
          beforeId,
        )
      }

      // 3c. Highlight jalur transmisi terpilih/tersambung (#ff6600, identik highlightLines() di preview_indonesia.html)
      if (!map.getLayer('power-transmission-highlight')) {
        map.addLayer(
          {
            id: 'power-transmission-highlight',
            type: 'line',
            source: 'power-transmission',
            filter: ['in', ['get', 'id'], ['literal', ['__none__']]],
            layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
            paint: {
              'line-color': '#ff6600',
              'line-width': lineHighlightWidthExpr,
              'line-opacity': 1.0,
            },
          },
          beforeId,
        )
      }

      // 4. Gardu induk: kotak per tegangan (border ganda GITET, hollow untuk rencana)
      if (!map.getLayer('power-substations-circle')) {
        map.addLayer(
          {
            id: 'power-substations-circle',
            type: 'symbol',
            source: 'power-substations',
            layout: {
              ...hidden,
              'icon-image': ['concat', 'gi-', giClassExpr, '-', ['case', isPlannedExpr, 'p', 'e']],
              'icon-size': [
                'interpolate', ['linear'], ['zoom'],
                4, ['*', 0.45, giBaseScale],
                8, ['*', 0.8, giBaseScale],
                11, giBaseScale,
              ],
              'icon-allow-overlap': true,
              'icon-ignore-placement': true,
            },
          },
          beforeId,
        )
      }

      // 5. Pembangkit: Node heksagonal GEONUSA dengan piktogram energi (berukuran sesuai kapasitas MW & zoom)
      if (!map.getLayer('power-generators-circle')) {
        map.addLayer(
          {
            id: 'power-generators-circle',
            type: 'symbol',
            source: 'power-generators',
            layout: {
              ...hidden,
              'icon-image': plantHexImageExpr,
              'icon-size': plantHexScaleExpr,
              'icon-allow-overlap': true,
              'icon-ignore-placement': true,
            },
          },
          beforeId,
        )
      }

      powerGridLoaded.value = true
      syncPowerGridLayers()
    } catch (err) {
      console.error('Power grid layer error:', err)
    } finally {
      powerGridLoading.value = false
      powerGridLoadPromise = null
    }
  })()

  await powerGridLoadPromise
}

// Style per kelas tegangan (identik referensi: 500 merah, 275 ungu, 150 biru, 70 hijau)
const voltStyle = (kv: number) => {
  if (kv >= 500) return { color: VOLT_COLORS[500], bg: '#FBE4E4' }
  if (kv >= 275) return { color: VOLT_COLORS[275], bg: '#EFE7F7' }
  if (kv >= 150) return { color: VOLT_COLORS[150], bg: '#E3EFF8' }
  if (kv > 0) return { color: VOLT_COLORS[70], bg: '#E5F4E5' }
  return { color: VOLT_COLORS.other, bg: '#EEEEEE' }
}

const plannedPillHtml = (planned: boolean): string =>
  planned
    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF4D6] text-[#855A04]">Rencana RUPTL</span>'
    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F4FCE3] text-[#3F6B0B]">Eksisting</span>'

// Build clean borderless hover/pin HTML popup card
const buildPowerGridPopupHtml = (feature: any, _pinned = false): string => {
  const layerId = feature?.layer?.id || ''
  const p = feature?.properties || {}
  const planned = p.planned === true || p.planned === 'true'

  if (layerId === 'power-generators-circle') {
    const meta = fuelMetaMap[p.fuel] || fuelMetaMap.other
    const mwLabel = p.mw !== null && p.mw !== undefined && Number(p.mw) > 0
      ? `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(p.mw))} ${escapeHtml(p.capacity_unit || 'MW')}`
      : 'Rencana'
    const regionText = escapeHtml((p.province ? `${p.province} · ` : '') + String(p.system || p.region || 'Indonesia').toUpperCase())
    const techColor = PLANT_COLORS[p.tech] || meta.dot
    const subConn = parseJsonProp<any>(p.nearest_substation_json, null)
    const geoConnHtml = p.fuel === 'geothermal' && subConn
      ? `
        <div class="px-2.5 py-1.5 rounded-xl bg-[#F4FCE3]/85 text-[10px] text-[#111C10] truncate">
          <span class="text-[#3F6B0B] font-semibold">GI Terdekat:</span>
          <strong>GI ${escapeHtml(subConn.name)}</strong> · ${escapeHtml(subConn.kv || subConn.kv_max || '150')} kV
        </div>
      `
      : ''
    return `
      <div class="w-[260px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.14)] text-left select-none font-sans">
        <div class="p-3.5 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background:${meta.bg};color:${meta.fg}">
              <span class="w-1.5 h-1.5 rounded-full" style="background:${techColor}"></span>
              ${escapeHtml(meta.label)}
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#C9F330] text-[#142608]">
              <svg class="w-2.5 h-2.5 text-[#3F6B0B]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/></svg>
              ${mwLabel}
            </span>
          </div>
          <div>
            <h4 class="font-display font-semibold text-[#111C10] text-xs leading-snug">${escapeHtml(p.name || 'Pembangkit Listrik')}</h4>
            <p class="text-[11px] text-[#5A6B58] mt-0.5 truncate">${regionText}</p>
          </div>
          <div class="px-2.5 py-1.5 rounded-xl bg-[#FAFDF7] flex items-center justify-between gap-2 text-[10px]">
            <span class="text-[#8A998E] font-medium shrink-0">Operator</span>
            <span class="font-semibold text-[#111C10] truncate">${escapeHtml(p.operator || 'PLN / IPP')}</span>
          </div>
          ${geoConnHtml}
        </div>
      </div>
    `
  }

  if (layerId === 'power-substations-circle') {
    const kvNum = Number(p.kv_max) || 150
    const { color: kvColor, bg: kvBg } = voltStyle(kvNum)
    const kvLabel = escapeHtml(p.kv || `${kvNum}`)
    const mvaLabel = p.mva ? `${new Intl.NumberFormat('id-ID').format(Number(p.mva))} MVA` : ''
    const regionText = escapeHtml((p.province ? `${p.province} · ` : '') + String(p.system || p.region || 'Indonesia').toUpperCase())
    const isEhv = kvNum >= 275
    const trafoHtml = mvaLabel
      ? `
        <div class="px-2.5 py-1.5 rounded-xl bg-[#FAFDF7] flex items-center justify-between gap-2 text-[10px]">
          <span class="text-[#8A998E] font-medium shrink-0">Kapasitas Trafo</span>
          <span class="font-bold text-[#111C10]">${mvaLabel}${p.trafo_count ? ` (${escapeHtml(p.trafo_count)} unit)` : ''}</span>
        </div>
      `
      : ''
    return `
      <div class="w-[252px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.14)] text-left select-none font-sans">
        <div class="p-3.5 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background:${kvBg};color:${kvColor}">
              <span class="w-2 h-2" style="background:${planned ? '#fff' : kvColor};border:2px solid ${kvColor}"></span>
              ${isEhv ? 'GITET' : 'GARDU INDUK'}
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-[#FAFDF7] text-[#111C10]">${kvLabel} kV</span>
          </div>
          <div>
            <h4 class="font-display font-semibold text-[#111C10] text-xs leading-snug">GI ${escapeHtml(p.name || 'Gardu Induk')}</h4>
            <p class="text-[11px] text-[#5A6B58] mt-0.5 truncate">${regionText}</p>
          </div>
          ${trafoHtml}
        </div>
      </div>
    `
  }

  // Transmission line (existing / planned / interconnector)
  const kvVal = Number(p.kv) || 0
  const { color: kvColor, bg: kvBg } = voltStyle(kvVal)
  const clsName = kvVal >= 275 ? 'SUTET' : 'SUTT'
  const kmLabel = p.km ? `${Number(p.km).toFixed(1)} km` : '—'
  const isIc = p.ic === true || p.ic === 'true'
  const fallbackTitle = kvVal > 0 ? `Jaringan Transmisi ${kvVal} kV` : 'Jaringan Transmisi Rencana'
  const lineTitle = p.name ? escapeHtml(p.name) : fallbackTitle
  const subParts = [`Sistem ${escapeHtml(String(p.system || p.region || 'Nasional').toUpperCase())}`]
  if (isIc) subParts.push('Interconnector')
  if (p.cod) subParts.push(`COD ${escapeHtml(p.cod)}`)
  const plannedBadge = planned
    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF4D6] text-[#855A04]">Rencana RUPTL</span>'
    : `<span class="text-[10px] font-mono font-bold text-[#111C10]">${kmLabel}</span>`
  return `
    <div class="w-[252px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.14)] text-left select-none font-sans">
      <div class="p-3.5 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background:${kvBg};color:${kvColor}">
            <span class="w-3.5" style="height:0;border-top:3px ${planned ? 'dashed' : 'solid'} ${kvColor}"></span>
            ${clsName} ${kvVal > 0 ? `${kvVal} kV` : 'RUPTL'}
          </span>
          ${plannedBadge}
        </div>
        <div>
          <h4 class="font-display font-semibold text-[#111C10] text-xs leading-snug">${lineTitle}</h4>
          <p class="text-[11px] text-[#5A6B58] mt-0.5 truncate">${subParts.join(' · ')}</p>
        </div>
      </div>
    </div>
  `
}

const powerGridLayerIds = [
  'power-generators-circle',
  'power-substations-circle',
  'power-transmission-line',
  'power-transmission-ic-low',
  'power-transmission-planned',
]

// Show clean lightweight hover tooltip
const showFeaturePopup = (feature: any, lngLat: any) => {
  if (!map || !hoverPopup) return
  if (powerGridLayerIds.includes(feature?.layer?.id)) {
    const pgHtml = buildPowerGridPopupHtml(feature, false)
    hoverPopup.setLngLat(lngLat).setHTML(pgHtml).addTo(map)
    return
  }
  const p = feature.properties
  let title = p.name || 'Fitur Geothermal'
  let subtitle = [p.province, p.island].filter((v, i, arr) => v && arr.indexOf(v) === i).join(' · ')
  if (p.feature_type === 'wkp_point' && p.power_plant_name) {
    title = p.power_plant_name
    subtitle = [p.name, p.province].filter(Boolean).join(' · ')
  }
  let badge = ''

  if (p.feature_type === 'power_plant') {
    badge = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#C9F330] text-[#142608] font-sans shadow-xs"><svg class="w-2.5 h-2.5 text-[#3F6B0B]" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/></svg>${p.installed_capacity_mw} MW</span>`
  } else if (p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point') {
    badge = `<span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F4FCE3] text-[#3F6B0B] shadow-xs">${p.development_status_label || p.development_status || 'Aktif'}</span>`
  } else if (p.feature_type === 'geothermal_manifestation') {
    badge = `<span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-orange-800">${p.type_label || 'Manifestasi'}</span>`
  } else if (p.feature_type === 'geothermal_well') {
    badge = `<span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F4FCE3] text-[#4D7C0F]">${p.well_type_label || 'Sumur'}</span>`
  }

  const imageUrl = p.image_url || null
  const capacityPill = p.installed_capacity_mw
    ? `<span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#3F6B0B] bg-[#F4FCE3] px-2 py-0.5 rounded-full font-sans shrink-0"><svg class="w-2.5 h-2.5 text-[#5C9A11]" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/></svg>${p.installed_capacity_mw} MW</span>`
    : (p.proven_potential_mwe
      ? `<span class="text-[10px] font-bold text-[#3F6B0B] bg-[#F4FCE3] px-2 py-0.5 rounded-full font-sans shrink-0">${p.proven_potential_mwe} MWe</span>`
      : '')

  let html = ''

  if (imageUrl) {
    html = `
      <div class="w-[248px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.12)] text-left select-none font-sans">
        <div class="relative w-full h-28 bg-[#FAFDF7] overflow-hidden">
          <img src="${imageUrl}" alt="${escapeHtml(title)}" class="w-full h-full object-cover" />
          <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></div>
          <div class="absolute top-2 right-2 z-10">${badge}</div>
          <div class="absolute bottom-2 left-3 right-3 z-10 text-white">
            <span class="text-[11px] font-bold text-white drop-shadow block truncate">${escapeHtml(title)}</span>
          </div>
        </div>
        <div class="p-3 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold text-[#111C10] truncate">${escapeHtml(subtitle || title)}</span>
            ${capacityPill}
          </div>
        </div>
      </div>
    `
  } else {
    html = `
      <div class="w-[236px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.12)] text-left select-none font-sans">
        <div class="p-3 space-y-1.5">
          <div class="flex items-center justify-between gap-1.5">
            <span class="font-display font-semibold text-[#111C10] text-xs truncate">${escapeHtml(title)}</span>
            ${capacityPill || badge}
          </div>
          ${subtitle ? `
            <div class="flex items-center gap-1 text-[11px] text-[#5A6B58]">
              <svg class="w-3.5 h-3.5 text-[#5C9A11] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              <span class="truncate">${escapeHtml(subtitle)}</span>
            </div>
          ` : ''}
        </div>
      </div>
    `
  }

  hoverPopup.setLngLat(lngLat).setHTML(html).addTo(map)
}

// ─── Drawer: Judul & Subjudul WKP / PLTP terpilih ───
const drawerTitle = computed(() => {
  const feat = selectedFeature.value
  const isPltpPoint = feat?.feature_type === 'wkp_point' && (feat.is_pltp === true || feat.is_pltp === 'true')
  if (isPltpPoint && feat.power_plant_name) return feat.power_plant_name
  return feat?.name || selectedWkp.value?.name
})
const drawerSubtitleWkp = computed(() => {
  const feat = selectedFeature.value
  const isPltpPoint = feat?.feature_type === 'wkp_point' && (feat.is_pltp === true || feat.is_pltp === 'true')
  return isPltpPoint ? (selectedWkp.value?.name || feat.name) : ''
})
const drawerLocationLabel = computed(() => {
  const parts = [selectedWkp.value?.province, selectedWkp.value?.island]
    .map((v) => String(v || '').trim())
    .filter(Boolean)
  return Array.from(new Set(parts)).join(' · ')
})

// Data integrasi jaringan listrik & RUPTL 2025-2034 untuk PLTP / WKP terpilih
const selectedNearestSubstation = computed(() =>
  parseJsonProp<any>(selectedFeature.value?.nearest_substation, null)
)
const selectedConnectedLines = computed(() =>
  parseJsonProp<any[]>(selectedFeature.value?.connected_lines, [])
)
const dedupedConnectedLines = computed(() => {
  const raw = selectedConnectedLines.value || []
  const byName = new Map<string, any>()
  for (const line of raw) {
    const name = String(line?.name || '').trim()
    const key = name.toLowerCase() || String(line?.id || '')
    if (!byName.has(key)) {
      byName.set(key, {
        ...line,
        ids: line?.id ? [String(line.id)] : [],
      })
    } else {
      const existing = byName.get(key)
      if (line?.id && !existing.ids.includes(String(line.id))) {
        existing.ids.push(String(line.id))
      }
    }
  }
  const unique = Array.from(byName.values())
  const isSelfLoop = (name: string) => {
    const parts = name.split(/\s*[—–-]\s*/)
    if (parts.length !== 2) return false
    const a = parts[0].trim().toLowerCase()
    const b = parts[1].trim().toLowerCase()
    return Boolean(a && a === b)
  }
  const nonLoop = unique.filter((l) => !isSelfLoop(String(l?.name || '')))
  const list = nonLoop.length > 0 ? nonLoop : unique
  return list.slice(0, 3)
})
const selectedConnectedLineIds = computed(() =>
  parseJsonProp<string[]>(selectedFeature.value?.connected_line_ids, [])
)
const selectedRuptlExpansions = computed(() =>
  parseJsonProp<any[]>(selectedFeature.value?.ruptl_expansions, [])
)

const activatePltpGridCorridor = async (lineIds?: string[]) => {
  const targetIds = lineIds && lineIds.length > 0 ? lineIds : selectedConnectedLineIds.value
  if (!activeLayers.value.powerGrid) {
    activeLayers.value.powerGrid = true
    activeLayers.value.grid500 = true
    activeLayers.value.grid275 = true
    activeLayers.value.grid150 = true
    activeLayers.value.grid70 = true
    activeLayers.value.gridSubstations = true
    if (selectedRuptlExpansions.value.length > 0 || selectedFeature.value?.grid_match_tier === 'UNMATCHED_RUPTL') {
      activeLayers.value.gridPlanned = true
    }
    await ensurePowerGridLoaded()
  }
  setHighlightedTransmissionIds(targetIds)
}

const focusSubstationOnGrid = async (sub: any) => {
  if (!sub || !map) return
  activeLayers.value.gridSubstations = true
  await activatePltpGridCorridor()
  if (sub.lon && sub.lat) {
    map.flyTo({
      center: [Number(sub.lon), Number(sub.lat)],
      zoom: 11.4,
      padding: { top: 70, bottom: 70, left: layerControlOpen.value ? 330 : 70, right: 410 },
      essential: true,
    })
  }
}

const focusTransmissionLine = async (line: any) => {
  const ids = Array.isArray(line?.ids) && line.ids.length > 0
    ? line.ids
    : (line?.id ? [String(line.id)] : [])
  if (ids.length === 0) return
  await activatePltpGridCorridor(ids)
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

  // Highlight connected transmission lines in orange (#ff6600)
  const connLineIds = parseJsonProp<string[]>(props.connected_line_ids, [])
  setHighlightedTransmissionIds(connLineIds)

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
  pinnedPowerPopup?.remove()
  setHighlightedTransmissionIds([])
  if (map && map.getLayer('wkp-polygon-selected')) {
    map.setFilter('wkp-polygon-selected', ['==', ['get', 'id'], -999])
  }
}

// Global click handler using queryRenderedFeatures
const handleMapClick = (e: maplibregl.MapMouseEvent) => {
  if (!map) return
  hoverPopup?.remove()
  pinnedPowerPopup?.remove()
  searchDropdownOpen.value = false
  statsWidgetOpen.value = false
  filterPopoverOpen.value = false

  const interactiveLayerIds = [
    'wkp-polygons-fill',
    'wkp-points-circle',
    'wkp-points-pin',
    'power-generators-circle',
    'power-substations-circle',
    'power-transmission-line',
    'power-transmission-ic-low',
    'power-transmission-planned',
  ].filter(id => map?.getLayer(id))

  const features = map.queryRenderedFeatures(e.point, { layers: interactiveLayerIds })
  if (!features || features.length === 0) {
    setHighlightedTransmissionIds([])
    return
  }

  const f = features[0]
  if (powerGridLayerIds.includes(f.layer?.id)) {
    const fp = f.properties || {}
    if (f.layer?.id === 'power-substations-circle') {
      const conn = parseJsonProp<any[]>(fp.connected_lines_json, [])
      setHighlightedTransmissionIds(conn.map((l) => l.id).filter(Boolean))
    } else if (
      f.layer?.id === 'power-transmission-line' ||
      f.layer?.id === 'power-transmission-ic-low' ||
      f.layer?.id === 'power-transmission-planned'
    ) {
      setHighlightedTransmissionIds(fp.id ? [String(fp.id)] : [])
    } else if (f.layer?.id === 'power-generators-circle') {
      const conn = parseJsonProp<any[]>(fp.connected_lines_json, [])
      setHighlightedTransmissionIds(conn.map((l) => l.id).filter(Boolean))
    }

    const pgHtml = buildPowerGridPopupHtml(f, true)
    pinnedPowerPopup = new maplibregl.Popup({
      closeButton: true,
      closeOnClick: false,
      offset: 14,
      className: 'gn-atlas-popup',
      maxWidth: '310px',
    })
      .setLngLat(e.lngLat)
      .setHTML(pgHtml)
      .addTo(map)
    return
  }

  const p = f.properties
  selectWkp(p, true)
}

// Global mousemove handler for pointer & hover popup
const handleMapMouseMove = (e: maplibregl.MapMouseEvent) => {
  if (!map) return

  const interactiveLayerIds = [
    'wkp-polygons-fill',
    'wkp-points-circle',
    'wkp-points-pin',
    'geological-structures-line',
    'power-generators-circle',
    'power-substations-circle',
    'power-transmission-line',
    'power-transmission-ic-low',
    'power-transmission-planned',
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

// Camera movement only when island selector changes
watch(selectedIsland, (newIsland) => {
  if (!map) return
  if (newIsland) {
    const found = islands.find(i => i.value === newIsland)
    if (found) {
      map.flyTo({
        center: found.center as [number, number],
        zoom: found.zoom,
        essential: true,
      })
    }
  } else if (!selectedWkp.value) {
    fitAllIndonesia(1000)
  }
})

// Watch filters, layers & power grid options
watch(
  [selectedIsland, selectedStatus, selectedDeveloper, minCapacityMw, searchQuery, activeLayers, activeGeneratorFuels],
  () => {
    updateMapSource()

    const layerVisibility: Record<string, boolean> = {
      'indonesia-border-line': activeLayers.value.indonesiaBorder,
      'wkp-polygons-fill': activeLayers.value.wkpPolygons,
      'wkp-polygons-line': activeLayers.value.wkpPolygons,
      'wkp-polygon-selected': activeLayers.value.wkpPolygons,
      'wkp-polygons-label': activeLayers.value.wkpPolygons,
      'wkp-points-circle': activeLayers.value.wkpCentroids && activeLayers.value.wkpExploration,
      'wkp-points-pin': activeLayers.value.wkpCentroids && activeLayers.value.pltpOperational,
      'wkp-points-pltp-label': activeLayers.value.wkpCentroids && activeLayers.value.pltpOperational,
      'geological-structures-line':
        activeLayers.value.geologicalStructures &&
        (activeLayers.value.volcanicArcs || activeLayers.value.activeFaults),
    }

    for (const [lid, visible] of Object.entries(layerVisibility)) {
      if (map?.getLayer(lid)) {
        map.setLayoutProperty(lid, 'visibility', visible ? 'visible' : 'none')
      }
    }

    if (activeLayers.value.powerGrid && !powerGridLoaded.value) {
      ensurePowerGridLoaded()
    } else {
      syncPowerGridLayers()
    }
  },
  { deep: true },
)

onMounted(async () => {
  await nextTick()
  if (!mapContainer.value) return

  map = new maplibregl.Map({
    container: mapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    center: [118.0, -2.5],
    zoom: 4.3,
    minZoom: 3.2,
    maxZoom: 18,
    maxBounds: [
      [88.0, -15.0],
      [148.0, 10.0],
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
    fitAllIndonesia(0)
    setTimeout(() => {
      map?.resize()
      fitAllIndonesia(0)
    }, 150)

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

    // Silent background preload of national power grid GeoJSON for 0ms toggle
    setTimeout(() => {
      ensurePowerGridLoaded()
    }, 650)
  })
})

onUnmounted(() => {
  if (resizeObserver && mapContainer.value) {
    resizeObserver.disconnect()
  }
  hoverPopup?.remove()
  pinnedPowerPopup?.remove()
  map?.remove()
})
</script>

<template>
  <Head title="Geothermal Atlas Indonesia — Peta Intelijen Geospasial Panas Bumi" />

  <PublicLayout>
    <!-- Full-bleed Dedicated GIS Workstation Canvas (Edge-to-Edge) -->
    <div class="relative w-full h-full overflow-hidden bg-[#e5e9e6] text-geonusa-text select-none">
      
      <!-- ─── 1. MapLibre WebGL Canvas Container ─────────────────────────── -->
      <div ref="mapContainer" class="absolute inset-0 w-full h-full"></div>

      <!-- Loading State -->
      <div v-if="loading" class="absolute inset-0 bg-[#F9FBF6]/80 backdrop-blur-xs flex items-center justify-center z-40">
        <div class="flex items-center gap-3 px-5 py-3 rounded-2xl bg-white shadow-[0_12px_36px_rgba(20,38,8,0.12)]">
          <svg class="animate-spin w-5 h-5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
          </svg>
          <span class="text-xs font-bold text-geonusa-text">Memuat Data Spasial Indonesia...</span>
        </div>
      </div>

      <!-- Error Banner -->
      <div v-if="error" class="absolute top-24 left-4 z-40 bg-red-50 border border-red-200 text-red-800 text-xs px-4 py-2.5 rounded-2xl shadow-xl flex items-center gap-2">
        <span>{{ error }}</span>
        <button @click="fetchGeoJson" class="font-bold underline ml-2">Muat Ulang</button>
      </div>

      <!-- Exit Clean Canvas Mode Button -->
      <button
        v-if="cleanCanvasMode"
        @click="cleanCanvasMode = false"
        class="absolute top-24 left-4 z-30 px-4 py-2.5 rounded-full bg-[#C9F330] text-[#142608] shadow-[0_12px_32px_rgba(20,38,8,0.14)] text-xs font-bold flex items-center gap-2 hover:bg-[#BAE622] transition-all"
        title="Kembalikan Tampilan Kontrol Normal"
      >
        <svg class="w-4 h-4 text-geonusa-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
        <span>Keluar Mode Fokus</span>
      </button>

      <!-- ─── 2. Top Command & Intelligence Bar (Aligned with Header Grid) ─── -->
      <div v-show="!cleanCanvasMode" class="absolute top-24 left-0 right-0 z-30 pointer-events-none px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          
          <!-- Sisi Kiri: Command Bar (Pencarian, Filter, Lapisan, Fokus) -->
          <div class="pointer-events-auto flex items-center gap-2 max-w-[calc(100vw-2rem)]">
<!-- Search Capsule -->
        <div class="relative flex items-center bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] px-3.5 py-2 gap-2 w-64 sm:w-80">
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
            @click="filterPopoverOpen = !filterPopoverOpen; if (filterPopoverOpen) layerControlOpen = false"
            :class="[
              'flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-semibold transition-colors shrink-0',
              filterPopoverOpen || activeFiltersCount > 0
                ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                : 'text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3]'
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
            class="absolute top-full left-0 right-0 mt-2 bg-white/98 backdrop-blur-md rounded-2xl shadow-[0_14px_38px_rgba(20,38,8,0.12)] z-50 max-h-60 overflow-y-auto divide-y divide-[#EFF3EA] text-xs"
          >
            <button
              v-for="w in searchResults"
              :key="w.id"
              @click="selectWkp(w, true)"
              class="w-full text-left px-3.5 py-2.5 hover:bg-geonusa-bg flex items-center justify-between transition-colors"
            >
              <div>
                <p class="font-bold text-geonusa-text">{{ w.name }}</p>
                <p class="text-2xs text-geonusa-muted">{{ [w.province, w.island_group].filter((v, i, arr) => v && arr.indexOf(v) === i).join(' · ') }}</p>
              </div>
              <GNBadge :status="w.development_status" class="scale-90" />
            </button>
          </div>
        </div>

        <!-- Layer Control Toggle Pill -->
        <button
          type="button"
          @click="layerControlOpen = !layerControlOpen; if (layerControlOpen) filterPopoverOpen = false"
          :class="[
            'flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] text-xs font-bold transition-all backdrop-blur-md',
            layerControlOpen
              ? 'bg-[#C9F330] text-[#142608]'
              : 'bg-white/95 text-[#111C10] hover:bg-[#F4FCE3]'
          ]"
          title="Buka / Tutup Panel Lapisan GIS"
        >
          <svg class="w-4 h-4" :class="layerControlOpen ? 'text-geonusa-accent' : 'text-geonusa-primary'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
          <span class="hidden sm:inline">Layers</span>
          <span v-if="layerControlOpen" class="w-1.5 h-1.5 rounded-full bg-geonusa-accent"></span>
        </button>

        <!-- One-Click National Power Grid / Electrification Toggle Pill -->
        <button
          type="button"
          data-testid="toggle-power-grid"
          @click="togglePowerGrid()"
          :class="[
            'flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] text-xs font-bold transition-all backdrop-blur-md shrink-0',
            activeLayers.powerGrid
              ? 'bg-[#C9F330] text-[#142608] shadow-[0_6px_20px_rgba(130,184,46,0.28)]'
              : 'bg-white/95 text-[#111C10] hover:bg-[#F4FCE3]'
          ]"
          title="Tampilkan / Sembunyikan Jaringan Listrik Nasional (Transmisi, Gardu Induk, Pembangkit)"
        >
          <span
            class="w-2 h-2 rounded-full transition-colors"
            :class="activeLayers.powerGrid ? 'bg-[#142608] animate-pulse' : 'bg-[#82B82E]'"
          ></span>
          <svg class="w-3.5 h-3.5 text-current shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M13 10V3L4 14h7v7l9-11h-7z" />
          </svg>
          <span class="hidden sm:inline">Jaringan Listrik</span>
          <span
            class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold"
            :class="activeLayers.powerGrid ? 'bg-[#142608]/12 text-[#142608]' : 'bg-[#EEF5E4] text-[#4A6B22]'"
          >
            {{ powerGridLoading ? '...' : activeLayers.powerGrid ? 'ON' : 'OFF' }}
          </span>
        </button>

        <!-- Clean Canvas Focus Button -->
        <button
          type="button"
          @click="cleanCanvasMode = true"
          class="px-3 py-2.5 rounded-2xl bg-white/95 backdrop-blur-md shadow-[0_8px_28px_rgba(20,38,8,0.08)] text-xs font-semibold text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] transition-all flex items-center gap-1.5"
          title="Fokus Peta Penuh (Sembunyikan Panel)"
        >
          <svg class="w-4 h-4 text-geonusa-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
          </svg>
          <span class="hidden md:inline text-2xs">Fokus</span>
        </button>
          </div>

          <!-- Sisi Kanan: National KPI Pill + Expandable Intelligence Drawer -->
          <div class="pointer-events-auto hidden lg:flex items-center gap-2 relative">
<button
          type="button"
          @click="statsWidgetOpen = !statsWidgetOpen"
          class="flex items-center gap-2 px-3.5 py-2 rounded-2xl bg-white/95 backdrop-blur-md shadow-[0_8px_28px_rgba(20,38,8,0.08)] hover:bg-[#F4FCE3] transition-all text-xs"
          title="Klik untuk melihat ringkasan potensi nasional"
        >
          <span class="w-2 h-2 rounded-full bg-geonusa-accent animate-pulse"></span>
          <span class="font-bold text-geonusa-primary">{{ new Intl.NumberFormat('id-ID').format(totalPltpCapacity) }} MW</span>
          <span class="text-geonusa-muted">&middot;</span>
          <span class="font-semibold text-geonusa-text">23,96 GW Potensi</span>
          <span class="text-geonusa-muted">&middot;</span>
          <span class="font-semibold text-geonusa-text">{{ props.initialStats?.total_wkp || 61 }} WKP</span>
          <svg class="w-3.5 h-3.5 text-geonusa-muted ml-0.5 transition-transform" :class="statsWidgetOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>

        <!-- Expandable Floating KPI Card (Refined & Minimalist) -->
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
            class="absolute top-full right-0 mt-2.5 w-[380px] bg-white/98 backdrop-blur-xl rounded-[24px] shadow-[0_16px_44px_rgba(20,38,8,0.12)] p-4.5 text-xs space-y-3 z-30 select-none"
          >
            <!-- Card Header -->
            <div class="flex items-center justify-between pb-2.5 border-b border-[#EFF3EA]">
              <div class="flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#C9F330] opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2 w-2 bg-[#82B82E]"></span>
                </span>
                <span class="font-semibold text-[#111C10] text-xs tracking-tight">Ringkasan Panas Bumi Nasional</span>
              </div>
              <button
                type="button"
                @click="statsWidgetOpen = false"
                class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                title="Tutup"
              >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- 2x2 Clean Balanced Metric Grid -->
            <div class="grid grid-cols-2 gap-2.5 text-left">
              <!-- Metric 1: Kapasitas PLTP -->
              <div class="p-3 rounded-2xl bg-[#F4FCE3] transition-colors">
                <span class="text-xs font-medium text-[#3F6B0B] block leading-tight">Kapasitas Terpasang</span>
                <div class="mt-1.5 flex items-baseline gap-1">
                  <span class="text-xl font-bold font-sans text-[#111C10] tracking-tight leading-none">{{ new Intl.NumberFormat('id-ID').format(totalPltpCapacity) }}</span>
                  <span class="text-xs font-semibold text-[#5C9A11]">MW</span>
                </div>
                <span class="text-[11px] text-[#5C9A11] block mt-1 leading-tight">{{ layerCounts.powerPlants }} PLTP Komersial</span>
              </div>

              <!-- Metric 2: Potensi Sumber Daya -->
              <div class="p-3 rounded-2xl bg-[#F9FBF6] transition-colors">
                <span class="text-xs font-medium text-slate-600 block leading-tight">Potensi Sumber Daya</span>
                <div class="mt-1.5 flex items-baseline gap-1">
                  <span class="text-xl font-bold font-sans text-slate-900 tracking-tight leading-none">23,96</span>
                  <span class="text-xs font-semibold text-slate-500">GW</span>
                </div>
                <span class="text-[11px] text-slate-400 block mt-1 leading-tight">Estimasi Nasional</span>
              </div>

              <!-- Metric 3: Wilayah Kerja -->
              <div class="p-3 rounded-2xl bg-[#F9FBF6] transition-colors">
                <span class="text-xs font-medium text-slate-600 block leading-tight">Wilayah Kerja (WKP)</span>
                <div class="mt-1.5 flex items-baseline gap-1">
                  <span class="text-xl font-bold font-sans text-slate-900 tracking-tight leading-none">{{ props.initialStats?.total_wkp || 61 }}</span>
                  <span class="text-xs font-semibold text-slate-500">WKP</span>
                </div>
                <span class="text-[11px] text-slate-400 block mt-1 leading-tight">Konsesi Terdaftar</span>
              </div>

              <!-- Metric 4: Status Produksi -->
              <div class="p-3 rounded-2xl bg-[#F9FBF6] transition-colors">
                <span class="text-xs font-medium text-slate-600 block leading-tight">Status Berproduksi</span>
                <div class="mt-1.5 flex items-baseline gap-1">
                  <span class="text-xl font-bold font-sans text-slate-900 tracking-tight leading-none">{{ props.initialStats?.operating_wkp_count || 21 }}</span>
                  <span class="text-xs font-semibold text-slate-500">WKP</span>
                </div>
                <span class="text-[11px] text-slate-400 block mt-1 leading-tight">Tahap Eksploitasi / IPB</span>
              </div>
            </div>

            <!-- Single-Line Clean Footer -->
            <div class="pt-2.5 border-t border-[#EFF3EA] flex items-center justify-between text-[11px] text-[#8A998E]">
              <span class="whitespace-nowrap">Sumber: Ditjen EBTKE Kementerian ESDM</span>
              <span class="inline-flex items-center gap-1 font-medium text-[#5C9A11] shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E]"></span>
                Terverifikasi
              </span>
            </div>
          </div>
        </transition>
          </div>

        </div>
      </div>

      <!-- ─── 3 & 4. Floating Filter & Layer Panels (Aligned with Container Grid) ─── -->
      <div v-show="!cleanCanvasMode && (filterPopoverOpen || layerControlOpen)" class="absolute top-36 left-0 right-0 z-40 pointer-events-none px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto flex flex-wrap items-start gap-4">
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
          v-if="filterPopoverOpen"
          class="pointer-events-auto relative z-30 w-[360px] sm:w-[408px] max-w-[calc(100vw-2rem)] max-h-[calc(100vh-10.5rem)] bg-white/98 backdrop-blur-xl rounded-[24px] shadow-[0_20px_50px_rgba(20,38,8,0.14)] ring-1 ring-[#DDE5D3]/80 flex flex-col overflow-hidden text-xs text-[#111C10]"
        >
          <!-- Sticky Header -->
          <div class="px-4 py-3 flex items-center justify-between border-b border-[#EFF3EA] bg-[#FAFDF7] shrink-0">
            <div class="flex items-center gap-2 min-w-0">
              <span class="w-6 h-6 rounded-lg bg-[#EEF8D6] text-[#3F6B0B] flex items-center justify-center shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
              </span>
              <span class="font-bold text-geonusa-primary tracking-tight truncate">Filter Geospasial</span>
              <span
                v-if="activeFiltersCount > 0"
                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#C9F330] text-[#142608] tabular-nums shrink-0"
              >
                {{ activeFiltersCount }}
              </span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button
                v-if="activeFiltersCount > 0"
                type="button"
                @click="resetFilters"
                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-[#3F6B0B] bg-[#EEF8D6] hover:bg-[#C9F330] transition-colors"
              >
                Reset
              </button>
              <button
                type="button"
                @click="filterPopoverOpen = false"
                class="w-6 h-6 rounded-lg flex items-center justify-center text-geonusa-muted hover:text-geonusa-text hover:bg-[#EFF3EA] text-sm transition-colors"
                title="Tutup Filter"
              >
                &times;
              </button>
            </div>
          </div>

          <!-- Dismissible Active Filter Chips Bar -->
          <div
            v-if="activeFilterChips.length > 0"
            class="px-3.5 py-2 border-b border-[#EFF3EA] bg-[#F9FBF6] flex flex-wrap gap-1.5 shrink-0"
          >
            <button
              v-for="chip in activeFilterChips"
              :key="chip.key"
              type="button"
              @click="chip.clear()"
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-[#EEF8D6] text-[#142608] hover:bg-[#C9F330] transition-colors max-w-[180px]"
              :title="`Hapus filter: ${chip.label}`"
            >
              <span class="truncate">{{ chip.label }}</span>
              <span class="text-[#3F6B0B] font-bold leading-none shrink-0">&times;</span>
            </button>
          </div>

          <!-- 3-Tab Segmented Navigation -->
          <div class="px-3.5 pt-3 pb-2 shrink-0">
            <div class="p-1 rounded-2xl bg-[#F2F5EE] grid grid-cols-3 gap-1">
              <button
                type="button"
                @click="filterActiveTab = 'wkp'"
                :class="[
                  'py-1.5 px-2 rounded-xl text-[11px] font-semibold transition-all text-center truncate',
                  filterActiveTab === 'wkp'
                    ? 'bg-white text-[#142608] shadow-xs font-bold'
                    : 'text-[#5A6B58] hover:text-[#111C10]'
                ]"
              >
                Saringan WKP
              </button>
              <button
                type="button"
                @click="filterActiveTab = 'layers'"
                :class="[
                  'py-1.5 px-2 rounded-xl text-[11px] font-semibold transition-all text-center truncate',
                  filterActiveTab === 'layers'
                    ? 'bg-white text-[#142608] shadow-xs font-bold'
                    : 'text-[#5A6B58] hover:text-[#111C10]'
                ]"
              >
                Elemen Peta
              </button>
              <button
                type="button"
                @click="filterActiveTab = 'grid'"
                :class="[
                  'py-1.5 px-2 rounded-xl text-[11px] font-semibold transition-all inline-flex items-center justify-center gap-1.5 truncate',
                  filterActiveTab === 'grid'
                    ? 'bg-white text-[#142608] shadow-xs font-bold'
                    : 'text-[#5A6B58] hover:text-[#111C10]'
                ]"
              >
                <span
                  class="w-1.5 h-1.5 rounded-full shrink-0 transition-colors"
                  :class="activeLayers.powerGrid ? 'bg-[#65A30D]' : 'bg-[#BAC5B5]'"
                ></span>
                <span class="truncate">Jaringan PLN</span>
              </button>
            </div>
          </div>

          <!-- Scrollable Focused Tab Body -->
          <div class="px-4 pb-4 pt-1 overflow-y-auto flex-1">
            <!-- ─── TAB 1: SARINGAN WKP ─────────────────────────────────── -->
            <div v-if="filterActiveTab === 'wkp'" class="space-y-4">
              <!-- Fokus Cepat (2x2 Visual Cards) -->
              <div>
                <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider block mb-1.5">Fokus Cepat</label>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    @click="applyPreset('all')"
                    :class="[
                      'p-2.5 rounded-2xl text-left transition-all border',
                      activePreset === 'all'
                        ? 'bg-[#F4FCE3] border-[#82B82E] shadow-xs'
                        : 'bg-[#F9FBF6] border-[#EFF3EA] hover:bg-[#F4FCE3]/60'
                    ]"
                  >
                    <div class="flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full bg-[#16A34A] shrink-0"></span>
                      <span class="text-[11.5px] font-bold text-[#111C10]">Semua Data</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block mt-0.5 pl-3.5">WKP, PLTP & geologi</span>
                  </button>

                  <button
                    type="button"
                    @click="applyPreset('infrastructure')"
                    :class="[
                      'p-2.5 rounded-2xl text-left transition-all border',
                      activePreset === 'infrastructure'
                        ? 'bg-[#F4FCE3] border-[#82B82E] shadow-xs'
                        : 'bg-[#F9FBF6] border-[#EFF3EA] hover:bg-[#F4FCE3]/60'
                    ]"
                  >
                    <div class="flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full bg-[#15803D] ring-2 ring-[#C9F330] shrink-0"></span>
                      <span class="text-[11.5px] font-bold text-[#111C10]">Fokus PLTP</span>
                    </div>
                    <span class="text-[10px] text-[#3F6B0B] font-medium block mt-0.5 pl-3.5">{{ new Intl.NumberFormat('id-ID').format(totalPltpCapacity) }} MW aktif</span>
                  </button>

                  <button
                    type="button"
                    @click="applyPreset('potential')"
                    :class="[
                      'p-2.5 rounded-2xl text-left transition-all border',
                      activePreset === 'potential'
                        ? 'bg-[#F4FCE3] border-[#82B82E] shadow-xs'
                        : 'bg-[#F9FBF6] border-[#EFF3EA] hover:bg-[#F4FCE3]/60'
                    ]"
                  >
                    <div class="flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full bg-[#74C476] shrink-0"></span>
                      <span class="text-[11.5px] font-bold text-[#111C10]">Eksplorasi WKP</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block mt-0.5 pl-3.5">{{ layerCounts.wkpExploration }} titik potensi</span>
                  </button>

                  <button
                    type="button"
                    @click="applyPreset('powergrid')"
                    :class="[
                      'p-2.5 rounded-2xl text-left transition-all border',
                      activePreset === 'powergrid'
                        ? 'bg-[#F4FCE3] border-[#82B82E] shadow-xs'
                        : 'bg-[#F9FBF6] border-[#EFF3EA] hover:bg-[#F4FCE3]/60'
                    ]"
                  >
                    <div class="flex items-center gap-1.5">
                      <svg class="w-3 h-3 text-[#5C9A11] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                      </svg>
                      <span class="text-[11.5px] font-bold text-[#111C10]">Integrasi PLN</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block mt-0.5 pl-4.5">Grid & RUPTL nasional</span>
                  </button>
                </div>
              </div>

              <!-- Wilayah & Operator (2-Column Row) -->
              <div class="grid grid-cols-2 gap-2.5">
                <div>
                  <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider block mb-1">Kepulauan</label>
                  <select v-model="selectedIsland" class="w-full text-[11px] rounded-xl bg-[#F9FBF6] border border-[#EFF3EA] px-2.5 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330] font-medium">
                    <option v-for="isl in islands" :key="isl.name" :value="isl.value">
                      {{ isl.name }}{{ isl.value ? ` (${islandCounts[isl.value] || 0})` : ` (${allWkps.length})` }}
                    </option>
                  </select>
                </div>
                <div>
                  <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider block mb-1">Operator / BU</label>
                  <select v-model="selectedDeveloper" class="w-full text-[11px] rounded-xl bg-[#F9FBF6] border border-[#EFF3EA] px-2.5 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330] font-medium">
                    <option value="">Semua ({{ developerOptions.length }})</option>
                    <option v-for="dev in developerOptions" :key="dev.name" :value="dev.name">
                      {{ dev.name }} ({{ dev.count }})
                    </option>
                  </select>
                </div>
              </div>

              <!-- Status Pengembangan WKP -->
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider">Status Pengembangan</label>
                  <button
                    v-if="selectedStatus"
                    type="button"
                    @click="selectedStatus = ''"
                    class="text-[10px] font-semibold text-[#5C9A11] hover:underline"
                  >
                    Semua
                  </button>
                </div>
                <div class="flex flex-wrap gap-1.5">
                  <button
                    type="button"
                    @click="selectedStatus = ''"
                    :class="[
                      'px-2.5 py-1 rounded-full text-[10.5px] font-semibold transition-all inline-flex items-center gap-1',
                      selectedStatus === '' ? 'bg-[#142608] text-white shadow-xs' : 'bg-[#F9FBF6] text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3]'
                    ]"
                  >
                    <span>Semua</span>
                    <span class="font-mono text-[9.5px] opacity-80">{{ allWkps.length }}</span>
                  </button>
                  <button
                    v-for="st in statuses"
                    :key="st.value"
                    type="button"
                    @click="selectedStatus = selectedStatus === st.value ? '' : st.value"
                    :class="[
                      'px-2.5 py-1 rounded-full text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      selectedStatus === st.value ? 'bg-[#C9F330] text-[#142608] shadow-xs font-bold' : 'bg-[#F9FBF6] text-[#455644] hover:text-[#111C10] hover:bg-[#F4FCE3]'
                    ]"
                  >
                    <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="{ backgroundColor: st.color }"></span>
                    <span>{{ st.label }}</span>
                    <span class="font-mono text-[9.5px] opacity-75">{{ statusCounts[st.value] || 0 }}</span>
                  </button>
                </div>
              </div>

              <!-- Kapasitas / Potensi Minimum (5-Segment Bar) -->
              <div>
                <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider block mb-1.5">Kapasitas / Potensi Minimum</label>
                <div class="grid grid-cols-5 gap-1 p-1 rounded-xl bg-[#F4F6F0]">
                  <button
                    v-for="th in capacityThresholds"
                    :key="th"
                    type="button"
                    @click="minCapacityMw = th"
                    :class="[
                      'py-1.5 rounded-lg text-[10.5px] font-semibold transition-all text-center tabular-nums',
                      minCapacityMw === th ? 'bg-[#C9F330] text-[#142608] shadow-xs font-bold' : 'text-[#5A6B58] hover:text-[#111C10]'
                    ]"
                  >
                    {{ th === 0 ? 'Semua' : `${th}+ MW` }}
                  </button>
                </div>
              </div>
            </div>

            <!-- ─── TAB 2: ELEMEN PETA (iOS-STYLE TOGGLE SWITCHES) ─────── -->
            <div v-else-if="filterActiveTab === 'layers'" class="space-y-2">
              <!-- Unit PLTP Operasional -->
              <label class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/70 cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 28" fill="none">
                    <path d="M12 1.5C6.48 1.5 2 5.98 2 11.5c0 6.84 7.77 13.78 9.48 15.22a.8.8 0 001.04 0C14.23 25.28 22 18.34 22 11.5 22 5.98 17.52 1.5 12 1.5z" fill="#16A34A" stroke="#FFFFFF" stroke-width="1.6"/>
                    <circle cx="12" cy="11.2" r="4.5" fill="#FAFDF7"/>
                  </svg>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[11.5px] font-bold text-[#111C10] truncate">Unit PLTP Operasional</span>
                      <span class="text-[10px] font-mono text-[#3F6B0B] font-semibold shrink-0">{{ layerCounts.pltpOperational }} unit</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block truncate">Pin lokasi pembangkit aktif</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input
                    type="checkbox"
                    v-model="activeLayers.pltpOperational"
                    @change="activeLayers.pltpOperational && (activeLayers.wkpCentroids = true)"
                    class="sr-only peer"
                  />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>

              <!-- Titik WKP Eksplorasi & Potensi -->
              <label class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/70 cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-3.5 h-3.5 rounded-full bg-[#74C476] border border-white ring-1 ring-[#3F6B0B]/30 shrink-0"></span>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[11.5px] font-bold text-[#111C10] truncate">Titik WKP Eksplorasi & Potensi</span>
                      <span class="text-[10px] font-mono text-[#5A6B58] shrink-0">{{ layerCounts.wkpExploration }} titik</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block truncate">Area survei, pengembangan & potensi</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input
                    type="checkbox"
                    v-model="activeLayers.wkpExploration"
                    @change="activeLayers.wkpExploration && (activeLayers.wkpCentroids = true)"
                    class="sr-only peer"
                  />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>

              <!-- Batas Area Konsesi WKP -->
              <label class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/70 cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-3.5 h-3.5 rounded-xs bg-[#82B82E]/80 border border-[#114B43] shrink-0"></span>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[11.5px] font-bold text-[#111C10] truncate">Batas Area Konsesi WKP</span>
                      <span class="text-[10px] font-mono text-[#5A6B58] shrink-0">{{ layerCounts.wkpPolygons }} area</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block truncate">Poligon batas wilayah (nonaktif default)</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input
                    type="checkbox"
                    v-model="activeLayers.wkpPolygons"
                    class="sr-only peer"
                  />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>

              <!-- Struktur Geologi & Vulkanik + 2 Sub-Pills -->
              <div class="px-3 py-2.5 rounded-2xl bg-[#F9FBF6] space-y-2">
                <div class="flex items-center justify-between gap-3">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-3.5 h-0.5 bg-[#DC2626] rounded-full shrink-0"></span>
                    <div class="min-w-0">
                      <span class="text-[11.5px] font-bold text-[#111C10] block truncate">Struktur Geologi & Vulkanik</span>
                      <span class="text-[10px] text-[#5A6B58] block truncate">Busur gunung api & zona sesar aktif</span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="toggleGeologyAll()"
                    role="switch"
                    :aria-checked="activeLayers.volcanicArcs || activeLayers.activeFaults"
                    :class="[
                      'relative inline-flex items-center w-9 h-5 rounded-full transition-colors shrink-0',
                      activeLayers.volcanicArcs || activeLayers.activeFaults ? 'bg-[#82B82E]' : 'bg-[#DDE5D3]'
                    ]"
                  >
                    <span
                      :class="[
                        'w-4 h-4 rounded-full bg-white shadow-xs transition-transform',
                        activeLayers.volcanicArcs || activeLayers.activeFaults ? 'translate-x-4.5' : 'translate-x-0.5'
                      ]"
                    ></span>
                  </button>
                </div>

                <div class="flex flex-wrap gap-1.5 pl-6">
                  <button
                    type="button"
                    @click="activeLayers.volcanicArcs = !activeLayers.volcanicArcs; if (activeLayers.volcanicArcs) activeLayers.geologicalStructures = true"
                    :class="[
                      'px-2.5 py-1 rounded-full text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.volcanicArcs ? 'bg-[#FFF1E8] text-[#9A3412] ring-1 ring-[#EA580C]/40' : 'bg-white text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-2.5 shrink-0" style="height:0;border-top:2px dashed #EA580C"></span>
                    <span>Busur Magmatik ({{ layerCounts.volcanicArcs }})</span>
                  </button>
                  <button
                    type="button"
                    @click="activeLayers.activeFaults = !activeLayers.activeFaults; if (activeLayers.activeFaults) activeLayers.geologicalStructures = true"
                    :class="[
                      'px-2.5 py-1 rounded-full text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.activeFaults ? 'bg-[#FEF2F2] text-[#991B1B] ring-1 ring-[#DC2626]/40' : 'bg-white text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-2.5 h-0.5 bg-[#DC2626] rounded-full shrink-0"></span>
                    <span>Zona Sesar Aktif ({{ layerCounts.activeFaults }})</span>
                  </button>
                </div>
              </div>

              <!-- Batas Kedaulatan NKRI -->
              <label class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/70 cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-3.5 h-0.5 bg-[#82B82E] rounded-full shrink-0"></span>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[11.5px] font-bold text-[#111C10] truncate">Batas Kedaulatan NKRI</span>
                      <span class="text-[10px] font-mono text-[#5A6B58] shrink-0">Resmi</span>
                    </div>
                    <span class="text-[10px] text-[#5A6B58] block truncate">Garis batas teritorial Indonesia</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input
                    type="checkbox"
                    v-model="activeLayers.indonesiaBorder"
                    class="sr-only peer"
                  />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>
            </div>

            <!-- ─── TAB 3: JARINGAN PLN ─────────────────────────────────── -->
            <div v-else class="space-y-3">
              <!-- Master Switch Card -->
              <div class="px-3.5 py-3 rounded-2xl bg-[#F4FCE3]/80 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <span class="text-[12px] font-bold text-[#142608] block truncate">Jaringan Listrik Nasional</span>
                  <span class="text-[10px] text-[#3F6B0B] block truncate">Transmisi PLN, GI/GITET & RUPTL 2025–2034</span>
                </div>
                <button
                  type="button"
                  @click="togglePowerGrid()"
                  role="switch"
                  :aria-checked="activeLayers.powerGrid"
                  class="inline-flex items-center gap-2 shrink-0"
                >
                  <span
                    :class="[
                      'text-[10px] font-bold px-2 py-0.5 rounded-full',
                      activeLayers.powerGrid ? 'bg-[#C9F330] text-[#142608]' : 'bg-white text-[#5A6B58]'
                    ]"
                  >
                    {{ activeLayers.powerGrid ? 'ON' : 'OFF' }}
                  </span>
                  <span
                    :class="[
                      'relative inline-flex items-center w-9 h-5 rounded-full transition-colors',
                      activeLayers.powerGrid ? 'bg-[#65A30D]' : 'bg-[#CBD5C0]'
                    ]"
                  >
                    <span
                      :class="[
                        'w-4 h-4 rounded-full bg-white shadow-xs transition-transform',
                        activeLayers.powerGrid ? 'translate-x-4.5' : 'translate-x-0.5'
                      ]"
                    ></span>
                  </span>
                </button>
              </div>

              <!-- Jalur Evakuasi PLTP ke Grid -->
              <label class="flex items-center justify-between gap-3 px-3 py-2 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/70 cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-4 shrink-0" style="height:0;border-top:2px dashed #FF6600"></span>
                  <div class="min-w-0">
                    <span class="text-[11.5px] font-bold text-[#111C10] truncate block">Jalur Evakuasi PLTP ke Grid</span>
                    <span class="text-[10px] text-[#5A6B58] font-mono">26 jalur koneksi</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input type="checkbox" v-model="activeLayers.gridPltpConnections" @change="enablePowerGridLayer('gridPltpConnections')" class="sr-only peer" />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>

              <!-- Saluran Transmisi & Gardu Induk (Compact 1-Click Pill Grid) -->
              <div>
                <label class="text-[10px] font-bold text-geonusa-muted uppercase tracking-wider block mb-1.5">Saluran Transmisi & Gardu Induk</label>
                <div class="flex flex-wrap gap-1.5">
                  <button
                    type="button"
                    @click="activeLayers.grid500 = !activeLayers.grid500; enablePowerGridLayer('grid500')"
                    :class="[
                      'px-2.5 py-1.5 rounded-xl text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.grid500 ? 'bg-[#F4FCE3] text-[#142608] ring-1 ring-[#82B82E]' : 'bg-[#F9FBF6] text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-3 rounded-full shrink-0" style="height:3.5px;background:#d62728"></span>
                    <span>SUTET 500 kV (321)</span>
                  </button>
                  <button
                    type="button"
                    @click="activeLayers.grid275 = !activeLayers.grid275; enablePowerGridLayer('grid275')"
                    :class="[
                      'px-2.5 py-1.5 rounded-xl text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.grid275 ? 'bg-[#F4FCE3] text-[#142608] ring-1 ring-[#82B82E]' : 'bg-[#F9FBF6] text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-3 rounded-full shrink-0" style="height:3px;background:#9467bd"></span>
                    <span>SUTET 275 kV (162)</span>
                  </button>
                  <button
                    type="button"
                    @click="activeLayers.grid150 = !activeLayers.grid150; enablePowerGridLayer('grid150')"
                    :class="[
                      'px-2.5 py-1.5 rounded-xl text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.grid150 ? 'bg-[#F4FCE3] text-[#142608] ring-1 ring-[#82B82E]' : 'bg-[#F9FBF6] text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-3 rounded-full shrink-0" style="height:2px;background:#1f77b4"></span>
                    <span>SUTT 150 kV (3.307)</span>
                  </button>
                  <button
                    type="button"
                    @click="activeLayers.grid70 = !activeLayers.grid70; enablePowerGridLayer('grid70')"
                    :class="[
                      'px-2.5 py-1.5 rounded-xl text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.grid70 ? 'bg-[#F4FCE3] text-[#142608] ring-1 ring-[#82B82E]' : 'bg-[#F9FBF6] text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-3 rounded-full shrink-0" style="height:1.5px;background:#2ca02c"></span>
                    <span>SUTT 70 kV (351)</span>
                  </button>
                  <button
                    type="button"
                    @click="activeLayers.gridSubstations = !activeLayers.gridSubstations; enablePowerGridLayer('gridSubstations')"
                    :class="[
                      'px-2.5 py-1.5 rounded-xl text-[10.5px] font-semibold transition-all inline-flex items-center gap-1.5',
                      activeLayers.gridSubstations ? 'bg-[#F4FCE3] text-[#142608] ring-1 ring-[#82B82E]' : 'bg-[#F9FBF6] text-[#7A8A78]'
                    ]"
                  >
                    <span class="w-2.5 h-2.5 bg-[#1f77b4] border border-[#222] shrink-0"></span>
                    <span>Gardu Induk GI (1.081)</span>
                  </button>
                </div>
              </div>

              <!-- Rencana RUPTL (2025-2034) -->
              <label class="flex items-center justify-between gap-3 px-3 py-2 rounded-2xl bg-[#FFFDF2] hover:bg-[#FFF9DC] cursor-pointer select-none transition-colors">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-4 shrink-0" style="height:0;border-top:2px dashed #666"></span>
                  <div class="min-w-0">
                    <span class="text-[11.5px] font-bold text-[#111C10] truncate block">Rencana RUPTL 2025–2034</span>
                    <span class="text-[10px] text-[#855A04] font-mono">337 proyek terencana</span>
                  </div>
                </div>
                <span class="relative inline-flex items-center shrink-0">
                  <input type="checkbox" v-model="activeLayers.gridPlanned" @change="enablePowerGridLayer('gridPlanned')" class="sr-only peer" />
                  <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                </span>
              </label>

              <!-- Pembangkit Nasional + Fuel Chips -->
              <div class="px-3 py-2.5 rounded-2xl bg-[#F9FBF6] space-y-2">
                <label class="flex items-center justify-between gap-3 cursor-pointer select-none">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-3 h-3 rounded-full bg-[#C9F330] ring-1 ring-[#3F6B0B] shrink-0"></span>
                    <div class="min-w-0">
                      <span class="text-[11.5px] font-bold text-[#111C10] truncate block">Pembangkit Nasional</span>
                      <span class="text-[10px] text-[#3F6B0B] font-mono font-semibold">{{ generatorTotal || 600 }} unit pembangkit</span>
                    </div>
                  </div>
                  <span class="relative inline-flex items-center shrink-0">
                    <input type="checkbox" v-model="activeLayers.gridGenerators" @change="enablePowerGridLayer('gridGenerators')" class="sr-only peer" />
                    <span class="w-9 h-5 rounded-full bg-[#DDE5D3] peer-checked:bg-[#82B82E] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                  </span>
                </label>

                <div v-if="activeLayers.gridGenerators" class="pt-1 border-t border-[#EFF3EA] space-y-1.5">
                  <div class="flex items-center justify-between text-[10px] text-[#5A6B58]">
                    <span class="font-semibold">Jenis Pembangkit</span>
                    <button
                      type="button"
                      @click="activeGeneratorFuels = generatorFuelCatalog.map(f => f.key)"
                      class="text-[#5C9A11] hover:underline font-semibold"
                    >
                      Pilih Semua
                    </button>
                  </div>
                  <div class="flex flex-wrap gap-1">
                    <button
                      v-for="fuel in generatorFuelCatalog"
                      :key="fuel.key"
                      type="button"
                      @click="toggleGeneratorFuel(fuel.key)"
                      :class="[
                        'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium transition-all',
                        activeGeneratorFuels.includes(fuel.key)
                          ? 'bg-[#EEF8D6] text-[#142608] font-semibold'
                          : 'bg-white text-[#8A998E] opacity-75 hover:opacity-100'
                      ]"
                    >
                      <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="{ backgroundColor: fuel.color }"></span>
                      <span>{{ fuel.label.split(' ')[0] }}</span>
                      <span v-if="fuel.count > 0" class="font-mono text-[9px] opacity-75">{{ fuel.count }}</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Sticky Live Summary Footer -->
          <div class="px-4 py-2.5 border-t border-[#EFF3EA] bg-[#FAFDF7] flex items-center justify-between gap-2 text-[10.5px] text-[#455644] shrink-0">
            <span class="truncate">
              Menampilkan <strong class="text-[#142608] tabular-nums">{{ filteredSummary.pltpCount }}</strong> PLTP &middot;
              <strong class="text-[#142608] tabular-nums">{{ filteredSummary.explorationCount }}</strong> WKP Eksplorasi
            </span>
            <span
              v-if="activeLayers.powerGrid"
              class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-[#C9F330] text-[#142608] shrink-0"
            >
              Grid ON
            </span>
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
          v-if="layerControlOpen"
          class="pointer-events-auto relative z-20 w-80 max-w-[calc(100vw-2rem)] bg-white/98 backdrop-blur-xl rounded-[24px] shadow-[0_16px_44px_rgba(20,38,8,0.12)] overflow-hidden text-[#111C10] transition-all flex flex-col"
        >
          <!-- Header -->
          <div class="px-4 py-3 flex items-center justify-between border-b border-[#EFF3EA] bg-geonusa-bg/50">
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
          <div class="p-3 space-y-2.5 overflow-y-auto max-h-[calc(100vh-175px)] scrollbar-thin">
            
            <!-- Category 1: WILAYAH KERJA PANAS BUMI -->
            <div class="rounded-2xl overflow-hidden bg-[#FAFDF7]">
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
                  <span class="text-3xs font-mono text-geonusa-muted">{{ layerCounts.wkpPolygons }}</span>
                  <svg class="w-3.5 h-3.5 text-geonusa-muted transition-transform duration-200" :class="accordionOpen.wkp ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.wkp" class="p-3 space-y-2.5 text-xs">
                <!-- WKP Polygons -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.wkpPolygons" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#82B82E]"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Area Konsesi WKP (Polygon)</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.wkpPolygons }}</span>
                </label>

                <!-- Unit PLTP Operasional -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input
                      type="checkbox"
                      v-model="activeLayers.pltpOperational"
                      @change="activeLayers.pltpOperational && (activeLayers.wkpCentroids = true)"
                      class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]"
                    />
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 28" fill="none">
                      <path d="M12 1.5C6.48 1.5 2 5.98 2 11.5c0 6.84 7.77 13.78 9.48 15.22a.8.8 0 001.04 0C14.23 25.28 22 18.34 22 11.5 22 5.98 17.52 1.5 12 1.5z" fill="#16A34A" stroke="#FFFFFF" stroke-width="1.6"/>
                      <circle cx="12" cy="11.2" r="5" fill="#FAFDF7" stroke="#C9F330" stroke-width="1.2"/>
                      <path d="M12.6 7.5L9.3 11.6h2.3l-.6 3.3 3.5-4.1h-2.4l.5-3.3z" fill="#15803D"/>
                    </svg>
                    <span class="text-geonusa-text font-bold group-hover:text-geonusa-primary text-2xs">Unit PLTP Operasional</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-[#F4FCE3] rounded text-[#4D7C0F] font-semibold">{{ layerCounts.pltpOperational }}</span>
                </label>

                <!-- Titik WKP Eksplorasi & Potensi -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input
                      type="checkbox"
                      v-model="activeLayers.wkpExploration"
                      @change="activeLayers.wkpExploration && (activeLayers.wkpCentroids = true)"
                      class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]"
                    />
                    <span class="w-3 h-3 rounded-full bg-[#74C476] border border-white ring-1 ring-[#3F6B0B]/30 shrink-0 ml-0.5"></span>
                    <span class="text-geonusa-text font-medium group-hover:text-geonusa-primary text-2xs">Titik WKP Eksplorasi & Potensi</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-geonusa-bg rounded text-geonusa-muted">{{ layerCounts.wkpExploration }}</span>
                </label>
              </div>
            </div>

            <!-- Category 2: JARINGAN LISTRIK & ELEKTRIFIKASI NASIONAL -->
            <div class="rounded-2xl overflow-hidden bg-[#FAFDF7]">
              <div class="w-full px-3.5 py-2.5 flex items-center justify-between bg-[#F4FCE3]/80 hover:bg-[#F4FCE3] transition-colors">
                <button
                  type="button"
                  @click="accordionOpen.powerGrid = !accordionOpen.powerGrid"
                  class="flex items-center gap-2 text-left flex-1 min-w-0"
                >
                  <svg class="w-4 h-4 text-[#5C9A11] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                  </svg>
                  <span class="text-2xs font-bold text-[#111C10] uppercase tracking-wider truncate">2. Jaringan Listrik (Grid)</span>
                </button>
                <div class="flex items-center gap-2 shrink-0">
                  <button
                    type="button"
                    @click.stop="togglePowerGrid()"
                    :class="[
                      'px-2 py-0.5 rounded-full text-[10px] font-bold transition-all',
                      activeLayers.powerGrid
                        ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                        : 'bg-white text-[#5A6B58] hover:text-[#111C10]'
                    ]"
                    title="Tampilkan / Sembunyikan Seluruh Layer Kelistrikan"
                  >
                    {{ activeLayers.powerGrid ? 'ON' : 'OFF' }}
                  </button>
                  <button
                    type="button"
                    @click="accordionOpen.powerGrid = !accordionOpen.powerGrid"
                    class="p-0.5 text-[#5A6B58]"
                  >
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="accordionOpen.powerGrid ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                  </button>
                </div>
              </div>

              <div v-show="accordionOpen.powerGrid" class="p-3 space-y-2.5 text-xs">
                <!-- National Summary Strip -->
                <div class="px-2.5 py-2 rounded-xl bg-white/90 text-[10px] text-[#5A6B58] flex items-center justify-between gap-1.5">
                  <span class="font-semibold text-[#111C10]">Grid PLN & RUPTL</span>
                  <span class="font-mono text-[#4D7C0F] font-semibold">4.141 ruas · 1.681 titik</span>
                </div>

                <!-- Jalur Evakuasi PLTP ke Grid -->
                <label class="flex items-center justify-between cursor-pointer select-none group px-2.5 py-1.5 rounded-xl bg-[#F4FCE3]/80">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.gridPltpConnections" @change="enablePowerGridLayer('gridPltpConnections')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 shrink-0" style="height:0;border-top:2px dashed #FF6600"></span>
                    <span class="text-[#142608] font-semibold group-hover:text-[#5C9A11] text-2xs">Koneksi Evakuasi PLTP &rarr; Grid</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#3F6B0B] font-semibold">26</span>
                </label>

                <!-- Rencana RUPTL Opt-in Toggle (default OFF sama seperti preview_indonesia.html) -->
                <label class="flex items-center justify-between cursor-pointer select-none group px-2.5 py-1.5 rounded-xl bg-[#FFFDF2]">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.gridPlanned" @change="enablePowerGridLayer('gridPlanned')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 shrink-0" style="height:0;border-top:2px dashed #666"></span>
                    <span class="text-[#111C10] font-semibold group-hover:text-[#5C9A11] text-2xs">Rencana RUPTL (2025–2034)</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-[#FFF4D6] rounded text-[#855A04]">337</span>
                </label>

                <!-- SUTET 500 kV -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.grid500" @change="enablePowerGridLayer('grid500')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 rounded-full shrink-0" style="height:4px;background:#d62728"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">SUTET 500 kV Backbone</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">321</span>
                </label>

                <!-- SUTET 275 kV -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.grid275" @change="enablePowerGridLayer('grid275')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 rounded-full shrink-0" style="height:3px;background:#9467bd"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">SUTET 275 kV Regional</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">162</span>
                </label>

                <!-- SUTT 150 kV -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.grid150" @change="enablePowerGridLayer('grid150')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 rounded-full shrink-0" style="height:2px;background:#1f77b4"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">SUTT 150 kV Primer</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">3.307</span>
                </label>

                <!-- SUTT 70 kV -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.grid70" @change="enablePowerGridLayer('grid70')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-4 rounded-full shrink-0" style="height:1.5px;background:#2ca02c"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">SUTT 70 kV Sub-Transmisi</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">351</span>
                </label>

                <!-- Substations (Gardu Induk) -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.gridSubstations" @change="enablePowerGridLayer('gridSubstations')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 bg-[#1f77b4] border border-[#222] shrink-0"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">Gardu Induk (GI / GITET)</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">1.081</span>
                </label>

                <!-- Generators (Pembangkit Listrik) -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.gridGenerators" @change="enablePowerGridLayer('gridGenerators')" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-2.5 h-2.5 rounded-full bg-[#C9F330] ring-1 ring-[#3F6B0B]"></span>
                    <span class="text-[#111C10] font-bold group-hover:text-[#5C9A11] text-2xs">Pembangkit Nasional</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-[#F4FCE3] rounded text-[#4D7C0F] font-bold">{{ generatorTotal || 600 }}</span>
                </label>

                <!-- Interactive Generator Fuel Filter Chips -->
                <div v-if="activeLayers.gridGenerators" class="pt-1.5 space-y-1.5">
                  <div class="flex items-center justify-between text-[10px] text-[#5A6B58]">
                    <span class="font-semibold">Filter Jenis Pembangkit</span>
                    <button
                      type="button"
                      @click="activeGeneratorFuels = generatorFuelCatalog.map(f => f.key)"
                      class="text-[#5C9A11] hover:underline font-semibold"
                    >
                      Semua
                    </button>
                  </div>
                  <div class="flex flex-wrap gap-1.5">
                    <button
                      v-for="fuel in generatorFuelCatalog"
                      :key="fuel.key"
                      type="button"
                      @click="toggleGeneratorFuel(fuel.key)"
                      :class="[
                        'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-medium transition-all cursor-pointer',
                        activeGeneratorFuels.includes(fuel.key)
                          ? 'bg-[#EEF8D6] text-[#142608] font-semibold ring-1 ring-[#82B82E]/35 shadow-2xs'
                          : 'bg-white/80 text-[#8A998E] opacity-60 hover:opacity-100'
                      ]"
                    >
                      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <defs>
                          <linearGradient :id="'filter-hex-' + fuel.key" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" :stop-color="FUEL_HEX_THEMES[fuel.key]?.top || fuel.color" />
                            <stop offset="100%" :stop-color="FUEL_HEX_THEMES[fuel.key]?.bottom || fuel.stroke" />
                          </linearGradient>
                        </defs>
                        <path
                          :d="HEX_ICON_SVG_PATH"
                          :fill="`url(#filter-hex-${fuel.key})`"
                          stroke="#FFFFFF"
                          stroke-width="1.2"
                        />
                        <path
                          v-if="FUEL_HEX_THEMES[fuel.key]?.fillPath"
                          :d="FUEL_HEX_THEMES[fuel.key].fillPath"
                          fill="#FFFFFF"
                        />
                        <path
                          v-if="FUEL_HEX_THEMES[fuel.key]?.strokePath"
                          :d="FUEL_HEX_THEMES[fuel.key].strokePath"
                          stroke="#FFFFFF"
                          stroke-width="1.8"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                      <span>{{ fuel.label.split(' ')[0] }}</span>
                      <span class="font-mono text-[9px] opacity-75">{{ fuel.count }}</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Category 3: GEOLOGI & SESAR -->
            <div class="rounded-2xl overflow-hidden bg-[#FAFDF7]">
              <button
                type="button"
                @click="accordionOpen.geology = !accordionOpen.geology"
                class="w-full px-3.5 py-2.5 flex items-center justify-between bg-[#F4FCE3]/60 hover:bg-[#F4FCE3] text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 19l5.5-9.5L13 16l3.5-5.5L21 19H3z" />
                  </svg>
                  <span class="text-2xs font-bold text-[#111C10] uppercase tracking-wider">3. Geologi & Sesar</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-[#5A6B58]">{{ layerCounts.geologicalStructures }}</span>
                  <svg class="w-3.5 h-3.5 text-[#5A6B58] transition-transform duration-200" :class="accordionOpen.geology ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.geology" class="p-3 space-y-2.5 text-xs">
                <!-- Busur Magmatik Vulkanik -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input
                      type="checkbox"
                      v-model="activeLayers.volcanicArcs"
                      @change="activeLayers.volcanicArcs && (activeLayers.geologicalStructures = true)"
                      class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]"
                    />
                    <span class="w-3.5 shrink-0" style="height:0;border-top:2px dashed #EA580C"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">Busur Magmatik Vulkanik</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">{{ layerCounts.volcanicArcs }}</span>
                </label>

                <!-- Zona Sesar Aktif -->
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input
                      type="checkbox"
                      v-model="activeLayers.activeFaults"
                      @change="activeLayers.activeFaults && (activeLayers.geologicalStructures = true)"
                      class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]"
                    />
                    <span class="w-3.5 h-0.5 bg-[#DC2626] rounded-full shrink-0"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">Zona Sesar Aktif</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">{{ layerCounts.activeFaults }}</span>
                </label>
              </div>
            </div>

            <!-- Category 4: ADMINISTRASI -->
            <div class="rounded-2xl overflow-hidden bg-[#FAFDF7]">
              <button
                type="button"
                @click="accordionOpen.admin = !accordionOpen.admin"
                class="w-full px-3.5 py-2.5 flex items-center justify-between bg-[#F4FCE3]/60 hover:bg-[#F4FCE3] text-left transition-colors"
              >
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <span class="text-2xs font-bold text-[#111C10] uppercase tracking-wider">4. Administrasi & Batas RI</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-3xs font-mono text-[#5A6B58]">NKRI</span>
                  <svg class="w-3.5 h-3.5 text-[#5A6B58] transition-transform duration-200" :class="accordionOpen.admin ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <div v-show="accordionOpen.admin" class="p-3 space-y-2.5 text-xs">
                <label class="flex items-center justify-between cursor-pointer select-none group">
                  <div class="flex items-center gap-2.5">
                    <input type="checkbox" v-model="activeLayers.indonesiaBorder" class="rounded accent-[#65A30D] focus:ring-[#C9F330] h-4 w-4 border-[#DDE5D3] text-[#82B82E]" />
                    <span class="w-3 h-0.5 bg-[#82B82E]"></span>
                    <span class="text-[#111C10] font-medium group-hover:text-[#5C9A11] text-2xs">Batas Kedaulatan RI</span>
                  </div>
                  <span class="text-3xs font-mono px-1.5 py-0.5 bg-white rounded text-[#5A6B58]">Resmi</span>
                </label>
              </div>
            </div>
          </div>
        </div>
      </transition>
        </div>
      </div>

      <!-- ─── 6. Bottom-Left Floating Geospatial Legend ────────────────────── -->
      <div v-show="!cleanCanvasMode && !layerControlOpen" class="absolute bottom-6 left-4 z-20 hidden md:block">
        <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] p-3 text-2xs max-w-sm text-[#111C10]">
          <div class="flex items-center justify-between gap-3 pb-1.5 border-b border-[#EFF3EA] text-3xs font-bold text-[#5C9A11] uppercase tracking-wider font-sans">
            <span class="flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              Legenda Geospasial
            </span>
            <span class="text-[#8A998E] font-sans font-semibold">EPSG:4326</span>
          </div>
          <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 pt-2 text-3xs">
            <div class="flex items-center gap-1.5">
              <svg class="w-3.5 h-4 shrink-0" viewBox="0 0 24 28" fill="none">
                <path d="M12 1.5C6.48 1.5 2 5.98 2 11.5c0 6.84 7.77 13.78 9.48 15.22a.8.8 0 001.04 0C14.23 25.28 22 18.34 22 11.5 22 5.98 17.52 1.5 12 1.5z" fill="#16A34A" stroke="#FFFFFF" stroke-width="1.6"/>
                <circle cx="12" cy="11.2" r="5" fill="#FAFDF7" stroke="#C9F330" stroke-width="1.2"/>
                <path d="M12.6 7.5L9.3 11.6h2.3l-.6 3.3 3.5-4.1h-2.4l.5-3.3z" fill="#15803D"/>
              </svg>
              <span class="text-[#111C10] truncate font-bold">Unit PLTP Operasional</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#74c476] border border-white ring-1 ring-[#DDE5D3] shrink-0"></span>
              <span class="text-[#111C10] truncate">Titik WKP Eksplorasi</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-xs bg-[#82B82E] shrink-0"></span>
              <span class="text-[#111C10] truncate">Batas Konsesi WKP</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-3.5 h-0.5 bg-red-500 border-t border-dashed border-red-400 shrink-0"></span>
              <span class="text-[#111C10] truncate">Busur Magma & Sesar</span>
            </div>
          </div>

          <!-- Legenda Jaringan Listrik & Node Heksagonal Pembangkit GEONUSA -->
          <div v-if="activeLayers.powerGrid" class="mt-2.5 pt-2 border-t border-[#EFF3EA] space-y-2">
            <div class="flex items-center justify-between text-[10px] font-bold text-[#3F6B0B] uppercase tracking-wider">
              <span>Jaringan Listrik Nasional</span>
              <span class="font-mono text-[#8A998E] font-medium">PLN / RUPTL</span>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-3xs">
              <div class="flex items-center gap-1.5"><span class="w-4 rounded-full shrink-0" style="height:4px;background:#d62728"></span><span class="text-[#111C10] truncate">500 kV</span></div>
              <div class="flex items-center gap-1.5"><span class="w-4 rounded-full shrink-0" style="height:3px;background:#9467bd"></span><span class="text-[#111C10] truncate">275 kV</span></div>
              <div class="flex items-center gap-1.5"><span class="w-4 rounded-full shrink-0" style="height:2px;background:#1f77b4"></span><span class="text-[#111C10] truncate">150 kV</span></div>
              <div class="flex items-center gap-1.5"><span class="w-4 rounded-full shrink-0" style="height:1.5px;background:#2ca02c"></span><span class="text-[#111C10] truncate">70 kV</span></div>
              <div class="flex items-center gap-1.5"><span class="w-4 shrink-0" style="height:0;border-top:2px dashed #666"></span><span class="text-[#111C10] truncate">Rencana RUPTL</span></div>
              <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-[#1f77b4] border border-[#222] shrink-0"></span><span class="text-[#111C10] truncate">Gardu Induk</span></div>
            </div>
            <div class="pt-1 border-t border-[#EFF3EA]/80 grid grid-cols-2 gap-x-3 gap-y-1.5 text-3xs">
              <div v-for="pl in legendPlants" :key="pl.fuel" class="flex items-center gap-2 min-w-0">
                <svg class="w-[18px] h-[18px] shrink-0 drop-shadow-[0_1px_2px_rgba(20,38,8,0.18)]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <defs>
                    <linearGradient :id="'legend-hex-' + pl.fuel" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" :stop-color="pl.top" />
                      <stop offset="100%" :stop-color="pl.bottom" />
                    </linearGradient>
                  </defs>
                  <path
                    :d="HEX_ICON_SVG_PATH"
                    :fill="`url(#legend-hex-${pl.fuel})`"
                    stroke="#FFFFFF"
                    stroke-width="1.35"
                  />
                  <path
                    v-if="pl.fillPath"
                    :d="pl.fillPath"
                    fill="#FFFFFF"
                  />
                  <path
                    v-if="pl.strokePath"
                    :d="pl.strokePath"
                    stroke="#FFFFFF"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
                <span class="text-[#111C10] font-medium truncate">{{ pl.label }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ─── 7. Bottom-Right Floating Controls (Basemap & Zoom) ───────────── -->
      <div v-show="!cleanCanvasMode" class="absolute bottom-6 right-4 z-20 flex flex-col items-end gap-2.5">
        <!-- Navigation & Zoom Button Group -->
        <div class="flex flex-col bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] overflow-hidden text-[#111C10] divide-y divide-[#EFF3EA]">
          <button
            type="button"
            @click="map?.zoomIn()"
            class="p-2.5 hover:bg-[#F4FCE3] text-[#111C10] hover:text-[#5C9A11] transition-colors"
            title="Perbesar Peta (+)"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
          </button>
          <button
            type="button"
            @click="map?.zoomOut()"
            class="p-2.5 hover:bg-[#F4FCE3] text-[#111C10] hover:text-[#5C9A11] transition-colors"
            title="Perkecil Peta (-)"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
            </svg>
          </button>
          <button
            type="button"
            @click="resetMap"
            class="p-2.5 hover:bg-[#F4FCE3] text-[#111C10] hover:text-[#5C9A11] transition-colors"
            title="Reset Tampilan Seluruh Nusantara"
          >
            <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
          </button>
        </div>

        <!-- Floating Basemap Switcher Pill -->
        <div class="flex items-center p-1 bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_8px_28px_rgba(20,38,8,0.08)] text-xs font-semibold text-[#5A6B58] gap-0.5">
          <button
            type="button"
            @click="switchBasemap('atlas')"
            :class="[
              'px-3 py-1.5 rounded-xl transition-all text-2xs font-bold',
              currentBasemap === 'atlas'
                ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                : 'hover:text-[#111C10] hover:bg-[#F4FCE3]'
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
                ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                : 'hover:text-[#111C10] hover:bg-[#F4FCE3]'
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
                ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                : 'hover:text-[#111C10] hover:bg-[#F4FCE3]'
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
                ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                : 'hover:text-[#111C10] hover:bg-[#F4FCE3]'
            ]"
            title="Mode Gelap Analitik"
          >
            Dark
          </button>
        </div>
      </div>

        <!-- ─── 5. Right Feature Intelligence Drawer (Refined & Minimalist) ─── -->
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
            class="absolute top-24 right-4 w-[356px] max-w-[calc(100vw-2rem)] max-h-[calc(100vh-7.5rem)] bg-white/98 backdrop-blur-xl rounded-[24px] shadow-[0_16px_48px_rgba(20,38,8,0.12)] z-30 flex flex-col overflow-hidden"
          >
            <!-- Drawer Header -->
            <div class="p-4 border-b border-[#EFF3EA] bg-white/95 shrink-0">
              <div class="flex items-center justify-between gap-2">
                <!-- Status Badge -->
                <span
                  v-if="selectedFeature?.feature_type === 'power_plant'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4FCE3] text-[#3F6B0B]"
                >
                  <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E] animate-pulse"></span>
                  PLTP Operasional
                </span>
                <span
                  v-else
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                  :class="selectedWkp?.development_status === 'operation'
                    ? 'bg-[#F4FCE3] text-[#3F6B0B]'
                    : (selectedWkp?.development_status === 'construction'
                      ? 'bg-[#FEF6E0] text-[#855A04]'
                      : 'bg-[#EFF3EA] text-[#5A6B58]')"
                >
                  <span
                    class="w-1.5 h-1.5 rounded-full"
                    :class="selectedWkp?.development_status === 'operation'
                      ? 'bg-[#82B82E]'
                      : (selectedWkp?.development_status === 'construction' ? 'bg-amber-500' : 'bg-[#8A998E]')"
                  ></span>
                  {{ getStatusLabel(selectedWkp?.development_status) }}
                </span>

                <!-- Close Button -->
                <button
                  type="button"
                  @click="clearSelection"
                  class="p-1.5 text-[#8A998E] hover:text-[#111C10] hover:bg-[#F4FCE3] rounded-full transition-colors cursor-pointer"
                  title="Tutup Panel"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>

              <!-- Title & Single-Line Location -->
              <h3 class="text-[17px] font-bold text-[#111C10] leading-snug mt-2.5 tracking-tight">
                {{ drawerTitle }}
              </h3>
              <p v-if="drawerSubtitleWkp" class="text-[11px] font-semibold text-[#5C9A11] mt-0.5 truncate">{{ drawerSubtitleWkp }}</p>
              <div v-if="drawerLocationLabel" class="flex items-center gap-1.5 text-[11.5px] text-[#5A6B58] mt-1 font-medium">
                <svg class="w-3.5 h-3.5 text-[#5C9A11] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span class="truncate">{{ drawerLocationLabel }}</span>
              </div>
            </div>

            <!-- Drawer Scrollable Body -->
            <div class="flex-1 p-4 overflow-y-auto space-y-3 text-xs scrollbar-thin">
              <!-- Real Field Photograph Only (no fake cadastre placeholder) -->
              <div v-if="selectedFeature?.image_url || selectedWkp?.image_url" class="rounded-2xl overflow-hidden bg-[#F9FBF6]">
                <img
                  :src="selectedFeature?.image_url || selectedWkp?.image_url"
                  :alt="drawerTitle"
                  class="w-full h-36 object-cover"
                />
              </div>

              <!-- Key Metrics Grid (Kapasitas & Potensi) -->
              <div v-if="selectedWkp" class="grid grid-cols-2 gap-2.5">
                <div class="p-3 rounded-2xl bg-[#F9FBF6]">
                  <span class="text-[10px] font-semibold text-[#8A998E] uppercase tracking-wider block">Kapasitas PLTP</span>
                  <span class="text-[17px] font-bold text-[#5C9A11] font-sans block mt-0.5 leading-tight">
                    {{ (selectedFeature?.unit_capacity_mw || selectedWkp.installed_capacity_mw)
                      ? `${selectedFeature?.unit_capacity_mw || selectedWkp.installed_capacity_mw} MW`
                      : (selectedWkp.power_plants_count ? 'Aktif' : '0 MW') }}
                  </span>
                  <span
                    v-if="selectedFeature?.unit_capacity_mw && selectedWkp?.installed_capacity_mw && Number(selectedFeature.unit_capacity_mw) !== Number(selectedWkp.installed_capacity_mw)"
                    class="text-[10px] text-[#5A6B58] font-medium block mt-0.5"
                  >
                    Total WKP: {{ selectedWkp.installed_capacity_mw }} MW
                  </span>
                </div>
                <div class="p-3 rounded-2xl bg-[#F9FBF6]">
                  <span class="text-[10px] font-semibold text-[#8A998E] uppercase tracking-wider block">Potensi Teruji</span>
                  <span class="text-[17px] font-bold text-[#111C10] font-sans block mt-0.5 leading-tight">
                    {{ selectedWkp.proven_potential_mwe ? `${selectedWkp.proven_potential_mwe} MWe` : '—' }}
                  </span>
                </div>
              </div>

              <!-- Ringkasan WKP (Operator & Luas Konsesi) -->
              <div v-if="selectedWkp" class="p-3 rounded-2xl bg-[#F9FBF6] divide-y divide-[#EFF3EA] text-[11px]">
                <div :class="selectedWkp.area_km2 ? 'pb-2' : ''" class="flex justify-between items-start gap-3">
                  <span class="text-[#5A6B58] shrink-0">Pengembang / Operator</span>
                  <span class="font-bold text-[#111C10] text-right leading-snug">{{ selectedWkp.developer_name || selectedWkp.operator_name || 'Ditjen EBTKE ESDM' }}</span>
                </div>
                <div v-if="selectedWkp.area_km2" class="pt-2 flex justify-between items-center gap-2">
                  <span class="text-[#5A6B58]">Luas Konsesi</span>
                  <span class="font-bold text-[#111C10] font-sans">{{ selectedWkp.area_km2 }} km²</span>
                </div>
              </div>

              <!-- Koneksi Jaringan PLN Card -->
              <div
                v-if="selectedNearestSubstation || dedupedConnectedLines.length > 0 || selectedRuptlExpansions.length > 0"
                class="p-3 rounded-2xl bg-[#F4FCE3]/65 space-y-2.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="min-w-0">
                    <span class="text-[11px] font-bold text-[#142608] block truncate">Koneksi Jaringan PLN</span>
                    <span class="text-[10px] font-medium text-[#5A6B58] block truncate">
                      Sistem {{ selectedFeature?.grid_system || 'PLN' }}
                    </span>
                  </div>
                  <button
                    type="button"
                    @click="activatePltpGridCorridor()"
                    class="shrink-0 px-2.5 py-1 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-[10px] font-bold transition-colors cursor-pointer"
                    title="Aktifkan layer jaringan listrik & sorot jalur evakuasi PLTP"
                  >
                    {{ activeLayers.powerGrid ? 'Sorot Jalur' : 'Tampilkan Grid' }}
                  </button>
                </div>

                <!-- Gardu Induk Terdekat (1 Compact Row) -->
                <button
                  v-if="selectedNearestSubstation"
                  type="button"
                  @click="focusSubstationOnGrid(selectedNearestSubstation)"
                  class="w-full px-2.5 py-2 rounded-xl bg-white/95 hover:bg-white flex items-center justify-between gap-2 text-left transition-colors cursor-pointer"
                  title="Sorot Gardu Induk di peta"
                >
                  <div class="flex items-center gap-2 min-w-0">
                    <span
                      class="w-2.5 h-2.5 shrink-0 border border-[#222]"
                      :style="{ backgroundColor: VOLT_COLORS[selectedNearestSubstation.kv_max as keyof typeof VOLT_COLORS] || '#1f77b4' }"
                    ></span>
                    <span class="font-bold text-[#111C10] text-[11px] truncate">GI {{ selectedNearestSubstation.name }}</span>
                  </div>
                  <span class="font-mono font-semibold text-[10.5px] text-[#3F6B0B] shrink-0">
                    {{ selectedNearestSubstation.kv || selectedNearestSubstation.kv_max }} kV
                  </span>
                </button>

                <!-- Saluran Transmisi (Deduplicated, Max 3) -->
                <div v-if="dedupedConnectedLines.length > 0" class="space-y-1">
                  <span class="text-[9.5px] font-bold uppercase tracking-wider text-[#5A6B58] block px-0.5">Saluran Transmisi</span>
                  <div class="space-y-1">
                    <button
                      v-for="line in dedupedConnectedLines"
                      :key="line.id || line.name"
                      type="button"
                      @click="focusTransmissionLine(line)"
                      class="w-full px-2.5 py-1.5 rounded-xl flex items-center justify-between gap-2 text-left transition-colors cursor-pointer"
                      :class="(line.ids || [line.id]).some((id: string) => highlightedTransmissionIds.includes(id)) ? 'bg-[#FFF6EB]' : 'bg-white/95 hover:bg-white'"
                    >
                      <div class="flex items-center gap-2 min-w-0">
                        <span
                          class="w-3.5 shrink-0"
                          :style="{ height: '0', borderTop: `${Math.max(2, Number(line.weight) || 2)}px ${line.planned ? 'dashed' : 'solid'} ${line.color || '#1f77b4'}` }"
                        ></span>
                        <span class="text-[11px] font-semibold text-[#111C10] truncate">{{ line.name }}</span>
                      </div>
                      <span class="text-[10px] font-mono text-[#5A6B58] shrink-0">{{ line.kv_label }}</span>
                    </button>
                  </div>
                </div>

                <!-- Rencana Ekspansi RUPTL -->
                <div
                  v-if="selectedRuptlExpansions.length > 0"
                  class="px-2.5 py-2 rounded-xl bg-[#FFFDF2] space-y-1 text-[10.5px]"
                >
                  <span class="text-[9.5px] font-bold uppercase tracking-wider text-[#855A04] block">Rencana Ekspansi RUPTL</span>
                  <div
                    v-for="exp in selectedRuptlExpansions"
                    :key="exp.ruptl_id || exp.id || exp.name"
                    class="flex items-center justify-between gap-2"
                  >
                    <span class="truncate text-[#111C10] font-medium">{{ exp.name }}</span>
                    <span class="shrink-0 font-mono font-semibold text-[#855A04] text-[10px]">
                      {{ exp.mw ? `${exp.mw} MW` : '' }}{{ exp.cod ? ` · COD ${exp.cod}` : '' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Drawer Footer Action -->
            <div class="px-4 py-3 border-t border-[#EFF3EA] bg-white/95 shrink-0">
              <Link :href="'/wkp/' + (selectedWkp?.slug || selectedFeature?.wkp_slug || 'wkp-kamojang-darajat')" class="block w-full">
                <button
                  type="button"
                  class="w-full py-2.5 px-4 rounded-full bg-[#C9F330] hover:bg-[#BAE622] active:scale-[0.99] text-[#142608] font-bold text-xs shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer"
                >
                  <span>Lihat Detail WKP</span>
                  <svg class="w-4 h-4 text-[#142608]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                  </svg>
                </button>
              </Link>
            </div>
          </div>
        </transition>
      </div>
  </PublicLayout>
</template>
