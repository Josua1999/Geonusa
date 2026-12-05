<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted, nextTick, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import type { Wkp } from '@/Types'
import {
  VOLT_COLORS,
  getMaskColor,
  giBaseScaleExpr,
  giClassExpr,
  isIcExpr,
  isIcLowExpr,
  isPlannedExpr,
  lineCasingWidthExpr,
  lineHighlightWidthExpr,
  lineWidthExpr,
  operationalPointExpr,
  plantHexImageExpr,
  plantHexScaleExpr,
  registerAtlasMapImages,
  voltColorExpr,
  voltStyle,
} from '@/Utils/atlasMapStyles'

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
  latestNews?: unknown[]
  academyModules?: unknown[]
  expeditions?: unknown[]
}>()

const formattedInstalledMw = computed(() => {
  const val = Number(props.stats?.total_installed_mw || 2323.2)
  const hasDecimals = Math.abs(val % 1) > 0.001
  return new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: hasDecimals ? 1 : 0,
    maximumFractionDigits: 1,
  }).format(val)
})

// Geothermal Atlas Interactive GIS Map
const homeMapContainer = ref<HTMLDivElement | null>(null)
let homeMap: maplibregl.Map | null = null
let homeHoverPopup: maplibregl.Popup | null = null
let homeResizeObserver: ResizeObserver | null = null
const currentBasemap = ref<'atlas' | 'topo' | 'satellite' | 'dark'>('atlas')
const selectedRegion = ref<string>('all')
const homeGeojson = ref<any>(null)
const homeLayers = reactive({
  wkpPolygons: false,
  geology: true,
  powerGrid: false,
})
const powerGridLoading = ref(false)
const powerGridLoaded = ref(false)
let powerGridLoadPromise: Promise<void> | null = null
const highlightedTransmissionIds = ref<string[]>([])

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
    coords: [99.08863, 1.82078],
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
    coords: [99.57071, 0.71505],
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
    coords: [101.14698, -1.60131],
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
    coords: [103.64859, -4.19792],
    image: '/images/pltp/pltp-lumut-balai.jpg',
  },
  {
    id: 'pltp-rantau-dedap',
    name: 'PLTP Rantau Dedap Phase 1',
    capacity: 91,
    capacityText: '91 MW',
    location: 'Lahat & Muara Enim, Sumatera Selatan',
    region: 'Sumatera',
    wkpName: 'WKP Rantau Dedap',
    wkpSlug: 'wkp-rantau-dedap',
    operator: 'PT Supreme Energy Rantau Dedap',
    coords: [103.38251, -4.22250],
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
    coords: [104.57489, -5.30767],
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
    coords: [106.67282, -6.74052],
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
    coords: [107.42256, -7.18400],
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
    coords: [107.62598, -7.19797],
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
    coords: [107.78579, -7.13976],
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
    coords: [107.72751, -7.21779],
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
    coords: [108.08437, -7.14783],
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
    coords: [109.89729, -7.22629],
    image: '/images/pltp/pltp-dieng.jpg',
  },
  {
    id: 'pltp-blawan-ijen',
    name: 'PLTP Blawan Ijen',
    capacity: 35,
    capacityText: '35 MW',
    location: 'Bondowoso & Banyuwangi, Jawa Timur',
    region: 'Jawa',
    wkpName: 'WKP Blawan - Ijen',
    wkpSlug: 'wkp-blawan-ijen',
    operator: 'PT Medco Cahaya Geothermal',
    coords: [114.16753, -8.05662],
    image: '/images/wkp/wkp-blawan-ijen-hero.jpg',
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
    coords: [120.43551, -8.72605],
    image: '/images/pltp/pltp-ulumbu.jpg',
  },
  {
    id: 'pltp-sokoria',
    name: 'PLTP Sokoria',
    capacity: 8,
    capacityText: '8 MW',
    location: 'Ende, Nusa Tenggara Timur',
    region: 'Bali & Nusa Tenggara',
    wkpName: 'WKP Sokoria',
    wkpSlug: 'wkp-sokoria',
    operator: 'PT Sokoria Geothermal Indonesia',
    coords: [121.76608, -8.79298],
    image: '/images/wkp/wkp-sokoria.jpg',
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
    coords: [124.82215, 1.25455],
    image: '/images/pltp/pltp-lahendong.jpg',
  },
]

const industryPlayers = [
  {
    name: 'PT Pertamina Geothermal Energy Tbk',
    category: 'BUMN',
    roleTag: 'Pengembang & Operator Utama',
    description:
      'Mengelola dan mengoperasikan berbagai wilayah kerja strategis seperti Kamojang, Ulubelu, Lahendong, dan Lumut Balai.',
    highlight: 'Kamojang, Ulubelu, Lahendong & lainnya',
  },
  {
    name: 'Star Energy Geothermal',
    category: 'IPP',
    roleTag: 'Produsen Listrik Independen',
    description:
      'Mengoperasikan lapangan dan pembangkit panas bumi berkapasitas besar di Wayang Windu, Gunung Salak, dan Darajat.',
    highlight: 'Wayang Windu, Salak & Darajat',
  },
  {
    name: 'PT PLN Indonesia Power',
    category: 'BUMN',
    roleTag: 'Pembangkitan & Integrasi Sistem',
    description:
      'Subholding pembangkitan PLN yang mengoperasikan unit pembangkit panas bumi perintis serta penyaluran energi.',
    highlight: 'Kamojang, Gunung Salak, Darajat & Ulumbu',
  },
  {
    name: 'PT Geo Dipa Energi',
    category: 'BUMN SMV',
    roleTag: 'Special Mission Vehicle',
    description:
      'Badan usaha panas bumi yang mengembangkan dan mengoperasikan wilayah kerja dataran tinggi Dieng serta Patuha.',
    highlight: 'WKP Dieng & WKP Patuha',
  },
  {
    name: 'PT Supreme Energy',
    category: 'IPP',
    roleTag: 'Pengembang Lapangan Greenfield',
    description:
      'Pengembang lapangan panas bumi baru di jalur Sumatera, meliputi wilayah kerja Muara Laboh dan Rantau Dedap.',
    highlight: 'WKP Muara Laboh & Rantau Dedap',
  },
  {
    name: 'Medco Power Indonesia',
    category: 'IPP',
    roleTag: 'Pengembang Energi Bersih',
    description:
      'Berperan dalam konsorsium operasi PLTP Sarulla di Sumatera Utara serta pengembangan WKP Ijen di Jawa Timur.',
    highlight: 'WKP Sarulla & WKP Ijen',
  },
]



const HOME_ISLAND_GROUPS = [
  { key: 'all', label: 'Semua Wilayah', islands: null },
  { key: 'Sumatera', label: 'Sumatera', islands: ['Sumatera'] },
  { key: 'Jawa', label: 'Jawa', islands: ['Jawa'] },
  { key: 'Kalimantan', label: 'Kalimantan', islands: ['Kalimantan'] },
  { key: 'Sulawesi', label: 'Sulawesi', islands: ['Sulawesi'] },
  { key: 'Bali & Nusa Tenggara', label: 'Nusa Tenggara', islands: ['Bali & Nusa Tenggara', 'Bali', 'Nusa Tenggara'] },
  { key: 'Maluku & Papua', label: 'Maluku & Papua', islands: ['Maluku', 'Papua', 'Maluku & Papua'] },
] as const

const matchesSelectedRegion = (islandVal: unknown): boolean => {
  if (selectedRegion.value === 'all') return true
  const raw = String(islandVal || '').trim()
  if (!raw) return true
  const group = HOME_ISLAND_GROUPS.find((g) => g.key === selectedRegion.value)
  if (!group?.islands) return true
  return (group.islands as readonly string[]).includes(raw)
}

const filteredPltp = computed(() => {
  if (selectedRegion.value === 'all') return pltpList
  return pltpList.filter((p) => matchesSelectedRegion(p.region))
})

const regionSummary = computed(() => {
  const feats: any[] = homeGeojson.value?.features || []
  if (feats.length > 0) {
    let pltpCount = 0
    let wkpCount = 0
    let mwSum = 0
    const seenPrimaryWkpMw = new Set<number>()
    const seenWkpIds = new Set<number>()

    for (const f of feats) {
      const p = f.properties
      if (!p) continue
      if (p.feature_type === 'wkp_point') {
        if (!matchesSelectedRegion(p.island)) continue
        if (p.id) seenWkpIds.add(Number(p.id))
        const isOp = p.development_status === 'operation' || Number(p.installed_capacity_mw || 0) > 0
        if (isOp) {
          pltpCount++
          if (p.is_primary_wkp_point !== false && p.id && !seenPrimaryWkpMw.has(Number(p.id))) {
            seenPrimaryWkpMw.add(Number(p.id))
            mwSum += Number(p.wkp_installed_capacity_mw ?? p.installed_capacity_mw ?? 0)
          }
        }
      } else if (p.feature_type === 'wkp_polygon' && matchesSelectedRegion(p.island)) {
        if (p.id) seenWkpIds.add(Number(p.id))
      }
    }
    return {
      count: pltpCount || filteredPltp.value.length,
      wkpCount: seenWkpIds.size || (selectedRegion.value === 'all' ? props.stats?.total_wkp || 61 : 0),
      mw: Math.round(mwSum).toLocaleString('id-ID'),
    }
  }

  const list = filteredPltp.value
  const totalMw = list.reduce((sum, p) => sum + p.capacity, 0)
  return {
    count: selectedRegion.value === 'all' ? props.stats?.total_power_plants || list.length : list.length,
    wkpCount: selectedRegion.value === 'all' ? props.stats?.total_wkp || 61 : 0,
    mw: totalMw.toLocaleString('id-ID'),
  }
})

const INDONESIA_BBOX: [[number, number], [number, number]] = [
  [94.5, -11.5],
  [141.2, 6.2],
]

const fitAllIndonesia = (duration = 0) => {
  if (!homeMap) return
  homeMap.fitBounds(INDONESIA_BBOX, {
    padding: { top: 48, bottom: 48, left: 44, right: 44 },
    duration,
    maxZoom: 5.5,
  })
}

const getHomeGridRegionFilter = (): any[] | null => {
  switch (selectedRegion.value) {
    case 'Sumatera':
      return ['==', ['get', 'region'], 'sumatra']
    case 'Jawa':
      return ['==', ['get', 'region'], 'jamali']
    case 'Kalimantan':
      return ['==', ['get', 'region'], 'kalimantan']
    case 'Sulawesi':
      return ['==', ['get', 'region'], 'sulawesi']
    case 'Bali & Nusa Tenggara':
      return ['in', ['get', 'region'], ['literal', ['jamali', 'ntb', 'ntt']]]
    case 'Maluku & Papua':
      return ['in', ['get', 'region'], ['literal', ['maluku', 'papua']]]
    default:
      return null
  }
}

const updateHomeGeojsonSource = () => {
  if (!homeMap) return
  const src = homeMap.getSource('wkp-data') as maplibregl.GeoJSONSource | undefined
  if (!src || !homeGeojson.value?.features) return
  const filtered = homeGeojson.value.features.filter((f: any) => {
    const p = f.properties
    if (!p) return false
    if (p.feature_type === 'geological_structure') return homeLayers.geology
    if (p.feature_type === 'wkp_polygon' || p.feature_type === 'wkp_point') {
      return matchesSelectedRegion(p.island)
    }
    return true
  })
  src.setData({ type: 'FeatureCollection', features: filtered })
}

const filterRegion = (reg: string) => {
  selectedRegion.value = reg
  updateHomeGeojsonSource()
  syncHomePowerGridLayers()
  if (!homeMap) return

  if (reg === 'all') {
    fitAllIndonesia(1000)
  } else if (reg === 'Sumatera') {
    homeMap.flyTo({ center: [101.5, 0.5], zoom: 6.0, duration: 1000 })
  } else if (reg === 'Jawa') {
    homeMap.flyTo({ center: [110.0, -7.2], zoom: 6.8, duration: 1000 })
  } else if (reg === 'Kalimantan') {
    homeMap.flyTo({ center: [114.2, -0.8], zoom: 5.8, duration: 1000 })
  } else if (reg === 'Bali & Nusa Tenggara') {
    homeMap.flyTo({ center: [118.5, -8.6], zoom: 6.8, duration: 1000 })
  } else if (reg === 'Sulawesi') {
    homeMap.flyTo({ center: [121.5, -1.0], zoom: 6.2, duration: 1000 })
  } else if (reg === 'Maluku & Papua') {
    homeMap.flyTo({ center: [132.5, -3.6], zoom: 5.6, duration: 1000 })
  }
}

const switchHomeBasemap = (theme: 'atlas' | 'topo' | 'satellite' | 'dark') => {
  currentBasemap.value = theme
  if (!homeMap) return

  const rasterThemes: ('topo' | 'satellite' | 'dark')[] = ['topo', 'satellite', 'dark']
  for (const t of rasterThemes) {
    const layerId = `base-layer-${t}`
    if (homeMap.getLayer(layerId)) {
      homeMap.setLayoutProperty(layerId, 'visibility', t === theme ? 'visible' : 'none')
    }
  }

  if (homeMap.getLayer('foreign-mask-fill')) {
    homeMap.setPaintProperty('foreign-mask-fill', 'fill-color', getMaskColor(theme))
  }
}

// --- WKP Single-Row Carousel: continuous auto-scroll in ONE direction ---
const wkpCarouselRef = ref<HTMLElement | null>(null)
const isWkpCarouselPaused = ref(false)
const WKP_SCROLL_SPEED = 0.6
let wkpAnimationFrameId: number | null = null
let wkpScrollPos = 0

const loopedWkps = computed(() => [...props.featuredWkps, ...props.featuredWkps])

const formatWkpCardTitle = (wkp: Record<string, unknown>): string => {
  const raw = String(wkp?.name || wkp?.power_plant_name || 'Wilayah Kerja Panas Bumi').trim()
  const parenMatch = raw.match(/^(.*?)\s*\(([^)]+)\)\s*$/)
  if (parenMatch) {
    const base = parenMatch[1].trim()
    const inner = parenMatch[2].trim()
    if (base.toLowerCase().includes(inner.toLowerCase())) {
      return base.replace(/\s*-\s*/g, ' – ')
    }
    const cleanInner = /^wkp\b/i.test(inner) ? inner : `WKP ${inner}`
    return cleanInner.replace(/\s*-\s*/g, ' – ')
  }
  return raw.replace(/\s*-\s*/g, ' – ')
}

const formatWkpCardSubtitle = (wkp: Record<string, unknown>): string => {
  const parts: string[] = []
  if (wkp?.province) parts.push(String(wkp.province))
  if (wkp?.installed_capacity_mw) {
    parts.push(`${wkp.installed_capacity_mw} MW Terpasang`)
  }
  if (wkp?.estimated_potential_mwe) {
    parts.push(`Potensi ${Math.round(Number(wkp.estimated_potential_mwe))} MWe`)
  } else if (wkp?.area_km2) {
    parts.push(`${Number(wkp.area_km2).toLocaleString('id-ID')} km²`)
  }
  return parts.join(' · ') || 'Wilayah Kerja Panas Bumi Nasional'
}

const stepWkpAutoScroll = () => {
  const el = wkpCarouselRef.value
  const count = props.featuredWkps.length
  if (el && count > 0 && el.children.length >= count * 2) {
    const loopWidth =
      (el.children[count] as HTMLElement).offsetLeft - (el.children[0] as HTMLElement).offsetLeft

    if (isWkpCarouselPaused.value) {
      wkpScrollPos = el.scrollLeft
    } else if (loopWidth > 0) {
      wkpScrollPos += WKP_SCROLL_SPEED
      if (wkpScrollPos >= loopWidth) wkpScrollPos -= loopWidth
      el.scrollLeft = wkpScrollPos
    }
  }
  wkpAnimationFrameId = requestAnimationFrame(stepWkpAutoScroll)
}

const toggleWkpAutoScroll = () => {
  isWkpCarouselPaused.value = !isWkpCarouselPaused.value
}

// Safe DOM builder for MapLibre popup (avoids raw HTML string injection)
const buildPopupCardElement = (params: {
  title: string
  subtitle: string
  islandTag: string
  statusText: string
  mwDisplay: string
  imageUrl: string | null
  operatorName: string
  targetSlug: string
}): HTMLElement => {
  const root = document.createElement('div')
  root.className = 'w-[290px] bg-white rounded-[26px] overflow-hidden text-left font-sans select-none'

  // Media header
  const mediaWrap = document.createElement('div')
  mediaWrap.className = 'relative w-full h-[196px] overflow-hidden bg-[#19300A]'

  const isSafeImg =
    params.imageUrl &&
    (params.imageUrl.startsWith('/') || params.imageUrl.startsWith('https://'))

  if (isSafeImg && params.imageUrl) {
    const img = document.createElement('img')
    img.setAttribute('src', params.imageUrl)
    img.setAttribute('alt', params.title)
    img.className = 'w-full h-full object-cover'
    mediaWrap.appendChild(img)
  } else {
    const fallback = document.createElement('div')
    fallback.className =
      'w-full h-full flex flex-col justify-center items-center text-center p-4 bg-gradient-to-br from-[#19300A] via-[#3A6816] to-[#142608]'
    const badge = document.createElement('span')
    badge.className = 'text-xs font-mono font-bold text-[#C9F330]'
    badge.textContent = 'EPSG:4326 · GEONUSA ATLAS'
    const fallbackTitle = document.createElement('span')
    fallbackTitle.className = 'text-xs font-bold text-white mt-1 leading-snug line-clamp-1'
    fallbackTitle.textContent = params.title
    const fallbackNote = document.createElement('span')
    fallbackNote.className = 'text-[10px] text-white/80 mt-1'
    fallbackNote.textContent = 'Wilayah Kerja Panas Bumi Terpetakan'
    fallback.appendChild(badge)
    fallback.appendChild(fallbackTitle)
    fallback.appendChild(fallbackNote)
    mediaWrap.appendChild(fallback)
  }

  const scrim = document.createElement('div')
  scrim.className =
    'absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-black/15 pointer-events-none'
  mediaWrap.appendChild(scrim)

  // Top-left badges
  const topLeft = document.createElement('div')
  topLeft.className = 'absolute top-3.5 left-3.5 flex items-center gap-1.5 z-10'

  const islandPill = document.createElement('span')
  islandPill.className =
    'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white/90 backdrop-blur-md text-[#111C10] shadow-xs'
  islandPill.textContent = params.islandTag
  topLeft.appendChild(islandPill)

  const statusPill = document.createElement('span')
  statusPill.className =
    'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#F4FCE3]/95 backdrop-blur-md text-[#3F6212] shadow-xs'
  statusPill.textContent = params.statusText
  topLeft.appendChild(statusPill)
  mediaWrap.appendChild(topLeft)

  // Top-right capacity pill
  const topRight = document.createElement('div')
  topRight.className = 'absolute top-3.5 right-12 z-10'
  const mwPill = document.createElement('span')
  mwPill.className =
    'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#C9F330] text-[#142608] shadow-xs'
  mwPill.textContent = params.mwDisplay
  topRight.appendChild(mwPill)
  mediaWrap.appendChild(topRight)

  root.appendChild(mediaWrap)

  // Body content
  const body = document.createElement('div')
  body.className = 'p-4 pt-3.5'

  const heading = document.createElement('h4')
  heading.className = 'font-display font-semibold text-[15px] text-[#111C10] tracking-tight truncate leading-tight'
  heading.setAttribute('title', params.title)
  heading.textContent = params.title
  body.appendChild(heading)

  if (params.subtitle) {
    const sub = document.createElement('p')
    sub.className = 'text-xs text-[#5A6B58] mt-1 truncate'
    sub.textContent = params.subtitle
    body.appendChild(sub)
  }

  if (params.operatorName) {
    const op = document.createElement('p')
    op.className = 'text-[11px] font-semibold text-[#5C9A11] mt-2 truncate'
    op.textContent = params.operatorName
    body.appendChild(op)
  }

  const safeSlug = encodeURIComponent(params.targetSlug.replace(/[^a-zA-Z0-9_-]/g, ''))
  const cta = document.createElement('a')
  cta.setAttribute('href', `/wkp/${safeSlug || 'wkp-kamojang-darajat'}`)
  cta.className =
    'mt-3.5 w-full py-2.5 px-4 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs font-semibold text-center transition-all flex items-center justify-center gap-1.5'
  const ctaLabel = document.createElement('span')
  ctaLabel.textContent = 'Buka Profil WKP →'
  cta.appendChild(ctaLabel)
  body.appendChild(cta)

  root.appendChild(body)
  return root
}

const showHomeFeaturePopup = (feature: Record<string, any>, lngLat: maplibregl.LngLatLike) => {
  if (!homeMap || !homeHoverPopup) return
  const p = feature.properties || {}
  const title = String(p.power_plant_name || p.name || 'Lokasi Panas Bumi')
  const subtitle = String(
    p.location_label ||
      (p.province ? (p.regency ? `${p.province} · ${p.regency}` : p.province) : p.island || 'Indonesia')
  )

  let statusText = 'Operasi'
  if (p.feature_type === 'power_plant') {
    statusText = 'Operasi'
  } else {
    const rawStatus = String(p.development_status || '').toLowerCase()
    if (rawStatus === 'operation') {
      statusText = 'Operasi'
    } else if (rawStatus === 'construction') {
      statusText = 'Konstruksi'
    } else if (rawStatus === 'exploration') {
      statusText = 'Eksplorasi'
    } else if (rawStatus === 'preliminary_survey') {
      statusText = 'Survei Pendahuluan'
    } else {
      statusText = String(p.development_status_label || p.development_status || 'Terpetakan')
    }
  }

  const islandTag = String(
    p.island ||
      p.region ||
      (subtitle.includes('Jawa')
        ? 'Jawa'
        : subtitle.includes('Sumatera')
          ? 'Sumatera'
          : subtitle.includes('Sulawesi')
            ? 'Sulawesi'
            : subtitle.includes('Nusa')
              ? 'Nusa Tenggara'
              : 'Indonesia')
  )
  const imageUrl = p.image_url || p.image ? String(p.image_url || p.image) : null
  const operatorName = String(
    p.operator_name || p.operator || p.developer_name || 'Rujukan Basis Data GEONUSA'
  )
  const targetSlug = String(p.wkp_slug || p.slug || 'wkp-kamojang-darajat')

  let mwDisplay = 'Terpetakan'
  if (p.installed_capacity_mw || p.capacityText) {
    const mwVal = p.installed_capacity_mw || p.capacityText
    mwDisplay =
      typeof mwVal === 'number' || !isNaN(parseFloat(String(mwVal)))
        ? `${Math.round(parseFloat(String(mwVal)))} MW`
        : String(mwVal)
  } else if (p.proven_potential_mwe) {
    mwDisplay = `${Math.round(parseFloat(String(p.proven_potential_mwe)))} MWe`
  }

  const popupNode = buildPopupCardElement({
    title,
    subtitle,
    islandTag,
    statusText,
    mwDisplay,
    imageUrl,
    operatorName,
    targetSlug,
  })

  homeHoverPopup.setLngLat(lngLat).setDOMContent(popupNode).addTo(homeMap)
}

const parseHomeJsonProp = <T = any>(val: unknown, fallback: T): T => {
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

const setHomeHighlightedLines = (ids: string[]) => {
  const cleanIds = Array.from(new Set(ids.filter((id) => typeof id === 'string' && id.trim().length > 0)))
  highlightedTransmissionIds.value = cleanIds
  if (!homeMap || !homeMap.getLayer('power-transmission-highlight')) return
  if (cleanIds.length === 0 || !homeLayers.powerGrid) {
    homeMap.setFilter('power-transmission-highlight', ['in', ['get', 'id'], ['literal', ['__none__']]])
    homeMap.setLayoutProperty('power-transmission-highlight', 'visibility', 'none')
  } else {
    homeMap.setFilter('power-transmission-highlight', ['in', ['get', 'id'], ['literal', cleanIds]])
    homeMap.setLayoutProperty('power-transmission-highlight', 'visibility', 'visible')
  }
}

const POWER_GRID_LAYER_IDS = [
  'power-generators-circle',
  'power-substations-circle',
  'power-transmission-line',
  'power-transmission-ic-low',
  'power-transmission-planned',
]

const buildHomePowerGridPopupNode = (feature: Record<string, any>): HTMLElement => {
  const layerId = String(feature?.layer?.id || '')
  const p = feature?.properties || {}
  const root = document.createElement('div')
  root.className = 'w-[264px] overflow-hidden rounded-[18px] bg-white shadow-[0_14px_38px_rgba(20,38,8,0.14)] text-left select-none font-sans p-3.5 space-y-2'

  const topRow = document.createElement('div')
  topRow.className = 'flex items-center justify-between gap-2'

  const badge = document.createElement('span')
  badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold'
  const rightMeta = document.createElement('span')
  rightMeta.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold'

  const heading = document.createElement('h4')
  heading.className = 'font-display font-semibold text-[#111C10] text-xs leading-snug'
  const sub = document.createElement('p')
  sub.className = 'text-[11px] text-[#5A6B58] mt-0.5 truncate'

  const infoBox = document.createElement('div')
  infoBox.className = 'px-2.5 py-1.5 rounded-xl bg-[#FAFDF7] flex items-center justify-between gap-2 text-[10px]'

  if (layerId === 'power-substations-circle') {
    const kvNum = Number(p.kv_max) || 150
    const { color: kvColor, bg: kvBg } = voltStyle(kvNum)
    badge.style.background = kvBg
    badge.style.color = kvColor
    badge.textContent = kvNum >= 275 ? 'GITET' : 'GARDU INDUK'
    rightMeta.className += ' font-mono bg-[#FAFDF7] text-[#111C10]'
    rightMeta.textContent = `${String(p.kv || kvNum)} kV`
    heading.textContent = `GI ${String(p.name || 'Gardu Induk')}`
    sub.textContent = [p.province, String(p.system || p.region || 'Indonesia').toUpperCase()].filter(Boolean).join(' · ')
    if (p.mva) {
      const k = document.createElement('span')
      k.className = 'text-[#8A998E] font-medium shrink-0'
      k.textContent = 'Kapasitas Trafo'
      const v = document.createElement('span')
      v.className = 'font-bold text-[#111C10]'
      v.textContent = `${new Intl.NumberFormat('id-ID').format(Number(p.mva))} MVA`
      infoBox.appendChild(k)
      infoBox.appendChild(v)
    }
  } else if (layerId === 'power-generators-circle') {
    const fuelKey = String(p.fuel || 'other')
    const labelMap: Record<string, string> = {
      geothermal: 'Panas Bumi · PLTP',
      hydro: 'Hidro · PLTA/M',
      solar: 'Surya · PLTS',
      wind: 'Angin · PLTB',
      gas: 'Gas & Uap · PLTG/GU',
      coal: 'Batubara · PLTU',
      diesel: 'Diesel · PLTD',
      other: 'Biomassa / Lainnya',
    }
    badge.className += ' bg-[#F4FCE3] text-[#3F6B0B]'
    badge.textContent = labelMap[fuelKey] || 'Pembangkit'
    rightMeta.className += ' bg-[#C9F330] text-[#142608]'
    rightMeta.textContent =
      p.mw && Number(p.mw) > 0
        ? `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(p.mw))} ${String(p.capacity_unit || 'MW')}`
        : 'Rencana'
    heading.textContent = String(p.name || 'Pembangkit Listrik')
    sub.textContent = [p.province, String(p.system || p.region || 'Indonesia').toUpperCase()].filter(Boolean).join(' · ')
    const k = document.createElement('span')
    k.className = 'text-[#8A998E] font-medium shrink-0'
    k.textContent = 'Operator'
    const v = document.createElement('span')
    v.className = 'font-semibold text-[#111C10] truncate'
    v.textContent = String(p.operator || 'PLN / IPP')
    infoBox.appendChild(k)
    infoBox.appendChild(v)
  } else {
    const kvVal = Number(p.kv) || 0
    const { color: kvColor, bg: kvBg } = voltStyle(kvVal)
    badge.style.background = kvBg
    badge.style.color = kvColor
    badge.textContent = `${kvVal >= 275 ? 'SUTET' : 'SUTT'} ${kvVal > 0 ? `${kvVal} kV` : 'RUPTL'}`
    rightMeta.className += ' font-mono bg-[#FAFDF7] text-[#111C10]'
    rightMeta.textContent = p.km ? `${Number(p.km).toFixed(1)} km` : 'Transmisi'
    heading.textContent = String(p.name || `Jaringan Transmisi ${kvVal} kV`)
    sub.textContent = `Sistem ${String(p.system || p.region || 'Nasional').toUpperCase()}`
  }

  topRow.appendChild(badge)
  topRow.appendChild(rightMeta)
  const titleWrap = document.createElement('div')
  titleWrap.appendChild(heading)
  titleWrap.appendChild(sub)
  root.appendChild(topRow)
  root.appendChild(titleWrap)
  if (infoBox.childNodes.length > 0) root.appendChild(infoBox)
  return root
}

const syncHomeGeothermalLayers = () => {
  if (!homeMap) return
  registerAtlasMapImages(homeMap)

  const upsertLayer = (spec: any, beforeId?: string) => {
    if (!homeMap) return
    if (homeMap.getLayer(spec.id)) homeMap.removeLayer(spec.id)
    homeMap.addLayer(spec, beforeId && homeMap.getLayer(beforeId) ? beforeId : undefined)
  }

  // Geological structures (toggleable)
  if (homeMap.getLayer('geological-structures-line')) {
    homeMap.setLayoutProperty('geological-structures-line', 'visibility', homeLayers.geology ? 'visible' : 'none')
  }

  // WKP Polygons (hidden by default for uncluttered archipelago canvas, toggleable)
  const polyVis = homeLayers.wkpPolygons ? 'visible' : 'none'
  for (const lid of ['wkp-polygons-fill', 'wkp-polygons-line', 'wkp-polygons-label']) {
    if (homeMap.getLayer(lid)) homeMap.setLayoutProperty(lid, 'visibility', polyVis)
  }

  // Exploratory / survey WKP points: clean green circular markers with white border
  upsertLayer({
    id: 'wkp-points-circle',
    type: 'circle',
    source: 'wkp-data',
    filter: ['all', ['==', ['get', 'feature_type'], 'wkp_point'], ['!', operationalPointExpr]],
    paint: {
      'circle-color': [
        'case',
        ['==', ['get', 'development_status'], 'construction'], '#65a30d',
        ['==', ['get', 'development_status'], 'development'], '#65a30d',
        '#74c476',
      ],
      'circle-radius': ['interpolate', ['linear'], ['zoom'], 3.5, 3.6, 6.0, 4.8, 9.0, 6.2, 12.0, 7.2],
      'circle-stroke-width': 1.5,
      'circle-stroke-color': '#FFFFFF',
    },
  })

  // Operational PLTP teardrop pins matching Geothermal Atlas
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
    },
  })

  // Scale-dependent PLTP capacity labels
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
    },
    paint: {
      'text-color': '#142608',
      'text-halo-color': '#FFFFFF',
      'text-halo-width': 2.2,
      'text-halo-blur': 0.4,
    },
  })
}

const syncHomePowerGridLayers = () => {
  if (!homeMap) return
  const masterVisible = homeLayers.powerGrid
  const regionFilter = getHomeGridRegionFilter()
  const withRegion = (base: any[]): any => {
    const parts = regionFilter ? [...base, regionFilter] : base
    return parts.length > 1 ? ['all', ...parts] : parts[0]
  }
  const notPlannedExpr: any = ['!=', ['get', 'planned'], true]
  const txVis = masterVisible ? 'visible' : 'none'

  const setLayer = (id: string, visibility: string, filter: any) => {
    if (!homeMap?.getLayer(id)) return
    homeMap.setLayoutProperty(id, 'visibility', visibility)
    homeMap.setFilter(id, filter)
  }

  setLayer('power-transmission-glow', txVis, withRegion([notPlannedExpr, ['any', isIcExpr, ['>=', ['get', 'kv'], 150]]]))
  setLayer('power-transmission-line', txVis, withRegion([notPlannedExpr, ['!=', ['get', 'ic_low'], true]]))
  setLayer('power-transmission-ic-low', txVis, withRegion([notPlannedExpr, isIcLowExpr]))
  setLayer('power-pltp-connections-line', txVis, withRegion([notPlannedExpr]))
  setLayer('power-substations-circle', txVis, withRegion([notPlannedExpr]))
  setLayer('power-generators-circle', txVis, withRegion([notPlannedExpr, ['!=', ['get', 'fuel'], 'geothermal']]))

  if (homeMap.getLayer('power-transmission-highlight')) {
    const hlIds = highlightedTransmissionIds.value
    const hlVis = masterVisible && hlIds.length > 0 ? 'visible' : 'none'
    setLayer('power-transmission-highlight', hlVis, ['in', ['get', 'id'], ['literal', hlIds.length > 0 ? hlIds : ['__none__']]])
  }
}

const ensureHomePowerGridLoaded = async () => {
  if (!homeMap) return
  if (powerGridLoaded.value && homeMap.getSource('power-transmission')) {
    syncHomePowerGridLayers()
    return
  }
  if (powerGridLoadPromise) {
    await powerGridLoadPromise
    syncHomePowerGridLayers()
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
        throw new Error('Gagal memuat layer jaringan listrik')
      }
      const [txData, subData, genData, connData] = await Promise.all([
        txRes.json(),
        subRes.json(),
        genRes.json(),
        connRes.ok ? connRes.json() : Promise.resolve({ type: 'FeatureCollection', features: [] }),
      ])
      if (!homeMap) return

      registerAtlasMapImages(homeMap)

      if (!homeMap.getSource('power-transmission')) homeMap.addSource('power-transmission', { type: 'geojson', data: txData })
      if (!homeMap.getSource('power-substations')) homeMap.addSource('power-substations', { type: 'geojson', data: subData })
      if (!homeMap.getSource('power-generators')) homeMap.addSource('power-generators', { type: 'geojson', data: genData })
      if (!homeMap.getSource('power-pltp-connections')) homeMap.addSource('power-pltp-connections', { type: 'geojson', data: connData })

      const beforeId = homeMap.getLayer('wkp-points-circle') ? 'wkp-points-circle' : undefined
      const hidden = { visibility: 'none' as const }

      if (!homeMap.getLayer('power-transmission-glow')) {
        homeMap.addLayer({
          id: 'power-transmission-glow',
          type: 'line',
          source: 'power-transmission',
          layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
          paint: {
            'line-color': '#FFFFFF',
            'line-width': lineCasingWidthExpr,
            'line-opacity': ['interpolate', ['linear'], ['zoom'], 8.5, ['case', isIcExpr, 0.55, 0], 10.5, ['case', isIcExpr, 0.55, 0.45]],
          },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-transmission-line')) {
        homeMap.addLayer({
          id: 'power-transmission-line',
          type: 'line',
          source: 'power-transmission',
          layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
          paint: { 'line-color': voltColorExpr, 'line-width': lineWidthExpr, 'line-opacity': 0.85 },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-transmission-ic-low')) {
        homeMap.addLayer({
          id: 'power-transmission-ic-low',
          type: 'line',
          source: 'power-transmission',
          layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
          paint: { 'line-color': voltColorExpr, 'line-width': lineWidthExpr, 'line-opacity': 0.85 },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-pltp-connections-line')) {
        homeMap.addLayer({
          id: 'power-pltp-connections-line',
          type: 'line',
          source: 'power-pltp-connections',
          layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
          paint: {
            'line-color': ['coalesce', ['get', 'color'], '#2ca02c'],
            'line-width': ['interpolate', ['linear'], ['zoom'], 6, 1.8, 10, 2.8],
            'line-opacity': 0.9,
          },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-transmission-highlight')) {
        homeMap.addLayer({
          id: 'power-transmission-highlight',
          type: 'line',
          source: 'power-transmission',
          filter: ['in', ['get', 'id'], ['literal', ['__none__']]],
          layout: { 'line-cap': 'round', 'line-join': 'round', ...hidden },
          paint: { 'line-color': '#ff6600', 'line-width': lineHighlightWidthExpr, 'line-opacity': 1.0 },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-substations-circle')) {
        homeMap.addLayer({
          id: 'power-substations-circle',
          type: 'symbol',
          source: 'power-substations',
          layout: {
            ...hidden,
            'icon-image': ['concat', 'gi-', giClassExpr, '-', ['case', isPlannedExpr, 'p', 'e']],
            'icon-size': ['interpolate', ['linear'], ['zoom'], 4, ['*', 0.45, giBaseScaleExpr], 8, ['*', 0.8, giBaseScaleExpr], 11, giBaseScaleExpr],
            'icon-allow-overlap': true,
            'icon-ignore-placement': true,
          },
        }, beforeId)
      }
      if (!homeMap.getLayer('power-generators-circle')) {
        homeMap.addLayer({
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
        }, beforeId)
      }

      powerGridLoaded.value = true
      syncHomePowerGridLayers()
    } catch {
      // Fail gracefully if offline
    } finally {
      powerGridLoading.value = false
      powerGridLoadPromise = null
    }
  })()

  await powerGridLoadPromise
}

const toggleHomePowerGrid = async () => {
  homeLayers.powerGrid = !homeLayers.powerGrid
  if (homeLayers.powerGrid) {
    await ensureHomePowerGridLoaded()
  } else {
    setHomeHighlightedLines([])
    syncHomePowerGridLayers()
  }
}

const toggleHomeWkpPolygons = () => {
  homeLayers.wkpPolygons = !homeLayers.wkpPolygons
  const vis = homeLayers.wkpPolygons ? 'visible' : 'none'
  for (const lid of ['wkp-polygons-fill', 'wkp-polygons-line', 'wkp-polygons-label']) {
    if (homeMap?.getLayer(lid)) homeMap.setLayoutProperty(lid, 'visibility', vis)
  }
}

const toggleHomeGeology = () => {
  homeLayers.geology = !homeLayers.geology
  if (homeMap?.getLayer('geological-structures-line')) {
    homeMap.setLayoutProperty('geological-structures-line', 'visibility', homeLayers.geology ? 'visible' : 'none')
  }
  updateHomeGeojsonSource()
}

const initGisMap = async () => {
  await nextTick()
  if (!homeMapContainer.value || homeMap) return

  homeMap = new maplibregl.Map({
    container: homeMapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    center: [118.0, -2.5],
    zoom: 4.1,
    minZoom: 3.2,
    maxZoom: 18,
    maxBounds: [
      [88.0, -15.0],
      [148.0, 10.0],
    ],
    scrollZoom: true,
    dragRotate: false,
    touchPitch: false,
    attributionControl: false,
  })

  homeMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right')

  homeResizeObserver = new ResizeObserver(() => {
    if (!homeMap) return
    homeMap.resize()
    if (selectedRegion.value === 'all') {
      fitAllIndonesia(0)
    }
  })
  homeResizeObserver.observe(homeMapContainer.value)

  homeHoverPopup = new maplibregl.Popup({
    closeButton: true,
    closeOnClick: false,
    offset: 14,
    className: 'gn-atlas-popup',
    maxWidth: '320px',
  })

  homeMap.on('load', async () => {
    homeMap?.resize()
    fitAllIndonesia(0)
    setTimeout(() => {
      homeMap?.resize()
      fitAllIndonesia(0)
    }, 150)

    syncHomeGeothermalLayers()

    const initialPltpGeoJson = {
      type: 'FeatureCollection' as const,
      features: pltpList.map((p) => ({
        type: 'Feature' as const,
        geometry: {
          type: 'Point' as const,
          coordinates: p.coords,
        },
        properties: {
          id: p.id,
          name: p.wkpName,
          power_plant_name: p.name,
          pltp_label: `${p.name}\n${p.capacity} MW`,
          feature_type: 'wkp_point',
          development_status: 'operation',
          installed_capacity_mw: p.capacity,
          location_label: p.location,
          operator_name: p.operator,
          image_url: p.image,
          wkp_slug: p.wkpSlug,
          island: p.region,
        },
      })),
    }

    homeGeojson.value = initialPltpGeoJson
    updateHomeGeojsonSource()

    try {
      const res = await fetch('/api/v1/atlas/wkp')
      if (res.ok) {
        const data = await res.json()
        homeGeojson.value = data
        updateHomeGeojsonSource()
      }
    } catch {
      // Fallback to initial preloaded PLTP points when offline
    }

    const HITBOX_RADIUS = 16

    homeMap!.on('click', (e) => {
      const bbox: [[number, number], [number, number]] = [
        [e.point.x - HITBOX_RADIUS, e.point.y - HITBOX_RADIUS],
        [e.point.x + HITBOX_RADIUS, e.point.y + HITBOX_RADIUS],
      ]
      const queryLayers = [
        'wkp-points-pin',
        'wkp-points-circle',
        'wkp-polygons-fill',
        ...POWER_GRID_LAYER_IDS,
      ].filter((id) => homeMap?.getLayer(id))

      const features = homeMap!.queryRenderedFeatures(bbox, { layers: queryLayers })

      if (!features || features.length === 0) {
        homeHoverPopup?.remove()
        setHomeHighlightedLines([])
        return
      }

      const geoFeature =
        features.find((f) => f.layer.id === 'wkp-points-pin' || f.layer.id === 'wkp-points-circle') ||
        features[0]

      if (POWER_GRID_LAYER_IDS.includes(geoFeature.layer.id)) {
        const fp = geoFeature.properties || {}
        if (geoFeature.layer.id === 'power-substations-circle' || geoFeature.layer.id === 'power-generators-circle') {
          const conn = parseHomeJsonProp<any[]>(fp.connected_lines_json, [])
          setHomeHighlightedLines(conn.map((l) => l.id).filter(Boolean))
        } else {
          setHomeHighlightedLines(fp.id ? [String(fp.id)] : [])
        }
        const pgNode = buildHomePowerGridPopupNode(geoFeature as unknown as Record<string, any>)
        homeHoverPopup?.setLngLat(e.lngLat).setDOMContent(pgNode).addTo(homeMap!)
        return
      }

      const connIds = parseHomeJsonProp<string[]>(geoFeature.properties?.connected_line_ids, [])
      setHomeHighlightedLines(connIds)

      const targetLngLat =
        geoFeature.geometry && geoFeature.geometry.type === 'Point'
          ? (geoFeature.geometry.coordinates as [number, number])
          : e.lngLat

      showHomeFeaturePopup(geoFeature as unknown as Record<string, any>, targetLngLat)
    })

    homeMap!.on('mousemove', (e) => {
      const bbox: [[number, number], [number, number]] = [
        [e.point.x - HITBOX_RADIUS, e.point.y - HITBOX_RADIUS],
        [e.point.x + HITBOX_RADIUS, e.point.y + HITBOX_RADIUS],
      ]
      const queryLayers = [
        'wkp-points-pin',
        'wkp-points-circle',
        'wkp-polygons-fill',
        ...POWER_GRID_LAYER_IDS,
      ].filter((id) => homeMap?.getLayer(id))
      const features = homeMap!.queryRenderedFeatures(bbox, { layers: queryLayers })
      homeMap!.getCanvas().style.cursor = features && features.length > 0 ? 'pointer' : ''
    })
  })
}

let wkpAutoScrollTimeout: ReturnType<typeof setTimeout> | null = null

// --- PLTP SPATIAL CAMERA & INTERACTIVE FACILITY EXPLORATION ENGINE ---
const PLTP_WORLD_W = 1262
const PLTP_WORLD_H = 860

const heroContainerRef = ref<HTMLElement | null>(null)
const heroStageRef = ref<HTMLElement | null>(null)
let heroStageResizeObserver: ResizeObserver | null = null

const stageWidth = ref(1440)
const stageHeight = ref(900)

const targetProgress = ref(0)
const smoothProgress = ref(0)

// Subtle depth parallax from pointer position
const targetCursorX = ref(0)
const targetCursorY = ref(0)
const smoothCursorX = ref(0)
const smoothCursorY = ref(0)

// Interactive free-play camera pan & zoom inside the PLTP
const isDraggingPltp = ref(false)
const hasMovedDuringDrag = ref(false)
let dragPointerId: number | null = null
let dragStartClientX = 0
let dragStartClientY = 0
let dragOriginX = 0
let dragOriginY = 0

const dragTargetX = ref(0)
const dragTargetY = ref(0)
const panX = ref(0)
const panY = ref(0)

const manualZoomTarget = ref(0)
const manualZoom = ref(0)

let motionFrameId: number | null = null
let lastMotionTime = 0

const clamp = (val: number, min: number, max: number) => Math.max(min, Math.min(max, val))
const lerp = (start: number, end: number, factor: number) => start + (end - start) * factor
const damp = (current: number, target: number, lambda: number, dt: number) =>
  lerp(current, target, 1 - Math.exp(-lambda * dt))
const smoothstep01 = (t: number) => {
  const c = clamp(t, 0, 1)
  return c * c * (3 - 2 * c)
}

const syncHeroStageDimensions = () => {
  if (!heroStageRef.value) return
  const rect = heroStageRef.value.getBoundingClientRect()
  if (rect.width > 0 && rect.height > 0) {
    stageWidth.value = rect.width
    stageHeight.value = rect.height
  }
}

const updateScroll = () => {
  if (!heroContainerRef.value || typeof window === 'undefined') return
  const rect = heroContainerRef.value.getBoundingClientRect()
  const scrollableDistance = rect.height - window.innerHeight
  if (scrollableDistance <= 0) {
    targetProgress.value = 0
    return
  }
  const nextP = clamp(-rect.top / scrollableDistance, 0, 1)
  const deltaP = Math.abs(nextP - targetProgress.value)
  targetProgress.value = nextP

  // Gently ease manual free-pan/zoom back onto the guided camera rail as user scrolls
  if (deltaP > 0.0015 && !isDraggingPltp.value) {
    const decay = clamp(1 - deltaP * 14, 0.55, 0.94)
    dragTargetX.value *= decay
    dragTargetY.value *= decay
    manualZoomTarget.value *= decay
    if (Math.abs(dragTargetX.value) < 1) dragTargetX.value = 0
    if (Math.abs(dragTargetY.value) < 1) dragTargetY.value = 0
    if (Math.abs(manualZoomTarget.value) < 0.01) manualZoomTarget.value = 0
  }
}

let lastPointerTime = 0
let lastPointerClientX = 0
let lastPointerClientY = 0
let pointerVelocityX = 0
let pointerVelocityY = 0

const onStagePointerDown = (e: PointerEvent) => {
  if (e.pointerType !== 'mouse' || e.button !== 0) return
  isDraggingPltp.value = true
  hasMovedDuringDrag.value = false
  dragPointerId = e.pointerId
  dragStartClientX = e.clientX
  dragStartClientY = e.clientY
  dragOriginX = dragTargetX.value
  dragOriginY = dragTargetY.value
  lastPointerTime = performance.now()
  lastPointerClientX = e.clientX
  lastPointerClientY = e.clientY
  pointerVelocityX = 0
  pointerVelocityY = 0
}

const onStagePointerMove = (e: PointerEvent) => {
  if (stageWidth.value > 0 && stageHeight.value > 0) {
    targetCursorX.value = (e.clientX / stageWidth.value - 0.5) * 2
    targetCursorY.value = (e.clientY / stageHeight.value - 0.5) * 2
  }

  if (!isDraggingPltp.value || (dragPointerId !== null && e.pointerId !== dragPointerId)) return
  const dx = e.clientX - dragStartClientX
  const dy = e.clientY - dragStartClientY
  if (Math.hypot(dx, dy) > 4) {
    hasMovedDuringDrag.value = true
  }
  if (hasMovedDuringDrag.value) {
    dragTargetX.value = clamp(dragOriginX + dx, -440, 440)
    dragTargetY.value = clamp(dragOriginY + dy, -300, 300)

    const now = performance.now()
    const dt = Math.max(8, now - lastPointerTime)
    pointerVelocityX = (e.clientX - lastPointerClientX) / dt
    pointerVelocityY = (e.clientY - lastPointerClientY) / dt
    lastPointerTime = now
    lastPointerClientX = e.clientX
    lastPointerClientY = e.clientY
  }
}

const onStagePointerUp = (e: PointerEvent) => {
  if (dragPointerId !== null && e.pointerId !== dragPointerId) return
  if (hasMovedDuringDrag.value) {
    // Elegant physical flick inertia
    dragTargetX.value = clamp(dragTargetX.value + pointerVelocityX * 75, -450, 450)
    dragTargetY.value = clamp(dragTargetY.value + pointerVelocityY * 75, -310, 310)
  }
  isDraggingPltp.value = false
  dragPointerId = null
}

const onStagePointerLeave = () => {
  targetCursorX.value = 0
  targetCursorY.value = 0
  isDraggingPltp.value = false
  dragPointerId = null
}

const onStageDoubleClick = (e: MouseEvent) => {
  if (Math.abs(manualZoomTarget.value) > 0.25) {
    resetPltpCameraView()
    return
  }
  const centerX = stageWidth.value * (isInPltpTour.value && !isMobileStage.value ? 0.635 : 0.5)
  const centerY = stageHeight.value * (isMobileStage.value ? 0.36 : 0.54)
  dragTargetX.value = clamp((centerX - e.clientX) * 0.65, -420, 420)
  dragTargetY.value = clamp((centerY - e.clientY) * 0.65, -280, 280)
  manualZoomTarget.value = 0.65
}

const adjustPltpZoom = (delta: number) => {
  manualZoomTarget.value = clamp(manualZoomTarget.value + delta, -0.5, 1.15)
}

const resetPltpCameraView = () => {
  dragTargetX.value = 0
  dragTargetY.value = 0
  manualZoomTarget.value = 0
}

const hasManualCameraOffset = computed(
  () =>
    Math.hypot(dragTargetX.value, dragTargetY.value) > 8 ||
    Math.abs(manualZoomTarget.value) > 0.04
)

const motionLoop = (now: number) => {
  const dt = lastMotionTime > 0 ? Math.min((now - lastMotionTime) / 1000, 0.05) : 1 / 60
  lastMotionTime = now

  smoothProgress.value = damp(smoothProgress.value, targetProgress.value, 4.4, dt)
  smoothCursorX.value = damp(smoothCursorX.value, targetCursorX.value, 5.5, dt)
  smoothCursorY.value = damp(smoothCursorY.value, targetCursorY.value, 5.5, dt)
  panX.value = damp(panX.value, dragTargetX.value, 12.0, dt)
  panY.value = damp(panY.value, dragTargetY.value, 12.0, dt)
  manualZoom.value = damp(manualZoom.value, manualZoomTarget.value, 9.0, dt)

  motionFrameId = requestAnimationFrame(motionLoop)
}

interface PltpStation {
  index: number
  num: string
  stepLabel: string
  shortName: string
  categoryTag: string
  quickStat: string
  actionLabel: string
  actionHref: string
  titleLine1: string
  titleLine2: string
  pinX: number
  pinY: number
  scrollTarget: number
  dwellStart: number
  dwellEnd: number
  icon: 'wellhead' | 'separator' | 'turbine' | 'cooling' | 'grid'
  description: string
  specs: { label: string; value: string }[]
  calloutDir?: 'top' | 'top-right'
}

const pltpStations = computed<PltpStation[]>(() => [
  {
    index: 0,
    num: '01',
    stepLabel: 'TAHAP 01 / 05',
    shortName: 'Kepala Sumur & Pipa Uap',
    categoryTag: 'Hulu Panas Bumi',
    quickStat: '240–310°C · 1.500m',
    actionLabel: 'Wilayah Kerja Panas Bumi',
    actionHref: '/wkp',
    titleLine1: 'KEPALA SUMUR &',
    titleLine2: 'PIPA ALIR UAP',
    pinX: 276,
    pinY: 446,
    scrollTarget: 0.22,
    dwellStart: 0.165,
    dwellEnd: 0.275,
    icon: 'wellhead',
    description:
      'Fluida hidrotermal dari reservoir vulkanik kedalaman 1.500–2.500 meter dialirkan ke permukaan melalui katup kepala sumur (Christmas tree), lalu disalurkan lewat jaringan pipa baja berinsulasi dengan lengkung ekspansi termal.',
    specs: [
      { label: 'Kedalaman Reservoir', value: '1.500 – 2.500 m' },
      { label: 'Suhu Fluida Panas', value: '240 – 310 °C' },
    ],
  },
  {
    index: 1,
    num: '02',
    stepLabel: 'TAHAP 02 / 05',
    shortName: 'Separator Siklon',
    categoryTag: 'Separasi Sentrifugal',
    quickStat: '≥ 99,95% Uap Kering',
    actionLabel: 'Siklus Termodinamika',
    actionHref: '/academy',
    titleLine1: 'SEPARATOR SIKLON',
    titleLine2: '& PEMURNIAN UAP',
    pinX: 512,
    pinY: 405,
    scrollTarget: 0.402,
    dwellStart: 0.35,
    dwellEnd: 0.455,
    icon: 'separator',
    description:
      'Fluida dua fasa dipisahkan secara sentrifugal di dalam tabung vertikal separator. Air panas bumi (brine) dikembalikan ke sumur injeksi guna menjaga keberlanjutan tekanan reservoir, sementara uap kering diteruskan ke turbin.',
    specs: [
      { label: 'Kemurnian Uap', value: '≥ 99,95% Fraksi Kering' },
      { label: 'Sirkulasi Brine', value: 'Injeksi Ulang Tertutup' },
    ],
  },
  {
    index: 2,
    num: '03',
    stepLabel: 'TAHAP 03 / 05',
    shortName: 'Gedung Turbin & Generator',
    categoryTag: 'Pembangkitan Listrik',
    quickStat: '3.000 RPM · 50 Hz',
    actionLabel: 'Daftar PLTP Beroperasi',
    actionHref: '/power-plants',
    titleLine1: 'GEDUNG TURBIN',
    titleLine2: '& GENERATOR',
    pinX: 785,
    pinY: 472,
    scrollTarget: 0.582,
    dwellStart: 0.53,
    dwellEnd: 0.635,
    icon: 'turbine',
    description:
      'Ekspansi uap bertekanan tinggi memutar sudu turbin uap pada putaran sinkron 3.000 RPM yang terhubung langsung ke generator listrik, membangkitkan energi beban dasar (baseload) bersih 24 jam tanpa bergantung cuaca.',
    specs: [
      { label: 'Putaran Sinkron', value: '3.000 RPM · 50 Hz' },
      { label: 'Faktor Kapasitas', value: '> 90% Baseload' },
    ],
  },
  {
    index: 3,
    num: '04',
    stepLabel: 'TAHAP 04 / 05',
    shortName: 'Menara Pendingin',
    categoryTag: 'Siklus Ramah Lingkungan',
    quickStat: '4 Sel · Uap H₂O Murni',
    actionLabel: 'Ekosistem Berkelanjutan',
    actionHref: '/about',
    titleLine1: 'MENARA PENDINGIN',
    titleLine2: 'UAP AIR MURNI',
    pinX: 662,
    pinY: 355,
    scrollTarget: 0.76,
    dwellStart: 0.71,
    dwellEnd: 0.81,
    icon: 'cooling',
    description:
      'Uap bekas dari turbin dikondensasikan menjadi air pendingin untuk menjaga efisiensi vakum kondensor. Kepulan putih yang tampak membubung dari empat kipas menara adalah uap air murni (H₂O), bukan asap pembakaran fosil.',
    specs: [
      { label: 'Kepulan Menara', value: 'Uap Air Murni (H₂O)' },
      { label: 'Konfigurasi', value: '4 Sel Induced-Draft' },
    ],
    calloutDir: 'top-right',
  },
  {
    index: 4,
    num: '05',
    stepLabel: 'TAHAP 05 / 05',
    shortName: 'Gardu Induk & SUTET',
    categoryTag: 'Transmisi Nasional',
    quickStat: '150 kV Grid Sync',
    actionLabel: 'Geothermal Atlas',
    actionHref: '/atlas',
    titleLine1: 'GARDU INDUK &',
    titleLine2: 'TRANSMISI LISTRIK',
    pinX: 1022,
    pinY: 448,
    scrollTarget: 0.91,
    dwellStart: 0.875,
    dwellEnd: 0.945,
    icon: 'grid',
    description:
      'Tegangan listrik dari generator dinaikkan melalui transformator daya di gardu induk (switchyard) menuju jaringan transmisi tegangan tinggi 150 kV untuk menyuplai listrik bersih dan andal ke jaringan kelistrikan Nusantara.',
    specs: [
      { label: 'Interkoneksi Grid', value: '150 kV Tegangan Tinggi' },
      { label: 'Kapasitas Nasional', value: `${formattedInstalledMw.value} MW Terpasang` },
    ],
  },
])

const isInPltpTour = computed(() => {
  const p = smoothProgress.value
  return p >= 0.115 && p <= 0.975
})

const activeStationIndex = computed(() => {
  const p = smoothProgress.value
  if (p < 0.312) return 0
  if (p < 0.492) return 1
  if (p < 0.672) return 2
  if (p < 0.842) return 3
  return 4
})

const currentStation = computed(() => pltpStations.value[activeStationIndex.value] ?? pltpStations.value[0])

// Section 2B: Interactive 4-Card Institutional Overview for "Tentang GEONUSA"
const activeGeonusaCardIdx = ref(0)
const hoveredGeonusaCardIdx = ref<number | null>(null)
const displayGeonusaCardIdx = computed(() => hoveredGeonusaCardIdx.value ?? activeGeonusaCardIdx.value)

const geonusaCards = [
  {
    title: 'Education',
    desc: 'Meningkatkan literasi panas bumi serta mengembangkan kapasitas dan kompetensi sumber daya manusia melalui edukasi dan program pembelajaran.',
    image: '/images/tentang/pilar-pendidikan-portrait.jpg',
  },
  {
    title: 'Knowledge',
    desc: 'Mengembangkan pusat informasi dan pengetahuan panas bumi melalui Geothermal Atlas, pemetaan potensi, serta basis data Wilayah Kerja Panas Bumi (WKP).',
    image: '/images/tentang/pilar-dokumentasi-portrait.jpg',
  },
  {
    title: 'Advocacy',
    desc: 'Mendorong tata kelola panas bumi yang berkelanjutan melalui kajian strategis, rekomendasi kebijakan, dan advokasi untuk memperkuat kedaulatan serta keadilan energi nasional.',
    image: '/images/tentang/pilar-advokasi-portrait.jpg',
  },
  {
    title: 'Multi-Stakeholder Collaboration',
    desc: 'Membangun sinergi dan kemitraan strategis antara berbagai pemangku kepentingan untuk mempercepat pengembangan panas bumi dan memperluas manfaatnya bagi masyarakat.',
    image: '/images/tentang/pilar-kolaborasi-portrait.jpg',
  },
] as const

const scrollToPltpTour = () => {
  if (!heroContainerRef.value || typeof window === 'undefined') return
  resetPltpCameraView()
  const rect = heroContainerRef.value.getBoundingClientRect()
  const targetTop = rect.top + window.scrollY
  window.scrollTo({
    top: targetTop,
    behavior: 'smooth',
  })
}

const scrollToHeroPercent = (percent: number) => {
  if (!heroContainerRef.value || typeof window === 'undefined') return
  resetPltpCameraView()
  const rect = heroContainerRef.value.getBoundingClientRect()
  const containerTop = rect.top + window.scrollY
  const scrollableDistance = heroContainerRef.value.offsetHeight - window.innerHeight
  if (scrollableDistance <= 0) return
  window.scrollTo({
    top: containerTop + clamp(percent, 0, 1) * scrollableDistance,
    behavior: 'smooth',
  })
}

const jumpToStation = (idx: number) => {
  const station = pltpStations.value[idx]
  if (!station) return
  scrollToHeroPercent(station.scrollTarget)
}

const jumpToOverview = () => {
  scrollToHeroPercent(0)
}

const stepStation = (dir: -1 | 1) => {
  if (!isInPltpTour.value) {
    jumpToStation(0)
    return
  }
  const next = activeStationIndex.value + dir
  if (next < 0) {
    jumpToOverview()
  } else if (next >= pltpStations.value.length) {
    jumpToStation(pltpStations.value.length - 1)
  } else {
    jumpToStation(next)
  }
}

const isMobileStage = computed(() => stageWidth.value < 768)

const baseWorldScale = computed(() => {
  if (isMobileStage.value) {
    return Math.min(
      (stageWidth.value * 0.94) / PLTP_WORLD_W,
      (stageHeight.value * 0.50) / PLTP_WORLD_H
    )
  }
  return Math.min(
    (stageWidth.value * 0.68) / PLTP_WORLD_W,
    (stageHeight.value * 0.73) / PLTP_WORLD_H
  )
})

interface CameraKeyframe {
  p: number
  x: number
  y: number
  zoom: number
  rx: number
  ry: number
  ease: boolean
}

const evaluatePltpCamera = (p: number, mobile: boolean) => {
  const zMul = mobile ? 0.86 : 1.0
  const tourRx = mobile ? 0.50 : 0.635
  const tourRy = mobile ? 0.34 : 0.53
  const coolRy = mobile ? 0.40 : 0.57
  const gridRx = mobile ? 0.50 : 0.62
  const gridRy = mobile ? 0.35 : 0.54
  const openRy = mobile ? 0.66 : 0.585

  const frames: CameraKeyframe[] = [
    { p: 0.000, x: 631, y: 465, zoom: 1.00, rx: 0.50, ry: openRy, ease: false },
    { p: 0.065, x: 631, y: 465, zoom: 1.00, rx: 0.50, ry: openRy, ease: false },
    // 01: Kepala Sumur & Pipa Alir Uap
    { p: 0.165, x: 352, y: 468, zoom: 1.68 * zMul, rx: tourRx, ry: tourRy, ease: true },
    { p: 0.275, x: 374, y: 472, zoom: 1.74 * zMul, rx: tourRx, ry: tourRy, ease: false },
    // 02: Separator Siklon & Demister
    { p: 0.350, x: 516, y: 438, zoom: 1.78 * zMul, rx: tourRx, ry: tourRy, ease: true },
    { p: 0.455, x: 532, y: 442, zoom: 1.84 * zMul, rx: tourRx, ry: tourRy, ease: false },
    // 03: Gedung Turbin & Generator (Unit 1 & 2)
    { p: 0.530, x: 760, y: 490, zoom: 1.62 * zMul, rx: tourRx, ry: tourRy, ease: true },
    { p: 0.635, x: 780, y: 494, zoom: 1.68 * zMul, rx: tourRx, ry: tourRy, ease: false },
    // 04: Menara Pendingin Kondensasi 4-Sel
    { p: 0.710, x: 656, y: 330, zoom: 1.58 * zMul, rx: tourRx, ry: coolRy, ease: true },
    { p: 0.810, x: 674, y: 322, zoom: 1.64 * zMul, rx: tourRx, ry: coolRy, ease: false },
    // 05: Gardu Induk Switchyard & SUTET
    { p: 0.875, x: 994, y: 446, zoom: 1.66 * zMul, rx: gridRx, ry: gridRy, ease: true },
    { p: 0.945, x: 1016, y: 440, zoom: 1.72 * zMul, rx: gridRx, ry: gridRy, ease: false },
    // Graceful pull-back exit to full PLTP island
    { p: 1.000, x: 631, y: 455, zoom: 0.96, rx: 0.50, ry: 0.56, ease: true },
  ]

  const clamped = clamp(p, 0, 1)
  for (let i = 0; i < frames.length - 1; i++) {
    const a = frames[i]
    const b = frames[i + 1]
    if (clamped >= a.p && clamped <= b.p) {
      const span = b.p - a.p
      const rawT = span > 0 ? (clamped - a.p) / span : 0
      const t = b.ease ? smoothstep01(rawT) : rawT
      return {
        x: lerp(a.x, b.x, t),
        y: lerp(a.y, b.y, t),
        zoom: lerp(a.zoom, b.zoom, t),
        rx: lerp(a.rx, b.rx, t),
        ry: lerp(a.ry, b.ry, t),
      }
    }
  }
  const last = frames[frames.length - 1]
  return { x: last.x, y: last.y, zoom: last.zoom, rx: last.rx, ry: last.ry }
}

const cameraState = computed(() => {
  const cam = evaluatePltpCamera(smoothProgress.value, isMobileStage.value)
  const effectiveZoom = clamp(cam.zoom + manualZoom.value, 0.82, 3.15)
  const worldScale = baseWorldScale.value * effectiveZoom
  const parallaxStrength = effectiveZoom > 1.5 ? 7 : 12
  const parallaxX = -smoothCursorX.value * parallaxStrength
  const parallaxY = -smoothCursorY.value * (parallaxStrength * 0.65)

  const tx = stageWidth.value * cam.rx - cam.x * worldScale + panX.value + parallaxX
  const ty = stageHeight.value * cam.ry - cam.y * worldScale + panY.value + parallaxY

  return {
    camX: cam.x,
    camY: cam.y,
    effectiveZoom,
    worldScale,
    tx,
    ty,
  }
})

// Native 3x Ultra-HD box (3786x2580) scaled by worldScale / 3 prevents GPU texture upscale blur on Retina screens
const pltpWorldTransformStyle = computed(() => {
  const { tx, ty, worldScale } = cameraState.value
  return {
    width: `${PLTP_WORLD_W * 3}px`,
    height: `${PLTP_WORLD_H * 3}px`,
    transformOrigin: '0 0',
    transform: `translate3d(${tx.toFixed(2)}px, ${ty.toFixed(2)}px, 0) scale(${(worldScale / 3).toFixed(5)})`,
    willChange: 'transform',
  }
})

// Stationary unit capsule anchored directly to each station pin:
// never flies across the island; fades in gently only once camera has arrived in that section
const getStationCapsuleStyle = (station: PltpStation) => {
  const { tx, ty, worldScale } = cameraState.value
  const sx = tx + station.pinX * worldScale
  const sy = ty + station.pinY * worldScale
  const vw = stageWidth.value
  const vh = stageHeight.value

  const bottomThreshold = isMobileStage.value && isInPltpTour.value ? 230 : 20
  const fadeLeft = smoothstep01((sx - 20) / 36)
  const fadeRight = smoothstep01((vw - 20 - sx) / 36)
  const fadeTop = smoothstep01((sy - 68) / 32)
  const fadeBottom = smoothstep01((vh - bottomThreshold - sy) / 36)
  const edgeAlpha = fadeLeft * fadeRight * fadeTop * fadeBottom

  const p = smoothProgress.value
  const enterAlpha = smoothstep01((p - (station.dwellStart - 0.015)) / 0.025)
  const exitAlpha = 1 - smoothstep01((p - (station.dwellEnd - 0.01)) / 0.022)
  const sectionAlpha = enterAlpha * exitAlpha
  const finalAlpha = sectionAlpha * edgeAlpha
  const riseY = (1 - sectionAlpha) * 8

  return {
    transform: `translate3d(${sx.toFixed(1)}px, ${(sy + riseY).toFixed(1)}px, 0)`,
    opacity: finalAlpha.toFixed(3),
  }
}

// Clean non-overlapping opacity envelopes for Opening Hero vs Tour Editorial Veil
const heroIntroOpacity = computed(() => {
  const p = smoothProgress.value
  const scrollFade = 1 - smoothstep01((p - 0.04) / (0.105 - 0.04))
  const zoomFade = 1 - smoothstep01((manualZoom.value - 0.25) / 0.45)
  return scrollFade * zoomFade
})

const heroIntroStyle = computed(() => {
  const op = heroIntroOpacity.value
  const liftY = (1 - op) * -18
  return {
    opacity: op.toFixed(3),
    transform: `translate3d(0, ${liftY.toFixed(1)}px, 0)`,
    pointerEvents: (op > 0.45 ? 'auto' : 'none') as 'auto' | 'none',
  }
})

const tourPanelOpacity = computed(() => {
  const p = smoothProgress.value
  if (p <= 0.115 || p >= 0.98) return 0
  if (p < 0.165) return smoothstep01((p - 0.115) / (0.165 - 0.115))
  if (p > 0.942) return 1 - smoothstep01((p - 0.942) / (0.98 - 0.942))
  return 1
})

const tourPanelStyle = computed(() => {
  const op = tourPanelOpacity.value
  const slideX = isMobileStage.value ? 0 : (1 - op) * -20
  const slideY = isMobileStage.value ? (1 - op) * 18 : 0
  return {
    opacity: op.toFixed(3),
    transform: `translate3d(${slideX.toFixed(1)}px, ${slideY.toFixed(1)}px, 0)`,
    pointerEvents: (op > 0.45 ? 'auto' : 'none') as 'auto' | 'none',
  }
})

const steamCanvasRef = ref<HTMLCanvasElement | null>(null)
let steamAnimationId: number | null = null

const initSteamSimulation = () => {
  const canvas = steamCanvasRef.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')
  if (!ctx) return

  // Calibrated strictly to the 4 cooling tower fan mouths + subtle wellhead bleed vent
  const vents = [
    { x: 598, y: 356, baseRadius: 19, maxRadius: 58, speed: 1.08, height: 310, isWellhead: false },
    { x: 642, y: 338, baseRadius: 19, maxRadius: 56, speed: 1.14, height: 295, isWellhead: false },
    { x: 685, y: 321, baseRadius: 18, maxRadius: 54, speed: 1.05, height: 285, isWellhead: false },
    { x: 726, y: 304, baseRadius: 17, maxRadius: 52, speed: 1.18, height: 275, isWellhead: false },
    { x: 276, y: 442, baseRadius: 5, maxRadius: 18, speed: 0.72, height: 50, isWellhead: true },
  ]

  class VaporPuff {
    vent: (typeof vents)[0]
    progress: number
    offsetX: number
    offsetY: number
    speed: number
    swayFreq: number
    swayPhase: number
    swayAmp: number
    driftX: number
    maxOpacity: number

    constructor(startProgress = 0) {
      this.vent = vents[Math.floor(Math.random() * vents.length)]
      this.progress = startProgress
      this.offsetX = 0
      this.offsetY = 0
      this.speed = 0
      this.swayFreq = 0
      this.swayPhase = 0
      this.swayAmp = 0
      this.driftX = 0
      this.maxOpacity = 0
      this.reset(startProgress)
    }

    reset(progress = 0) {
      this.vent = vents[Math.floor(Math.random() * vents.length)]
      this.progress = progress
      const angle = Math.random() * Math.PI * 2
      const dist = Math.random() * 0.65
      this.offsetX = Math.cos(angle) * this.vent.baseRadius * 0.45 * dist
      this.offsetY = Math.sin(angle) * this.vent.baseRadius * 0.22 * dist

      if (this.vent.isWellhead) {
        this.speed = (0.0018 + Math.random() * 0.0012) * this.vent.speed
        this.swayFreq = 1.6 + Math.random() * 1.2
        this.swayPhase = Math.random() * Math.PI * 2
        this.swayAmp = 4 + Math.random() * 4
        this.driftX = 5 + Math.random() * 4
        this.maxOpacity = 0.09 + Math.random() * 0.05
      } else {
        this.speed = (0.003 + Math.random() * 0.0016) * this.vent.speed
        this.swayFreq = 2.0 + Math.random() * 1.4
        this.swayPhase = Math.random() * Math.PI * 2
        this.swayAmp = 6 + Math.random() * 7
        this.driftX = 9 + Math.random() * 7
        this.maxOpacity = 0.16 + Math.random() * 0.08
      }
    }

    update() {
      this.progress += this.speed
      if (this.progress >= 1.0) {
        this.reset(0)
      }
    }

    draw(targetCtx: CanvasRenderingContext2D) {
      const p = this.progress
      const totalHeight = this.vent.height
      const currentY = this.vent.y + this.offsetY - p * totalHeight

      const sway = Math.sin(p * this.swayFreq * Math.PI + this.swayPhase) * this.swayAmp * p
      const drift = p * this.driftX
      const currentX = this.vent.x + this.offsetX + drift + sway

      const radius = this.vent.baseRadius + p * (this.vent.maxRadius - this.vent.baseRadius)

      let alpha = this.maxOpacity
      if (p < 0.12) {
        alpha = this.maxOpacity * (p / 0.12)
      } else if (p > 0.58) {
        alpha = this.maxOpacity * (1.0 - (p - 0.58) / 0.42)
      }

      if (alpha <= 0.005) return

      const grad = targetCtx.createRadialGradient(
        currentX,
        currentY,
        0,
        currentX,
        currentY,
        radius
      )
      grad.addColorStop(0, `rgba(255, 255, 255, ${(alpha * 0.92).toFixed(3)})`)
      grad.addColorStop(0.38, `rgba(255, 255, 255, ${(alpha * 0.65).toFixed(3)})`)
      grad.addColorStop(0.72, `rgba(255, 255, 255, ${(alpha * 0.22).toFixed(3)})`)
      grad.addColorStop(1, 'rgba(255, 255, 255, 0)')

      targetCtx.fillStyle = grad
      targetCtx.beginPath()
      targetCtx.arc(currentX, currentY, radius, 0, Math.PI * 2)
      targetCtx.fill()
    }
  }

  const puffs: VaporPuff[] = []
  const TOTAL_PUFFS = 145
  for (let i = 0; i < TOTAL_PUFFS; i++) {
    puffs.push(new VaporPuff(Math.random()))
  }

  const render = () => {
    ctx.clearRect(0, 0, canvas.width, canvas.height)
    ctx.save()
    ctx.scale(3, 3)
    for (let i = 0; i < puffs.length; i++) {
      puffs[i].update()
      puffs[i].draw(ctx)
    }
    ctx.restore()
    steamAnimationId = requestAnimationFrame(render)
  }

  steamAnimationId = requestAnimationFrame(render)
}

const handleKeyNav = (e: KeyboardEvent) => {
  const activeEl = document.activeElement
  if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA')) return
  if (e.key === 'ArrowRight' || e.key === 'KeyD') {
    stepStation(1)
  } else if (e.key === 'ArrowLeft' || e.key === 'KeyA') {
    stepStation(-1)
  } else if (e.key === 'Escape') {
    resetPltpCameraView()
  } else if (e.key === 'Home') {
    jumpToOverview()
  }
}

onMounted(async () => {
  nextTick(() => {
    syncHeroStageDimensions()
    if (typeof ResizeObserver !== 'undefined' && heroStageRef.value) {
      heroStageResizeObserver = new ResizeObserver(() => {
        syncHeroStageDimensions()
      })
      heroStageResizeObserver.observe(heroStageRef.value)
    }
    initSteamSimulation()
    updateScroll()
    smoothProgress.value = targetProgress.value
    motionFrameId = requestAnimationFrame(motionLoop)
    window.addEventListener('scroll', updateScroll, { passive: true })
    window.addEventListener('resize', syncHeroStageDimensions, { passive: true })
    window.addEventListener('keydown', handleKeyNav)
    wkpAutoScrollTimeout = setTimeout(() => {
      wkpAnimationFrameId = requestAnimationFrame(stepWkpAutoScroll)
    }, 600)
  })
  await initGisMap()
})

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('scroll', updateScroll)
    window.removeEventListener('resize', syncHeroStageDimensions)
    window.removeEventListener('keydown', handleKeyNav)
  }
  if (heroStageResizeObserver) {
    heroStageResizeObserver.disconnect()
    heroStageResizeObserver = null
  }
  if (motionFrameId !== null) {
    cancelAnimationFrame(motionFrameId)
    motionFrameId = null
  }
  if (wkpAutoScrollTimeout) {
    clearTimeout(wkpAutoScrollTimeout)
    wkpAutoScrollTimeout = null
  }
  if (wkpAnimationFrameId !== null) {
    cancelAnimationFrame(wkpAnimationFrameId)
    wkpAnimationFrameId = null
  }
  if (steamAnimationId !== null) {
    cancelAnimationFrame(steamAnimationId)
    steamAnimationId = null
  }
  if (homeResizeObserver && homeMapContainer.value) {
    homeResizeObserver.disconnect()
  }
  homeMap?.remove()
})
</script>

<template>
  <PublicLayout>
    <Head title="GEONUSA Institute — Mendekatkan Potensi pada Pemiliknya." />

    <!-- =======================================================================
         SECTION 1: HERO SECTION (Solara Clean Energy Landscape & Vision)
         Full 1-screen panoramic real PLTP landscape with monumental sky wordmark
         Default natural colors (pure blue sky, crisp white clouds & lush green landscape)
         ======================================================================= -->
    <section class="relative h-[100dvh] w-full flex flex-col justify-between overflow-hidden bg-[#0A261E] text-white select-none">
      <!-- Layer 0: Full-Bleed Panoramic Real PLTP Landscape Background (100% Natural Color) -->
      <div class="absolute inset-0 z-0">
        <img
          src="/images/hero-geothermal-landscape.jpg"
          alt="Lanskap Nyata Pembangkit Listrik Tenaga Panas Bumi Indonesia"
          class="w-full h-full object-cover object-bottom"
        />
      </div>

      <!-- Top Spacer / Floating Navbar Clearance -->
      <div class="pt-24 sm:pt-28"></div>

      <!-- Layer 1: Massive White Wordmark (Interactive Lime Hover on Each Letter + Depth Parallax) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-center my-auto py-2 translate-y-3 sm:translate-y-5 md:translate-y-7 pointer-events-none">
        <h1 class="font-hero-wordmark text-[20vw] sm:text-[19vw] lg:text-[18vw] xl:text-[260px] font-bold text-white tracking-[-0.05em] leading-[0.88] select-none text-center drop-shadow-[0_4px_30px_rgba(0,0,0,0.22)]">
          <span
            v-for="(char, idx) in 'Geonusa'.split('')"
            :key="idx"
            class="inline-block pointer-events-auto transition-colors duration-200 ease-out cursor-pointer hover:text-[#C9F330]"
          >{{ char }}</span>
        </h1>
      </div>

      <!-- Bottom Spacer to Balance Full-Screen Viewport -->
      <div class="relative z-10 pb-12 sm:pb-16 pointer-events-none"></div>

      <!-- Layer 2: Foreground Landscape Depth Mask (Crisp Terrain Layered OVER Text — No Blurry Mid-Section) -->
      <div class="absolute inset-0 z-[15] pointer-events-none">
        <img
          src="/images/hero-geothermal-landscape.jpg"
          alt=""
          aria-hidden="true"
          class="w-full h-full object-cover object-bottom"
          style="mask-image: linear-gradient(to bottom, transparent 0%, transparent 65%, black 67.5%, black 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 0%, transparent 65%, black 67.5%, black 100%);"
        />
      </div>

      <!-- Subtle Clean Glass Transition to Section 2 (Crisp Grass with Soft Feathered Seam) -->
      <div class="absolute inset-x-0 bottom-0 z-20 pointer-events-none overflow-hidden h-14 sm:h-16 md:h-20">
        <div
          class="absolute inset-0"
          style="backdrop-filter: blur(8px) saturate(130%); -webkit-backdrop-filter: blur(8px) saturate(130%); mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%);"
        ></div>
        <div
          class="absolute inset-0"
          style="background: linear-gradient(to bottom, transparent 0%, transparent 45%, rgba(6,21,16,0.35) 75%, #F1F7F3 100%);"
        ></div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 2: SPATIAL PLTP EXPLORATION STAGE (Motion Section)
         Single-world 3D PLTP camera scrollytelling + direct interactive play
         Positioned right above About GEONUSA
         ======================================================================= -->
    <div
      ref="heroContainerRef"
      class="relative h-[860vh]"
    >
      <section
        ref="heroStageRef"
        class="sticky top-0 h-[100dvh] w-full overflow-hidden bg-gradient-to-b from-[#F1F7F3] via-[#FAFDFB] via-48% to-white text-[#16221D] select-none touch-pan-y"
        :class="isDraggingPltp ? 'cursor-grabbing' : 'cursor-grab'"
        @pointerdown="onStagePointerDown"
        @pointermove="onStagePointerMove"
        @pointerup="onStagePointerUp"
        @pointercancel="onStagePointerUp"
        @pointerleave="onStagePointerLeave"
        @dblclick="onStageDoubleClick"
      >
        <!-- Soft Atmospheric Daylight & Solar Warmth Glow -->
        <div class="absolute -top-16 -right-16 w-[700px] h-[700px] bg-[radial-gradient(ellipse_at_top_right,rgba(255,248,225,0.7),rgba(201,243,48,0.14),transparent_65%)] rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -top-32 -left-24 w-[560px] h-[560px] bg-gradient-to-br from-emerald-100/35 via-teal-50/15 to-transparent rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/3 left-1/2 -translate-x-1/2 w-[850px] h-[360px] bg-gradient-to-b from-transparent via-emerald-50/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>

        <!-- LAYER 1 (z-10): True 4K Ultra-HD PLTP Facility World (3786x2580) + Mechanical Motion + Volumetric Steam -->
        <div class="absolute inset-0 z-10 pointer-events-none overflow-hidden">
          <div class="absolute top-0 left-0" :style="pltpWorldTransformStyle">
            <!-- 3D AI Facility World Model Base (Native 4K Ultra-HD) -->
            <img
              src="/images/geothermal-floating-island-hero-3x.webp"
              width="3786"
              height="2580"
              alt="Fasilitas Pembangkit Listrik Tenaga Panas Bumi (PLTP) Nusantara"
              class="absolute inset-0 w-full h-full object-contain block select-none pointer-events-none pltp-island-img"
              draggable="false"
            />

            <!-- LAYER 1A: 4 Active Induced-Draft Cooling Tower Fan Rotors (Real Continuous Mechanical Rotation) -->
            <div class="absolute inset-0 pointer-events-none">
              <!-- Fan 1 -->
              <div class="pltp-fan-housing" style="left: 1794px; top: 1068px;">
                <svg class="pltp-fan-rotor" viewBox="0 0 100 100" fill="none">
                  <ellipse cx="50" cy="50" rx="46" ry="46" stroke="rgba(15,35,28,0.4)" stroke-width="3" />
                  <circle cx="50" cy="50" r="10" fill="#1b2a24" />
                  <!-- 6 Aerodynamic Blades -->
                  <path d="M50 50 L50 6 A8 8 0 0 1 58 10 Z" fill="#23352d" />
                  <path d="M50 50 L88 28 A8 8 0 0 1 92 37 Z" fill="#1c2b24" />
                  <path d="M50 50 L88 72 A8 8 0 0 1 82 79 Z" fill="#23352d" />
                  <path d="M50 50 L50 94 A8 8 0 0 1 42 90 Z" fill="#1c2b24" />
                  <path d="M50 50 L12 72 A8 8 0 0 1 8 63 Z" fill="#23352d" />
                  <path d="M50 50 L12 28 A8 8 0 0 1 18 21 Z" fill="#1c2b24" />
                </svg>
              </div>

              <!-- Fan 2 -->
              <div class="pltp-fan-housing" style="left: 1926px; top: 1014px;">
                <svg class="pltp-fan-rotor pltp-fan-rotor-speed2" viewBox="0 0 100 100" fill="none">
                  <ellipse cx="50" cy="50" rx="46" ry="46" stroke="rgba(15,35,28,0.4)" stroke-width="3" />
                  <circle cx="50" cy="50" r="10" fill="#1b2a24" />
                  <path d="M50 50 L50 6 A8 8 0 0 1 58 10 Z" fill="#23352d" />
                  <path d="M50 50 L88 28 A8 8 0 0 1 92 37 Z" fill="#1c2b24" />
                  <path d="M50 50 L88 72 A8 8 0 0 1 82 79 Z" fill="#23352d" />
                  <path d="M50 50 L50 94 A8 8 0 0 1 42 90 Z" fill="#1c2b24" />
                  <path d="M50 50 L12 72 A8 8 0 0 1 8 63 Z" fill="#23352d" />
                  <path d="M50 50 L12 28 A8 8 0 0 1 18 21 Z" fill="#1c2b24" />
                </svg>
              </div>

              <!-- Fan 3 -->
              <div class="pltp-fan-housing" style="left: 2055px; top: 963px;">
                <svg class="pltp-fan-rotor pltp-fan-rotor-speed3" viewBox="0 0 100 100" fill="none">
                  <ellipse cx="50" cy="50" rx="46" ry="46" stroke="rgba(15,35,28,0.4)" stroke-width="3" />
                  <circle cx="50" cy="50" r="10" fill="#1b2a24" />
                  <path d="M50 50 L50 6 A8 8 0 0 1 58 10 Z" fill="#23352d" />
                  <path d="M50 50 L88 28 A8 8 0 0 1 92 37 Z" fill="#1c2b24" />
                  <path d="M50 50 L88 72 A8 8 0 0 1 82 79 Z" fill="#23352d" />
                  <path d="M50 50 L50 94 A8 8 0 0 1 42 90 Z" fill="#1c2b24" />
                  <path d="M50 50 L12 72 A8 8 0 0 1 8 63 Z" fill="#23352d" />
                  <path d="M50 50 L12 28 A8 8 0 0 1 18 21 Z" fill="#1c2b24" />
                </svg>
              </div>

              <!-- Fan 4 -->
              <div class="pltp-fan-housing" style="left: 2178px; top: 912px;">
                <svg class="pltp-fan-rotor pltp-fan-rotor-speed4" viewBox="0 0 100 100" fill="none">
                  <ellipse cx="50" cy="50" rx="46" ry="46" stroke="rgba(15,35,28,0.4)" stroke-width="3" />
                  <circle cx="50" cy="50" r="10" fill="#1b2a24" />
                  <path d="M50 50 L50 6 A8 8 0 0 1 58 10 Z" fill="#23352d" />
                  <path d="M50 50 L88 28 A8 8 0 0 1 92 37 Z" fill="#1c2b24" />
                  <path d="M50 50 L88 72 A8 8 0 0 1 82 79 Z" fill="#23352d" />
                  <path d="M50 50 L50 94 A8 8 0 0 1 42 90 Z" fill="#1c2b24" />
                  <path d="M50 50 L12 72 A8 8 0 0 1 8 63 Z" fill="#23352d" />
                  <path d="M50 50 L12 28 A8 8 0 0 1 18 21 Z" fill="#1c2b24" />
                </svg>
              </div>
            </div>

            <!-- Dynamic Volumetric Steam Plumes Canvas (Rises Over Rotors at 4K) -->
            <canvas
              ref="steamCanvasRef"
              width="3786"
              height="2580"
              class="absolute inset-0 w-full h-full pointer-events-none"
            />
          </div>
        </div>

        <!-- LAYER 2 (z-20): Stationary Unit Tracker Capsules — anchored in place on each unit, appear only when entered -->
        <div class="absolute inset-0 z-20 pointer-events-none overflow-hidden">
          <div
            v-for="station in pltpStations"
            :key="'unit-capsule-' + station.num"
            class="absolute top-0 left-0 pltp-tracker-container"
            :style="getStationCapsuleStyle(station)"
          >
            <!-- Focal Reticle at (0,0) = exact pin point on the unit -->
            <div class="absolute -translate-x-1/2 -translate-y-1/2 flex items-center justify-center pointer-events-none">
              <span class="absolute w-5 h-5 rounded-full bg-[#C9F330]/40 pltp-tracker-ping"></span>
              <div class="w-2.5 h-2.5 rounded-full bg-[#82B82E] border-[1.5px] border-white shadow-sm"></div>
            </div>

            <!-- Fine leader stem + capsule anchored directly above this unit's focal point -->
            <div class="absolute -translate-x-1/2 flex flex-col items-center pointer-events-none" style="bottom: 5px;">
              <div class="pltp-tracker-capsule-wrap">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/94 backdrop-blur-md shadow-[0_6px_20px_rgba(20,38,8,0.14)] whitespace-nowrap">
                  <span class="relative flex h-2 w-2 shrink-0">
                    <span class="absolute inline-flex h-full w-full rounded-full bg-[#82B82E] opacity-60 pltp-tracker-ping"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#82B82E]"></span>
                  </span>
                  <span class="text-[11px] font-bold text-[#111C10] tabular-nums">{{ station.num }}</span>
                  <span class="w-px h-3 bg-[#E2EAD8]"></span>
                  <span class="text-[11px] font-semibold text-[#4A5948] tracking-tight">{{ station.shortName }}</span>
                </div>
              </div>
              <div class="w-px h-4 bg-gradient-to-b from-white/80 to-white/30"></div>
              <svg class="w-2 h-1.5 text-white/85 -mt-px" viewBox="0 0 8 5" fill="currentColor">
                <polygon points="4,5 0,0 8,0" />
              </svg>
            </div>
          </div>
        </div>

        <!-- LAYER 2C (z-[23]): Bottom Coordinate Bar & Scroll Cue (Overview only) -->
        <div
          class="absolute inset-x-0 bottom-4 z-[23] flex items-center justify-between px-4 sm:px-6 lg:px-8 pointer-events-none"
          :style="{ opacity: heroIntroOpacity.toFixed(3) }"
        >
          <!-- Left: Telemetry Coordinate readout -->
          <div class="hidden sm:flex items-center gap-2 text-[10.5px] font-mono text-[#5A6B58] tracking-wide">
            <span>LAT: 1°18'42"N</span>
            <span class="text-[#C8D4C2]">·</span>
            <span>LON: 124°49'15"E</span>
            <span class="text-[#C8D4C2]">·</span>
            <span>ALT: 185m</span>
          </div>
          <!-- Center: Scroll cue -->
          <div class="hidden sm:flex items-center gap-2 text-xs text-[#5A6B58] font-medium whitespace-nowrap mx-auto">
            <span>Gulir atau tekan <strong class="text-[#5C9A11] font-semibold">Mulai Tur Tahap 01</strong> untuk menjelajahi fasilitas PLTP</span>
            <svg class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
          </div>
          <!-- Right spacer to balance center placement without overlapping Layer 3C controls -->
          <div class="hidden lg:block w-36"></div>
        </div>

        <!-- LAYER 3A (z-30): PLTP Tour Intro Header (Visible at top of tour, lifts & fades cleanly on scroll) -->
        <div
          class="absolute inset-x-0 top-0 z-30 pt-20 sm:pt-24 lg:pt-26 px-4 sm:px-6 lg:px-8 pointer-events-none"
          :style="heroIntroStyle"
        >
          <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 items-start justify-between gap-5">
            <!-- Left Headline & Action Buttons -->
            <div class="lg:col-span-7 text-left">
              <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold tracking-[-0.025em] text-[#111C10] leading-[1.16]">
                Anatomi Fasilitas PLTP <br />
                <span class="text-[#5C9A11]">
                  Pembangkit Panas Bumi.
                </span>
              </h2>

              <div class="pt-4 flex flex-wrap items-center gap-3 pointer-events-auto" @pointerdown.stop>
                <button
                  type="button"
                  class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_6px_18px_rgba(163,217,34,0.28)] transition-all duration-200 hover:-translate-y-0.5 group cursor-pointer"
                  @click="jumpToStation(0)"
                >
                  <span>Mulai Tur Tahap 01</span>
                  <span class="text-xs transition-transform group-hover:translate-x-0.5 font-bold">&rarr;</span>
                </button>

                <button
                  type="button"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/92 hover:bg-white text-[#111C10] text-xs sm:text-sm font-semibold shadow-[0_4px_14px_rgba(20,38,8,0.06)] transition-all duration-200 hover:-translate-y-0.5 cursor-pointer"
                  @click="resetPltpCameraView"
                >
                  <svg class="w-3.5 h-3.5 text-[#5C9A11]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20M2 12h20" />
                  </svg>
                  <span>Geser / Zoom Bebas</span>
                </button>
              </div>
            </div>

            <!-- Right Institutional Paragraph -->
            <div class="lg:col-span-5 flex flex-col items-start lg:items-end lg:text-right pt-0.5">
              <p class="text-xs sm:text-[13.5px] text-[#5A6B58] leading-relaxed max-w-sm">
                Jelajahi siklus termodinamika dan alur konversi uap panas bumi menjadi energi listrik baseload ramah lingkungan melalui 5 komponen utama fasilitas PLTP Indonesia.
              </p>
            </div>
          </div>
        </div>

        <!-- LAYER 3B (z-30): Minimalist Frosted Left Editorial Column (Desktop) & Compact Bottom Sheet (Mobile) -->
        <aside
          class="z-30 flex flex-col justify-between bg-[#F9FBF6]/88 backdrop-blur-md md:border-r md:border-[#142211]/[0.05] cursor-default
                 absolute inset-x-0 bottom-0 rounded-t-3xl px-5 pt-4 pb-16 border-t border-[#142211]/[0.06]
                 md:inset-y-0 md:left-0 md:right-auto md:rounded-none md:border-t-0 md:w-[330px] lg:w-[385px] xl:w-[415px] md:px-8 lg:px-10 md:pt-24 lg:pt-28 md:pb-8 lg:pb-10"
          :style="tourPanelStyle"
          @pointerdown.stop
        >
          <!-- Top Editorial Explanation Block (Zero-overlap out-in transition) -->
          <div>
            <Transition
              mode="out-in"
              enter-active-class="transition-all duration-180 ease-out"
              enter-from-class="opacity-0 translate-y-1.5"
              enter-to-class="opacity-100 translate-y-0"
              leave-active-class="transition-all duration-120 ease-in"
              leave-from-class="opacity-100 translate-y-0"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div :key="'panel-top-' + currentStation.num">
                <!-- Minimal Circular Unit Icon + Step Label -->
                <div class="flex items-center gap-3 mb-3 md:mb-5">
                  <div class="w-9 h-9 md:w-11 md:h-11 rounded-full bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                    <!-- 01 Wellhead Icon -->
                    <svg v-if="currentStation.icon === 'wellhead'" class="w-4.5 h-4.5 md:w-5 md:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M8 7h8M7 12h10M9 17h6" />
                    </svg>
                    <!-- 02 Separator Icon -->
                    <svg v-else-if="currentStation.icon === 'separator'" class="w-4.5 h-4.5 md:w-5 md:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <rect x="7" y="4" width="10" height="16" rx="5" />
                      <path stroke-linecap="round" d="M12 8v8M9 11l3-3 3 3" />
                    </svg>
                    <!-- 03 Turbine Icon -->
                    <svg v-else-if="currentStation.icon === 'turbine'" class="w-4.5 h-4.5 md:w-5 md:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <circle cx="12" cy="12" r="3" />
                      <path stroke-linecap="round" d="M12 2v7M12 15v7M2 12h7M15 12h7M4.9 4.9l4.9 4.9M14.2 14.2l4.9 4.9M19.1 4.9l-4.9 4.9M9.8 14.2l-4.9 4.9" />
                    </svg>
                    <!-- 04 Cooling Tower Icon -->
                    <svg v-else-if="currentStation.icon === 'cooling'" class="w-4.5 h-4.5 md:w-5 md:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l2-10h6l2 10H7zM9 6c0-1.5 1.5-2 1.5-3.5M13.5 6c0-1.5 1.5-2 1.5-3.5" />
                    </svg>
                    <!-- 05 Switchyard Grid Icon -->
                    <svg v-else class="w-4.5 h-4.5 md:w-5 md:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13 2L4 14h7l-1 8 9-12h-7l1-8z" />
                    </svg>
                  </div>
                  <span class="text-[11px] font-bold tracking-[0.16em] text-[#5C9A11] uppercase">
                    {{ currentStation.stepLabel }}
                  </span>
                </div>

                <!-- Editorial Description -->
                <p class="text-xs sm:text-[13.5px] lg:text-[14px] text-[#111C10]/85 leading-relaxed">
                  {{ currentStation.description }}
                </p>

                <!-- Clean Typographic Technical Specs (Desktop) -->
                <div class="hidden md:grid grid-cols-2 gap-4 mt-6 pt-5 border-t border-[#142211]/8">
                  <div v-for="spec in currentStation.specs" :key="spec.label">
                    <div class="text-[10.5px] font-medium uppercase tracking-wider text-[#5A6B58]">
                      {{ spec.label }}
                    </div>
                    <div class="text-xs lg:text-[13px] font-bold text-[#111C10] mt-0.5">
                      {{ spec.value }}
                    </div>
                  </div>
                </div>

                <!-- Substantive Action Link to Geonusa Portal -->
                <div class="mt-4 pt-3 border-t border-[#142211]/6 flex items-center justify-between">
                  <span class="text-[10px] font-mono font-medium text-[#5A6B58] uppercase tracking-wider">
                    {{ currentStation.categoryTag }}
                  </span>
                  <Link
                    :href="currentStation.actionHref"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5C9A11] hover:text-[#3F6212] transition-colors group/link"
                  >
                    <span>{{ currentStation.actionLabel }}</span>
                    <span class="text-xs transition-transform group-hover/link:translate-x-0.5 font-bold">&rarr;</span>
                  </Link>
                </div>
              </div>
            </Transition>
          </div>

          <!-- Bottom Dotted Rule + Station Title + Step Switcher -->
          <div class="pt-3 md:pt-5 border-t border-dotted border-[#142211]/20 mt-2 md:mt-0">
            <!-- Sleek Live Tour Progress Track -->
            <div class="w-full bg-[#142211]/8 h-1 rounded-full overflow-hidden mb-3">
              <div
                class="h-full bg-gradient-to-r from-[#82B82E] to-[#C9F330] rounded-full transition-all duration-150 ease-out"
                :style="{ width: `${clamp(smoothProgress * 100, 0, 100).toFixed(1)}%` }"
              ></div>
            </div>

            <Transition
              mode="out-in"
              enter-active-class="transition-all duration-180 ease-out"
              enter-from-class="opacity-0 translate-y-1"
              enter-to-class="opacity-100 translate-y-0"
              leave-active-class="transition-all duration-120 ease-in"
              leave-from-class="opacity-100 translate-y-0"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <h2
                :key="'panel-title-' + currentStation.num"
                class="font-display text-lg sm:text-xl lg:text-[23px] font-semibold tracking-tight text-[#111C10] leading-[1.16]"
              >
                {{ currentStation.titleLine1 }} <br class="hidden md:inline" />
                <span class="text-[#5C9A11]">{{ currentStation.titleLine2 }}</span>
              </h2>
            </Transition>

            <!-- Interactive Station Switcher Row -->
            <div class="flex items-center justify-between gap-2 mt-3 md:mt-5">
              <div class="flex items-center gap-1.5">
                <button
                  v-for="station in pltpStations"
                  :key="'step-btn-' + station.num"
                  type="button"
                  class="h-7 px-2.5 rounded-full text-[11px] font-bold transition-all duration-200 cursor-pointer"
                  :class="activeStationIndex === station.index
                    ? 'bg-[#C9F330] text-[#142608] shadow-xs'
                    : 'bg-white/80 text-[#5A6B58] hover:bg-white hover:text-[#111C10]'"
                  @click="jumpToStation(station.index)"
                >
                  {{ station.num }}
                </button>
              </div>

              <button
                type="button"
                class="text-[11px] font-semibold text-[#5A6B58] hover:text-[#5C9A11] transition-colors cursor-pointer px-2 py-1"
                @click="jumpToOverview"
              >
                Ikhtisar &uarr;
              </button>
            </div>
          </div>
        </aside>

        <!-- LAYER 3C (z-30): Minimal Interactive PLTP Camera Controls (Bottom Right) -->
        <div
          class="absolute bottom-3 md:bottom-6 right-4 sm:right-6 lg:right-8 z-30 flex items-center gap-1.5 bg-white/90 backdrop-blur-md rounded-full px-2.5 py-1.5 shadow-[0_8px_24px_rgba(20,38,8,0.08)] cursor-default"
          @pointerdown.stop
        >
          <span class="hidden lg:inline-flex items-center gap-1.5 pl-2 pr-1.5 text-[11px] font-medium text-[#5A6B58]">
            <svg class="w-3.5 h-3.5 text-[#5C9A11]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20M2 12h20M12 2l-3 3m3-3l3 3M12 22l-3-3m3 3l3-3M2 12l3-3m-3 3l3 3M22 12l-3-3m3 3l-3 3" />
            </svg>
            <span>Geser PLTP</span>
          </span>

          <div class="hidden lg:block w-px h-3.5 bg-[#E6ECE0]"></div>

          <button
            type="button"
            class="w-7 h-7 rounded-full flex items-center justify-center text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] transition-colors cursor-pointer text-sm font-bold"
            title="Perkecil tampilan PLTP (Tekan −)"
            aria-label="Perkecil tampilan PLTP"
            @click="adjustPltpZoom(-0.32)"
          >
            &minus;
          </button>
          <button
            type="button"
            class="w-7 h-7 rounded-full flex items-center justify-center text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] transition-colors cursor-pointer text-sm font-bold"
            title="Perbesar tampilan PLTP (Tekan +)"
            aria-label="Perbesar tampilan PLTP"
            @click="adjustPltpZoom(0.32)"
          >
            +
          </button>

          <button
            v-if="hasManualCameraOffset"
            type="button"
            class="px-2.5 h-7 rounded-full bg-[#F4FCE3] text-[#4D7C0F] hover:bg-[#C9F330] hover:text-[#142608] text-[11px] font-semibold transition-colors cursor-pointer"
            title="Kembalikan posisi kamera (Tekan Esc)"
            aria-label="Kembalikan posisi kamera"
            @click="resetPltpCameraView"
          >
            Reset
          </button>

          <div class="w-px h-3.5 bg-[#E6ECE0]"></div>

          <button
            type="button"
            class="w-7 h-7 rounded-full flex items-center justify-center text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] transition-colors cursor-pointer"
            title="Unit PLTP sebelumnya (Tekan ← atau A)"
            aria-label="Unit PLTP sebelumnya"
            @click="stepStation(-1)"
          >
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>
          <button
            type="button"
            class="w-7 h-7 rounded-full flex items-center justify-center text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] transition-colors cursor-pointer"
            title="Unit PLTP berikutnya (Tekan → atau D)"
            aria-label="Unit PLTP berikutnya"
            @click="stepStation(1)"
          >
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
      </section>
    </div>
    <!-- =======================================================================
         SECTION 2B: TENTANG GEONUSA (Pure White Canvas · Borderless Floating Portrait Cards)
         ======================================================================= -->
    <section id="tentang-geonusa" class="relative py-20 sm:py-24 lg:py-28 bg-white px-4 sm:px-6 lg:px-8 overflow-hidden">
      <div class="relative z-10 max-w-7xl mx-auto">
        <!-- Header Row: Geonusa Institute Intro + Editorial Link -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 sm:mb-12">
          <div class="flex-1 min-w-0 space-y-3.5">
            <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16] lg:whitespace-nowrap">
              Geothermal Energy Nusantara
              <span class="text-[#5C9A11]">Institute</span>
            </h2>

            <p class="text-sm sm:text-[15px] text-[#5A6B58] leading-[1.7] max-w-2xl">
              <strong class="font-semibold text-[#111C10]">Geonusa Institute</strong> adalah organisasi independen penggerak ekosistem panas bumi Indonesia melalui pendidikan, pengelolaan pengetahuan, dan advokasi kebijakan&mdash;memperkuat kedaulatan energi bersih yang bermanfaat bagi negara dan masyarakat melalui kolaborasi multipihak.
            </p>
          </div>

          <Link
            href="/about"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_6px_18px_rgba(163,217,34,0.28)] transition-all duration-200 hover:-translate-y-0.5 self-start lg:self-end shrink-0 group"
          >
            <span>Kenali GEONUSA</span>
            <span class="transition-transform duration-200 group-hover:translate-x-0.5">&rarr;</span>
          </Link>
        </div>

        <!-- 4 Full-Bleed Portrait Pillar Cards (Pure white canvas · zero borders · hover lifts title smoothly) -->
        <div
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch"
          @mouseleave="hoveredGeonusaCardIdx = null"
        >
          <button
            v-for="(card, idx) in geonusaCards"
            :key="card.title"
            type="button"
            :aria-expanded="displayGeonusaCardIdx === idx"
            class="group relative overflow-hidden rounded-[28px] bg-[#142608] min-h-[380px] sm:min-h-[410px] lg:h-[430px] p-6 flex flex-col justify-end text-left transition-all duration-500 ease-out cursor-pointer"
            :class="displayGeonusaCardIdx === idx
              ? 'shadow-[0_22px_52px_rgba(20,38,8,0.18),0_4px_14px_rgba(20,38,8,0.06)]'
              : 'shadow-[0_12px_34px_rgba(20,38,8,0.10),0_2px_8px_rgba(20,38,8,0.04)] hover:shadow-[0_20px_46px_rgba(20,38,8,0.15)]'"
            @mouseenter="hoveredGeonusaCardIdx = idx"
            @focus="activeGeonusaCardIdx = idx"
            @click="activeGeonusaCardIdx = idx"
          >
            <!-- Full-Card 3:4 Portrait Photograph -->
            <img
              :src="card.image"
              :alt="card.title"
              class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-700 ease-out group-hover:scale-105"
            />

            <!-- Resting Bottom Scrim (desktop collapsed cards preserve maximum photo clarity) -->
            <div
              class="pointer-events-none absolute inset-x-0 bottom-0 h-44 bg-gradient-to-t from-[#0A1408]/88 via-[#0A1408]/45 to-transparent transition-opacity duration-500"
              :class="displayGeonusaCardIdx === idx ? 'opacity-0' : 'opacity-0 lg:opacity-100'"
            ></div>

            <!-- Expanded Bottom Scrim (smoothly deepens behind lifted title + explanation) -->
            <div
              class="pointer-events-none absolute inset-x-0 bottom-0 h-[85%] bg-gradient-to-t from-[#0A1408]/95 via-[#0A1408]/76 to-transparent transition-opacity duration-500"
              :class="displayGeonusaCardIdx === idx ? 'opacity-100' : 'opacity-100 lg:opacity-0'"
            ></div>

            <!-- Bottom Content: Title lifts upward cleanly when explanation expands -->
            <div class="relative z-10 w-full mt-auto pt-6">
              <h3 class="font-display text-[20px] sm:text-[21px] font-medium text-white tracking-tight leading-[1.2] drop-shadow-[0_1px_6px_rgba(0,0,0,0.28)]">
                {{ card.title }}
              </h3>

              <div
                class="grid transition-[grid-template-rows] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                :class="displayGeonusaCardIdx === idx
                  ? 'grid-rows-[1fr]'
                  : 'grid-rows-[1fr] lg:grid-rows-[0fr]'"
              >
                <div class="overflow-hidden">
                  <div class="my-3 h-px w-full bg-white/25"></div>
                  <p
                    class="text-[13.5px] leading-[1.6] text-white/90 transition-opacity duration-200"
                    :class="displayGeonusaCardIdx === idx ? 'opacity-100' : 'opacity-100 lg:opacity-0'"
                  >
                    {{ card.desc }}
                  </p>
                </div>
              </div>
            </div>
          </button>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 3: GEOTHERMAL ATLAS & NATIONAL GEOTHERMAL OVERVIEW (Merged)
         ======================================================================= -->
    <section id="peta-persebaran" class="py-16 sm:py-20 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <!-- Editorial Header + CTA -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-end mb-7">
          <div class="lg:col-span-8 space-y-2.5">
            <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
              Menjelajahi Potensi Panas Bumi
              <span class="text-[#5C9A11]">dalam Satu Peta.</span>
            </h2>
            <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-2xl">
              Platform peta interaktif untuk menelusuri persebaran potensi, wilayah kerja, lapangan panas bumi, dan pembangkit listrik di seluruh kepulauan Indonesia.
            </p>
          </div>

          <div class="lg:col-span-4 flex lg:justify-end">
            <Link
              href="/atlas"
              class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_6px_18px_rgba(163,217,34,0.28)] transition-all duration-200 hover:-translate-y-0.5 group shrink-0"
            >
              <svg class="w-4 h-4 text-[#142608] transition-transform group-hover:scale-110 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                <line x1="8" y1="2" x2="8" y2="18"></line>
                <line x1="16" y1="6" x2="16" y2="22"></line>
              </svg>
              <span>Buka Geothermal Atlas</span>
              <span class="text-xs transition-transform group-hover:translate-x-0.5 font-bold">&rarr;</span>
            </Link>
          </div>
        </div>

        <!-- Integrated 4 National Key Metrics Above Atlas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
          <!-- Metric 1: 23,96 GW -->
          <div class="group relative overflow-hidden p-6 rounded-[24px] bg-white shadow-[0_6px_26px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_34px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300">
            <div class="relative z-10 pr-8">
              <div class="flex items-baseline gap-1.5">
                <span class="font-display text-2xl sm:text-[30px] font-semibold text-[#111C10] tracking-tight tabular-nums">23,96</span>
                <span class="text-sm font-semibold text-[#5C9A11]">GW</span>
              </div>
              <p class="mt-2 text-xs text-[#5A6B58] leading-snug max-w-[185px]">
                Potensi panas bumi nasional terpetakan.
              </p>
            </div>
            <svg
              class="pointer-events-none absolute -bottom-4 -right-3.5 w-24 h-24 text-[#82B82E]/14 group-hover:text-[#5C9A11]/20 group-hover:scale-105 transition-all duration-500"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="1.8"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>

          <!-- Metric 2: Installed MW -->
          <div class="group relative overflow-hidden p-6 rounded-[24px] bg-white shadow-[0_6px_26px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_34px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300">
            <div class="relative z-10 pr-8">
              <div class="flex items-baseline gap-1.5">
                <span class="font-display text-2xl sm:text-[30px] font-semibold text-[#111C10] tracking-tight tabular-nums">{{ formattedInstalledMw }}</span>
                <span class="text-sm font-semibold text-[#5C9A11]">MW</span>
              </div>
              <p class="mt-2 text-xs text-[#5A6B58] leading-snug max-w-[185px]">
                Kapasitas terpasang pembangkit beroperasi.
              </p>
            </div>
            <svg
              class="pointer-events-none absolute -bottom-4 -right-3.5 w-24 h-24 text-[#82B82E]/14 group-hover:text-[#5C9A11]/20 group-hover:scale-105 transition-all duration-500"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="1.8"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
          </div>

          <!-- Metric 3: 61 WKP -->
          <div class="group relative overflow-hidden p-6 rounded-[24px] bg-white shadow-[0_6px_26px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_34px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300">
            <div class="relative z-10 pr-8">
              <div class="flex items-baseline gap-1.5">
                <span class="font-display text-2xl sm:text-[30px] font-semibold text-[#111C10] tracking-tight tabular-nums">{{ stats.total_wkp || 61 }}</span>
                <span class="text-sm font-semibold text-[#5C9A11]">WKP</span>
              </div>
              <p class="mt-2 text-xs text-[#5A6B58] leading-snug max-w-[185px]">
                Wilayah kerja panas bumi terdata.
              </p>
            </div>
            <svg
              class="pointer-events-none absolute -bottom-4 -right-3.5 w-24 h-24 text-[#82B82E]/14 group-hover:text-[#5C9A11]/20 group-hover:scale-105 transition-all duration-500"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="1.8"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
          </div>

          <!-- Metric 4: 18 PLTP -->
          <div class="group relative overflow-hidden p-6 rounded-[24px] bg-white shadow-[0_6px_26px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_34px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300">
            <div class="relative z-10 pr-8">
              <div class="flex items-baseline gap-1.5">
                <span class="font-display text-2xl sm:text-[30px] font-semibold text-[#111C10] tracking-tight tabular-nums">{{ stats.total_power_plants || 18 }}</span>
                <span class="text-sm font-semibold text-[#5C9A11]">PLTP</span>
              </div>
              <p class="mt-2 text-xs text-[#5A6B58] leading-snug max-w-[185px]">
                Fasilitas pembangkit aktif tercatat.
              </p>
            </div>
            <svg
              class="pointer-events-none absolute -bottom-4 -right-3.5 w-24 h-24 text-[#82B82E]/14 group-hover:text-[#5C9A11]/20 group-hover:scale-105 transition-all duration-500"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="1.8"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
          </div>
        </div>

        <!-- Island Quick Filter + Dynamic Summary -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 select-none">
          <div class="inline-flex items-center p-1 bg-[#F3F6EE] rounded-full max-w-full overflow-x-auto no-scrollbar">
            <button
              v-for="group in HOME_ISLAND_GROUPS"
              :key="group.key"
              type="button"
              @click="filterRegion(group.key)"
              class="px-3.5 sm:px-4 py-1.5 rounded-full text-xs font-semibold transition-all duration-200 cursor-pointer shrink-0 whitespace-nowrap"
              :class="selectedRegion === group.key ? 'bg-white text-[#111C10] shadow-[0_2px_8px_rgba(20,38,8,0.07)] font-bold' : 'text-[#5A6B58] hover:text-[#111C10]'"
            >
              {{ group.label }}
            </button>
          </div>

          <div class="hidden sm:flex items-center gap-2 text-xs text-[#5A6B58] font-medium">
            <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E]"></span>
            <span class="font-bold text-[#111C10]">{{ regionSummary.count }} PLTP Utama</span>
            <span class="text-[#C8D4C2]">&middot;</span>
            <span class="font-bold text-[#5C9A11]">{{ regionSummary.mw }} MW</span>
            <span v-if="regionSummary.wkpCount > 0" class="text-[#C8D4C2]">&middot;</span>
            <span v-if="regionSummary.wkpCount > 0" class="text-[#5A6B58]">{{ regionSummary.wkpCount }} WKP</span>
          </div>
        </div>

        <!-- Interactive MapLibre WebGIS Container -->
        <div class="relative w-full h-[500px] sm:h-[540px] lg:h-[580px] rounded-[28px] overflow-hidden shadow-[0_14px_38px_rgba(20,38,8,0.07)] bg-[#d4e9ec]">
          <div ref="homeMapContainer" class="absolute inset-0 w-full h-full"></div>

          <!-- Top-Left: Live Status + Instant Layer Toggles (Jaringan Listrik, Polygon WKP, Geologi) -->
          <div class="absolute top-4 left-4 z-10 flex flex-wrap items-center gap-2 max-w-[calc(100%-9rem)] pointer-events-none">
            <div class="flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/94 backdrop-blur-md text-[#111C10] text-xs shadow-[0_4px_14px_rgba(20,38,8,0.08)] pointer-events-auto">
              <span class="w-2 h-2 rounded-full bg-[#82B82E] animate-pulse"></span>
              <span class="font-semibold">Geothermal Atlas Interaktif</span>
            </div>

            <button
              type="button"
              @click="toggleHomePowerGrid"
              class="pointer-events-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold backdrop-blur-md shadow-[0_4px_14px_rgba(20,38,8,0.08)] transition-all cursor-pointer"
              :class="homeLayers.powerGrid
                ? 'bg-[#C9F330] text-[#142608] font-bold'
                : 'bg-white/94 text-[#111C10] hover:bg-[#F4FCE3]'"
              title="Tampilkan / Sembunyikan Jaringan Listrik Nasional (Transmisi & Gardu Induk)"
            >
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
              </svg>
              <span>Jaringan Listrik</span>
              <span
                class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                :class="homeLayers.powerGrid ? 'bg-[#142608]/12 text-[#142608]' : 'bg-[#EEF5E4] text-[#4A6B22]'"
              >
                {{ powerGridLoading ? '...' : homeLayers.powerGrid ? 'ON' : 'OFF' }}
              </span>
            </button>

            <button
              type="button"
              @click="toggleHomeWkpPolygons"
              class="pointer-events-auto hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold backdrop-blur-md shadow-[0_4px_14px_rgba(20,38,8,0.08)] transition-all cursor-pointer"
              :class="homeLayers.wkpPolygons
                ? 'bg-[#C9F330] text-[#142608] font-bold'
                : 'bg-white/94 text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3]'"
            >
              <span class="w-2 h-2 rounded-xs bg-[#82B82E]"></span>
              <span>Polygon WKP</span>
            </button>

            <button
              type="button"
              @click="toggleHomeGeology"
              class="pointer-events-auto hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold backdrop-blur-md shadow-[0_4px_14px_rgba(20,38,8,0.08)] transition-all cursor-pointer"
              :class="homeLayers.geology
                ? 'bg-white/94 text-[#111C10]'
                : 'bg-white/75 text-[#8A998E] hover:text-[#111C10]'"
            >
              <span class="w-3 h-0 border-t-2 border-dashed border-[#ef4444]"></span>
              <span>Geologi</span>
            </button>
          </div>

          <!-- Top-Right: Basemap Switcher -->
          <div class="absolute top-4 right-14 z-10 flex items-center gap-2">
            <div class="inline-flex p-1 bg-white/94 backdrop-blur-md rounded-full text-xs shadow-[0_4px_14px_rgba(20,38,8,0.08)]">
              <button
                type="button"
                @click="switchHomeBasemap('atlas')"
                :class="[
                  'px-3 py-1 rounded-full transition-all text-xs cursor-pointer',
                  currentBasemap === 'atlas'
                    ? 'bg-[#C9F330] text-[#142608] font-semibold shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]',
                ]"
              >
                Atlas RI
              </button>
              <button
                type="button"
                @click="switchHomeBasemap('topo')"
                :class="[
                  'px-3 py-1 rounded-full transition-all text-xs cursor-pointer',
                  currentBasemap === 'topo'
                    ? 'bg-[#C9F330] text-[#142608] font-semibold shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]',
                ]"
              >
                Topografi
              </button>
              <button
                type="button"
                @click="switchHomeBasemap('satellite')"
                :class="[
                  'px-3 py-1 rounded-full transition-all text-xs cursor-pointer',
                  currentBasemap === 'satellite'
                    ? 'bg-[#C9F330] text-[#142608] font-semibold shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]',
                ]"
              >
                Satelit
              </button>
              <button
                type="button"
                @click="switchHomeBasemap('dark')"
                :class="[
                  'hidden sm:inline-flex px-3 py-1 rounded-full transition-all text-xs cursor-pointer',
                  currentBasemap === 'dark'
                    ? 'bg-[#C9F330] text-[#142608] font-semibold shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]',
                ]"
              >
                Dark
              </button>
            </div>
          </div>

          <!-- Bottom-Left: Minimalist Atlas & Grid Legend Indicator -->
          <div class="absolute bottom-4 left-4 z-10 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 px-3.5 py-2 rounded-2xl bg-white/94 backdrop-blur-md text-[#5A6B58] text-xs shadow-[0_4px_14px_rgba(20,38,8,0.08)] select-none max-w-[calc(100%-2rem)]">
            <span class="inline-flex items-center gap-1.5 font-semibold text-[#111C10]">
              <span class="w-2.5 h-2.5 rounded-full bg-[#16A34A] ring-2 ring-[#C9F330]"></span>
              Pin PLTP ({{ stats.total_power_plants || 17 }})
            </span>
            <span class="text-[#C8D4C2]">&middot;</span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-[#74c476] border border-white shadow-2xs"></span>
              WKP ({{ stats.total_wkp || 61 }})
            </span>

            <template v-if="homeLayers.powerGrid">
              <span class="text-[#C8D4C2] hidden sm:inline">&middot;</span>
              <span class="inline-flex items-center gap-2 text-[11px] font-medium text-[#111C10]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-0.5 bg-[#d62728]"></span>500 kV</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-0.5 bg-[#9467bd]"></span>275 kV</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-0.5 bg-[#1f77b4]"></span>150 kV</span>
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 bg-[#1f77b4] border border-[#222]"></span>GI</span>
              </span>
            </template>
            <template v-else>
              <span class="text-[#C8D4C2] hidden sm:inline">&middot;</span>
              <span class="text-[#5A6B58] hidden sm:inline">Klik pin PLTP atau WKP untuk detail</span>
            </template>
          </div>

          <!-- Bottom-Right: Quick Nusantara Reset when zoomed/filtered -->
          <button
            v-if="selectedRegion !== 'all'"
            type="button"
            @click="filterRegion('all')"
            class="absolute bottom-4 right-4 z-10 px-3.5 py-1.5 rounded-full bg-white/94 backdrop-blur-md text-xs font-semibold text-[#111C10] hover:bg-[#C9F330] shadow-[0_4px_14px_rgba(20,38,8,0.10)] transition-colors cursor-pointer"
          >
            Reset Nusantara
          </button>
        </div>

        <!-- Dataset Provenance Footnote -->
        <p class="mt-4 text-xs text-[#8A998E] italic flex items-center gap-2">
          <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E]/70 shrink-0"></span>
          <span>Data ditampilkan berdasarkan sumber dan periode pembaruan yang dicantumkan pada masing-masing dataset.</span>
        </p>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 4: WKP EXPLORER (Clean Pure-White Light Card Carousel)
         ======================================================================= -->
    <section id="wkp-explorer" class="py-16 sm:py-20 bg-[#F9FBF6] overflow-hidden">
      <!-- Clean Editorial Header + Controls (Aligned to max-w-7xl) -->
      <div class="px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-end mb-8">
            <div class="lg:col-span-8 space-y-2.5">
              <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
                Mengenal Wilayah Kerja
                <span class="text-[#5C9A11]">Panas Bumi Indonesia.</span>
              </h2>

              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-2xl">
                Direktori wilayah kerja panas bumi Indonesia untuk menelusuri lokasi, estimasi potensi, tahapan pengembangan, dan badan usaha pengelolanya.
              </p>
            </div>

            <div class="lg:col-span-4 flex flex-wrap items-center lg:justify-end gap-3">
              <button
                type="button"
                @click="toggleWkpAutoScroll"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-full text-xs font-medium transition-all cursor-pointer bg-white shadow-[0_4px_14px_rgba(20,38,8,0.04)] shrink-0"
                :class="
                  isWkpCarouselPaused
                    ? 'text-[#5A6B58] hover:text-[#111C10]'
                    : 'text-[#4D7C0F] bg-[#F4FCE3]'
                "
                :title="isWkpCarouselPaused ? 'Klik untuk aktifkan auto-scroll' : 'Klik untuk jeda auto-scroll'"
              >
                <span
                  class="w-1.5 h-1.5 rounded-full"
                  :class="isWkpCarouselPaused ? 'bg-[#9CA899]' : 'bg-[#82B82E] animate-pulse'"
                ></span>
                <span>{{ isWkpCarouselPaused ? 'Gulir Dijeda' : 'Gulir Otomatis' }}</span>
              </button>

              <Link
                href="/wkp"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_6px_18px_rgba(163,217,34,0.28)] transition-all duration-200 hover:-translate-y-0.5 shrink-0"
              >
                <span>Jelajahi Direktori WKP</span>
                <span>&rarr;</span>
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- Full-Viewport Edge-to-Edge Single-Row Carousel -->
      <div v-if="featuredWkps.length > 0" class="relative w-full">
        <div
          ref="wkpCarouselRef"
          class="wkp-carousel-strip w-full flex flex-nowrap gap-5 sm:gap-6 overflow-x-auto no-scrollbar pt-2 pb-8 px-4 sm:px-6 lg:px-8"
          @mouseenter="isWkpCarouselPaused = true"
          @mouseleave="isWkpCarouselPaused = false"
          @touchstart.passive="isWkpCarouselPaused = true"
          @touchend.passive="isWkpCarouselPaused = false"
        >
          <article
            v-for="(wkp, idx) in loopedWkps"
            :key="`${wkp.id}-${idx}`"
            :aria-hidden="idx >= featuredWkps.length ? 'true' : undefined"
            class="w-[300px] sm:w-[344px] shrink-0 select-none"
          >
            <Link
              :href="'/wkp/' + wkp.slug"
              :tabindex="idx >= featuredWkps.length ? -1 : undefined"
              class="h-full rounded-[28px] bg-white px-1.5 pt-1.5 pb-3.5 shadow-[0_8px_28px_rgba(20,38,8,0.045),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_18px_40px_rgba(130,184,46,0.14)] hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between group"
            >
              <div>
                <div class="relative h-[218px] sm:h-[232px] rounded-[22px] overflow-hidden bg-[#F4FCE3] shadow-[0_8px_20px_-4px_rgba(20,38,8,0.14),0_2px_6px_-1px_rgba(20,38,8,0.06)] group-hover:shadow-[0_12px_24px_-4px_rgba(20,38,8,0.18),0_4px_10px_-2px_rgba(20,38,8,0.08)] transition-shadow duration-300">
                  <img
                    v-if="wkp.image_url"
                    :src="wkp.image_url"
                    :alt="wkp.name"
                    class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                    :loading="idx < 6 ? 'eager' : 'lazy'"
                    decoding="async"
                    draggable="false"
                  />
                  <div
                    v-else
                    class="w-full h-full bg-gradient-to-br from-[#EFFAD2] via-[#F6FCEB] to-[#E4F4C4]"
                    aria-hidden="true"
                  ></div>

                  <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/92 backdrop-blur-md text-[10.5px] font-semibold text-[#111C10] shadow-xs">
                    {{ wkp.province || 'Indonesia' }}
                  </span>
                </div>

                <div class="px-3 pt-3.5">
                  <h3
                    class="font-display text-[19px] font-semibold text-[#111C10] group-hover:text-[#4D7C0F] tracking-tight leading-snug line-clamp-1 transition-colors"
                    :title="wkp.name"
                  >
                    {{ formatWkpCardTitle(wkp as unknown as Record<string, unknown>) }}
                  </h3>
                  <p
                    class="text-xs text-[#5A6B58] mt-1 line-clamp-1"
                    :title="formatWkpCardSubtitle(wkp as unknown as Record<string, unknown>)"
                  >
                    {{ formatWkpCardSubtitle(wkp as unknown as Record<string, unknown>) }}
                  </p>
                </div>
              </div>

              <div class="mx-3 pt-3 mt-3 border-t border-[#EFF3EA] flex items-center justify-between gap-3">
                <span
                  class="text-[11px] font-medium text-[#5A6B58] truncate"
                  :title="wkp.developer?.name || wkp.operator?.name || 'Ditjen EBTKE Kementerian ESDM'"
                >
                  {{ wkp.developer?.name || wkp.operator?.name || 'Ditjen EBTKE Kementerian ESDM' }}
                </span>
                <span class="w-8 h-8 rounded-full bg-[#F4FCE3] group-hover:bg-[#C9F330] text-[#4D7C0F] group-hover:text-[#142608] flex items-center justify-center shrink-0 transition-colors">
                  <svg class="w-3.5 h-3.5 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M4.5 11.5L11.5 4.5M11.5 4.5H6M11.5 4.5V10" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
            </Link>
          </article>
        </div>
      </div>

      <div v-else class="px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
          <GNEmptyState
            title="Data Wilayah Kerja Panas Bumi Sedang Diverifikasi"
            description="Data wilayah kerja panas bumi sedang dalam pembaruan berkala."
            actionText="Jelajahi Direktori WKP"
            actionHref="/wkp"
          />
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 5: KNOWLEDGE & INFORMATION (Memperluas Pengetahuan)
         ======================================================================= -->
    <section class="py-16 sm:py-20 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="max-w-3xl mb-10 space-y-2.5">
          <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
            Memperluas Pengetahuan
            <span class="text-[#5C9A11]">tentang Panas Bumi.</span>
          </h2>
          <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-2xl">
            Ruang referensi dan pembelajaran terbuka mengenai geosains, data spasial, teknologi pembangkitan, hingga pengelolaan sumber daya panas bumi.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-7">
          <!-- Pillar 1: Publikasi dan Geosains -->
          <Link href="/research" class="p-7 sm:p-8 rounded-[28px] bg-[#FAFDF7] hover:bg-white shadow-[0_6px_26px_rgba(20,38,8,0.035),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300 flex flex-col justify-between group">
            <div>
              <div class="w-12 h-12 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center mb-6">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
              </div>
              <h3 class="text-lg font-bold text-[#111C10] tracking-tight mb-2.5 group-hover:text-[#4D7C0F] transition-colors">
                Publikasi dan Geosains
              </h3>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed mb-6">
                Referensi geologi, geofisika, geokimia, serta perkembangan riset eksplorasi panas bumi.
              </p>
            </div>
            <div class="pt-4 border-t border-[#EFF3EA] flex items-center justify-between">
              <span class="text-xs sm:text-[13px] font-semibold text-[#4D7C0F]">Jelajahi Publikasi</span>
              <span class="w-8 h-8 rounded-full bg-[#F4FCE3] group-hover:bg-[#C9F330] text-[#4D7C0F] group-hover:text-[#142608] flex items-center justify-center transition-colors">
                <span class="text-xs font-bold transition-transform group-hover:translate-x-0.5">&rarr;</span>
              </span>
            </div>
          </Link>

          <!-- Pillar 2: Data Geospasial -->
          <Link href="/data" class="p-7 sm:p-8 rounded-[28px] bg-[#FAFDF7] hover:bg-white shadow-[0_6px_26px_rgba(20,38,8,0.035),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300 flex flex-col justify-between group">
            <div>
              <div class="w-12 h-12 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center mb-6">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                </svg>
              </div>
              <h3 class="text-lg font-bold text-[#111C10] tracking-tight mb-2.5 group-hover:text-[#4D7C0F] transition-colors">
                Data Geospasial
              </h3>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed mb-6">
                Kumpulan data spasial wilayah kerja, lapangan, pembangkit, dan elemen pendukung panas bumi.
              </p>
            </div>
            <div class="pt-4 border-t border-[#EFF3EA] flex items-center justify-between">
              <span class="text-xs sm:text-[13px] font-semibold text-[#4D7C0F]">Jelajahi Data</span>
              <span class="w-8 h-8 rounded-full bg-[#F4FCE3] group-hover:bg-[#C9F330] text-[#4D7C0F] group-hover:text-[#142608] flex items-center justify-center transition-colors">
                <span class="text-xs font-bold transition-transform group-hover:translate-x-0.5">&rarr;</span>
              </span>
            </div>
          </Link>

          <!-- Pillar 3: Pendidikan dan Literasi -->
          <Link href="/academy" class="p-7 sm:p-8 rounded-[28px] bg-[#FAFDF7] hover:bg-white shadow-[0_6px_26px_rgba(20,38,8,0.035),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300 flex flex-col justify-between group">
            <div>
              <div class="w-12 h-12 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center mb-6">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" />
                </svg>
              </div>
              <h3 class="text-lg font-bold text-[#111C10] tracking-tight mb-2.5 group-hover:text-[#4D7C0F] transition-colors">
                Pendidikan dan Literasi
              </h3>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed mb-6">
                Materi pembelajaran mengenai sistem panas bumi, teknologi pembangkitan, dan perkembangan industrinya.
              </p>
            </div>
            <div class="pt-4 border-t border-[#EFF3EA] flex items-center justify-between">
              <span class="text-xs sm:text-[13px] font-semibold text-[#4D7C0F]">Pelajari Panas Bumi</span>
              <span class="w-8 h-8 rounded-full bg-[#F4FCE3] group-hover:bg-[#C9F330] text-[#4D7C0F] group-hover:text-[#142608] flex items-center justify-center transition-colors">
                <span class="text-xs font-bold transition-transform group-hover:translate-x-0.5">&rarr;</span>
              </span>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 6: GEOTHERMAL INDUSTRY (Ekosistem Pengembangan Panas Bumi)
         ======================================================================= -->
    <section class="py-16 sm:py-20 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-end mb-8">
          <div class="lg:col-span-8 space-y-2.5">
            <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
              Mengenal Ekosistem Pengembangan
              <span class="text-[#5C9A11]">Panas Bumi Indonesia.</span>
            </h2>
            <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-2xl">
              Profil badan usaha dan operator yang mengelola wilayah kerja serta mengoperasikan pembangkit panas bumi di Indonesia.
            </p>
          </div>

          <div class="lg:col-span-4 flex lg:justify-end">
            <Link
              href="/organizations"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-[#F4FCE3] text-[#111C10] text-xs sm:text-sm font-semibold shadow-[0_4px_14px_rgba(20,38,8,0.05)] transition-all duration-200 shrink-0"
            >
              <span>Jelajahi Ekosistem Industri</span>
              <span class="text-[#5C9A11]">&rarr;</span>
            </Link>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          <Link
            v-for="player in industryPlayers"
            :key="player.name"
            href="/organizations"
            class="p-6 sm:p-7 rounded-[26px] bg-white shadow-[0_6px_24px_rgba(20,38,8,0.035),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300 flex flex-col justify-between group"
          >
            <div>
              <div class="flex items-center justify-between gap-3 mb-3.5">
                <span class="px-2.5 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-semibold text-[11px]">
                  {{ player.category }}
                </span>
                <span class="text-[11px] font-medium text-[#8A998E]">
                  {{ player.roleTag }}
                </span>
              </div>
              <h3 class="text-sm sm:text-[15px] font-bold text-[#111C10] group-hover:text-[#4D7C0F] transition-colors">
                {{ player.name }}
              </h3>
              <p class="text-xs text-[#5A6B58] mt-2 leading-relaxed">
                {{ player.description }}
              </p>
            </div>
            <div class="mt-4 pt-3.5 border-t border-[#EFF3EA] flex items-center justify-between text-xs">
              <span class="text-[#5A6B58] truncate pr-2">{{ player.highlight }}</span>
              <span class="w-7 h-7 rounded-full bg-[#F4FCE3] group-hover:bg-[#C9F330] text-[#4D7C0F] group-hover:text-[#142608] flex items-center justify-center shrink-0 transition-colors">
                <span class="text-xs font-bold transition-transform group-hover:translate-x-0.5">&rarr;</span>
              </span>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 7: CLOSING SECTION (Potensi Indonesia Layak Dikenal Lebih Dekat)
         ======================================================================= -->
    <section class="py-16 sm:py-20 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="rounded-[32px] bg-gradient-to-br from-[#F4FCE3] via-[#FAFDF4] to-white p-8 sm:p-12 lg:p-14 relative overflow-hidden shadow-[0_12px_40px_rgba(130,184,46,0.10)]">
          <!-- Subtle Botanical Topographic Contour Accent -->
          <svg
            class="absolute right-0 top-0 h-full w-80 text-[#82B82E]/[0.14] pointer-events-none hidden md:block"
            viewBox="0 0 320 320"
            fill="none"
            aria-hidden="true"
          >
            <circle cx="280" cy="160" r="90" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="140" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="190" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="240" stroke="currentColor" stroke-width="1.5" />
          </svg>

          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8 relative z-10">
            <div class="max-w-2xl space-y-3">
              <div class="inline-flex flex-wrap items-center gap-x-2 gap-y-0.5 max-w-full text-xs">
                <span class="font-bold text-[#142608]">GEONUSA Institute</span>
                <span class="hidden sm:inline text-[#C8D4C2]">&middot;</span>
                <span class="italic font-medium text-[#5C9A11]">Mendekatkan Potensi pada Pemiliknya.</span>
              </div>

              <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
                Potensi Indonesia Layak
                <span class="text-[#5C9A11]">Dikenal Lebih Dekat.</span>
              </h2>

              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-xl">
                Jelajahi peta interaktif dan direktori wilayah kerja untuk mengenal sumber daya panas bumi Nusantara.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-3.5 shrink-0">
              <Link
                href="/atlas"
                class="inline-flex items-center gap-2.5 px-5 py-3 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] font-semibold text-xs sm:text-sm shadow-[0_6px_18px_rgba(163,217,34,0.3)] transition-all duration-200 hover:-translate-y-0.5"
              >
                <svg class="w-4 h-4 text-[#142608]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                  <line x1="8" y1="2" x2="8" y2="18"></line>
                  <line x1="16" y1="6" x2="16" y2="22"></line>
                </svg>
                <span>Buka Geothermal Atlas</span>
                <span class="font-bold text-xs">&rarr;</span>
              </Link>

              <Link
                href="/wkp"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white hover:bg-[#F4FCE3] text-[#111C10] font-semibold text-xs sm:text-sm shadow-[0_4px_14px_rgba(20,38,8,0.06)] transition-all duration-200"
              >
                <span>Jelajahi WKP Explorer</span>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

<style scoped>

/* ========= PLTP MOTION ANIMATION KEYFRAMES ========= */

/* Stationary unit tracker: GPU-accelerated, opacity driven cleanly by scroll progress */
.pltp-tracker-container {
  will-change: transform, opacity;
}

.pltp-tracker-capsule-wrap {
  margin-bottom: 2px;
}

.pltp-tracker-ping {
  animation: trackerPing 2.4s cubic-bezier(0, 0, 0.2, 1) infinite;
}

@keyframes trackerPing {
  0% { transform: scale(1); opacity: 0.6; }
  75%, 100% { transform: scale(2.2); opacity: 0; }
}

/* Ultra-HD 4K Island crisp texture preservation */
.pltp-island-img {
  image-rendering: -webkit-optimize-contrast;
  image-rendering: crisp-edges;
}

/* Induced-Draft Cooling Tower Fan Rotors (Physical Mechanical Rotation at 4K) */
.pltp-fan-housing {
  position: absolute;
  width: 114px;
  height: 114px;
  transform: translate(-50%, -50%) scaleY(0.54);
  pointer-events: none;
  opacity: 0.58;
  mix-blend-mode: multiply;
}

.pltp-fan-rotor {
  width: 100%;
  height: 100%;
  animation: fanRotorSpin 0.32s linear infinite;
  transform-origin: 50% 50%;
}

.pltp-fan-rotor-speed2 {
  animation-duration: 0.28s;
}

.pltp-fan-rotor-speed3 {
  animation-duration: 0.35s;
}

.pltp-fan-rotor-speed4 {
  animation-duration: 0.30s;
}

@keyframes fanRotorSpin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
