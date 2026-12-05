<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  wkp: any
  relatedWkps: any[]
}>()

type TabGroupKey = 'overview' | 'region' | 'facilities' | 'society' | 'learning' | 'research'

const mapTabParamToGroup = (param: string | null): TabGroupKey => {
  if (!param) return 'overview'
  const mapping: Record<string, TabGroupKey> = {
    overview: 'overview',
    region: 'region',
    geographic: 'region',
    geoscience: 'region',
    exploration: 'region',
    facilities: 'facilities',
    wells: 'facilities',
    infrastructure: 'facilities',
    power_plants: 'facilities',
    timeline: 'facilities',
    society: 'society',
    community: 'society',
    csr: 'society',
    environment: 'society',
    learning: 'learning',
    research: 'research',
  }
  return mapping[param] || 'overview'
}

const activeGroup = ref<TabGroupKey>(
  typeof window !== 'undefined'
    ? mapTabParamToGroup(new URLSearchParams(window.location.search).get('tab'))
    : 'overview'
)

const selectedLearningLevel = ref<number>(1)
const showAllVillages = ref<boolean>(false)
const webglUnavailable = ref<boolean>(false)
const miniMapContainer = ref<HTMLDivElement | null>(null)
let miniMap: maplibregl.Map | null = null

const formatNum = (val: number | string | null | undefined, maxDecimals = 1): string => {
  if (val === null || val === undefined || val === '') return '—'
  const num = typeof val === 'string' ? parseFloat(val) : val
  if (isNaN(num)) return '—'
  return new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: 0,
    maximumFractionDigits: maxDecimals,
  }).format(num)
}

const formatIdr = (val: number | string | null | undefined): string => {
  if (!val) return '—'
  const num = typeof val === 'string' ? parseFloat(val) : val
  if (isNaN(num)) return '—'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(num)
}

const formatCoordLabel = (val: number | string | null | undefined, isLat: boolean): string => {
  if (val === null || val === undefined || val === '') return '—'
  const num = Number(val)
  if (isNaN(num)) return '—'
  const dir = isLat ? (num < 0 ? 'LS' : 'LU') : (num < 0 ? 'BB' : 'BT')
  return `${Math.abs(num).toFixed(4).replace('.', ',')}° ${dir}`
}

const safeExternalUrl = (raw: string | null | undefined): string | null => {
  if (!raw || typeof raw !== 'string') return null
  try {
    const parsed = new URL(raw)
    if (parsed.protocol === 'https:' || parsed.protocol === 'http:') {
      return parsed.href
    }
  } catch {
    return null
  }
  return null
}

const fullName = computed(() => {
  const name = props.wkp.name || ''
  if (name.toUpperCase().startsWith('WKP ')) {
    return name.replace(/^WKP\s+/i, 'Wilayah Kerja Panas Bumi ')
  }
  if (!name.toLowerCase().includes('wilayah kerja')) {
    return `Wilayah Kerja Panas Bumi ${name}`
  }
  return name
})

const shortRelatedName = (name: string): string => {
  const raw = String(name || '').trim()
  const m = raw.match(/^(.*?)\s*\(([^)]+)\)\s*$/)
  if (m) {
    const base = m[1].trim()
    const inner = m[2].trim()
    if (base.toLowerCase().includes(inner.toLowerCase())) return base.replace(/\s*-\s*/g, ' – ')
    return (/^wkp\b/i.test(inner) ? inner : `WKP ${inner}`).replace(/\s*-\s*/g, ' – ')
  }
  return raw.replace(/\s*-\s*/g, ' – ')
}

const heroDisplayTitle = computed(() => {
  const shortened = shortRelatedName(props.wkp.name || '')
    .replace(/^WKP\s+/i, '')
    .trim()
  return shortened || 'Nusantara'
})

const heroWordmarkClass = computed(() => {
  const len = heroDisplayTitle.value.length
  if (len <= 8) return 'text-[17vw] sm:text-[14.5vw] lg:text-[154px]'
  if (len <= 14) return 'text-[12.5vw] sm:text-[11vw] lg:text-[122px]'
  if (len <= 20) return 'text-[9.5vw] sm:text-[8.5vw] lg:text-[96px]'
  return 'text-[7.8vw] sm:text-[6.8vw] lg:text-[78px]'
})

const statusLabel = computed(() => {
  const map: Record<string, string> = {
    operation: 'Operasi Komersial',
    construction: 'Konstruksi Pembangkit',
    development: 'Pengembangan Lapangan',
    exploration: 'Eksplorasi Aktif',
    feasibility_study: 'Studi Kelayakan',
    preliminary_survey: 'Survei Pendahuluan',
    identification: 'Penetapan & Penawaran',
    inactive: 'Tidak Aktif',
  }
  return map[props.wkp.development_status] || props.wkp.development_status_label || 'Aktif'
})

const governanceScheme = computed(() => {
  const phase = String(props.wkp.project_phase || '')
  const m = phase.match(/Status:\s*([^)]+)/i)
  return m ? m[1].trim() : 'Ketetapan WKP Nasional'
})

const isGovOpen = computed(() => {
  const devType = props.wkp.developer?.type
  const devName = String(props.wkp.developer?.name || '')
  return devType === 'government' || devName.includes('Pemerintah') || !props.wkp.developer
})

const installedMw = computed(() =>
  (props.wkp.power_plants || [])
    .filter((p: any) => p.status === 'operational')
    .reduce((sum: number, p: any) => sum + (Number(p.installed_capacity_mw) || 0), 0)
)

const estimatedMwe = computed(() => Number(props.wkp.estimated_potential_mwe) || 0)
const provenMwe = computed(() => Number(props.wkp.proven_potential_mwe) || 0)

const secondaryRatioPct = computed(() => {
  const denom = Math.max(estimatedMwe.value, provenMwe.value, installedMw.value, 1)
  const val = installedMw.value > 0 ? installedMw.value : provenMwe.value
  if (!val) return 0
  return Math.min(100, Math.max(10, Math.round((val / denom) * 100)))
})

const householdEquivalent = computed(() => {
  const basis = installedMw.value > 0 ? installedMw.value : (provenMwe.value > 0 ? provenMwe.value : estimatedMwe.value)
  if (!basis) return null
  return formatNum(Math.round(basis * 1000), 0)
})

const villageList = computed<string[]>(() => {
  const raw = props.wkp.community_profile?.nearby_villages
  if (!raw) return []
  if (Array.isArray(raw)) return raw.filter(Boolean)
  if (typeof raw === 'string') {
    try {
      const parsed = JSON.parse(raw)
      if (Array.isArray(parsed)) return parsed.filter(Boolean)
    } catch {
      return raw.split(',').map((s) => s.trim()).filter(Boolean)
    }
  }
  return []
})

const polygonVertexCount = computed<number>(() => {
  if (!props.wkp.geometry) return 0
  try {
    const geom = typeof props.wkp.geometry === 'string' ? JSON.parse(props.wkp.geometry) : props.wkp.geometry
    const ring = geom?.coordinates?.[0]
    return Array.isArray(ring) ? Math.max(0, ring.length - 1) : 0
  } catch {
    return 0
  }
})

const svgPolygonPreview = computed(() => {
  if (!props.wkp.geometry) return null
  try {
    const geom = typeof props.wkp.geometry === 'string' ? JSON.parse(props.wkp.geometry) : props.wkp.geometry
    const ring: number[][] = geom?.coordinates?.[0]
    if (!Array.isArray(ring) || ring.length < 3) return null
    const lngs = ring.map((p) => p[0])
    const lats = ring.map((p) => p[1])
    const minLng = Math.min(...lngs)
    const maxLng = Math.max(...lngs)
    const minLat = Math.min(...lats)
    const maxLat = Math.max(...lats)
    const spanLng = Math.max(maxLng - minLng, 0.01)
    const spanLat = Math.max(maxLat - minLat, 0.01)
    const pad = 28
    const w = 320
    const h = 210
    const scale = Math.min((w - pad * 2) / spanLng, (h - pad * 2) / spanLat)
    const offsetX = (w - spanLng * scale) / 2
    const offsetY = (h - spanLat * scale) / 2
    const pts = ring.map(([lng, lat]) => {
      const x = offsetX + (lng - minLng) * scale
      const y = h - (offsetY + (lat - minLat) * scale)
      return `${x.toFixed(1)},${y.toFixed(1)}`
    })
    const cx = offsetX + (Number(props.wkp.longitude) - minLng) * scale
    const cy = h - (offsetY + (Number(props.wkp.latitude) - minLat) * scale)
    return {
      points: pts.join(' '),
      cx: Math.min(w - 16, Math.max(16, cx)),
      cy: Math.min(h - 16, Math.max(16, cy)),
    }
  } catch {
    return null
  }
})

const lifecycleStages = computed(() => {
  const s = props.wkp.development_status
  let currentIdx = 0
  if (s === 'identification' || s === 'preliminary_survey') currentIdx = 0
  else if (s === 'exploration' || s === 'feasibility_study') currentIdx = 1
  else if (s === 'development' || s === 'construction') currentIdx = 2
  else if (s === 'operation') currentIdx = 3

  return [
    { step: '01', title: 'Survei & Penetapan', active: currentIdx >= 0, current: currentIdx === 0 },
    { step: '02', title: 'Eksplorasi & Uji Cadangan', active: currentIdx >= 1, current: currentIdx === 1 },
    { step: '03', title: 'Pengembangan Lapangan', active: currentIdx >= 2, current: currentIdx === 2 },
    { step: '04', title: 'Operasi Komersial', active: currentIdx >= 3, current: currentIdx === 3 },
  ]
})

const tectonicSetting = computed(() => {
  const isl = props.wkp.island || ''
  const prov = props.wkp.province || ''
  if (isl === 'Sumatera') return `Busur Vulkanik Bukit Barisan & Sistem Sesar Sumatera (${prov})`
  if (isl === 'Jawa') return `Busur Vulkanik Kuarter Sunda – Koridor ${prov}`
  if (isl === 'Bali') return 'Busur Vulkanik Sunda Timur – Kompleks Kaldera Bali Tengah'
  if (isl === 'Nusa Tenggara') return `Busur Kepulauan Vulkanik Sunda Kecil – Banda (${prov})`
  if (isl === 'Sulawesi') return `Busur Magmatik Sangihe–Minahasa & Tektonik Aktif ${prov}`
  if (isl === 'Maluku') return `Busur Vulkanik Aktif Halmahera–Banda (${prov})`
  return `Sabuk Gunung Api Kuarter Nusantara (${prov})`
})

const manifestationTypeLabel = (t: string | null | undefined): string => {
  const map: Record<string, string> = {
    hot_spring: 'Mata Air Panas',
    fumarole: 'Fumarol Uap',
    solfatara: 'Solfatara Belerang',
    mud_pool: 'Kawah Lumpur Panas',
    steaming_ground: 'Tanah Beruap Termal',
    crater_lake: 'Danau Kawah Hidrotermal',
  }
  return map[String(t || '').toLowerCase()] || String(t || 'Manifestasi Termal')
}

// Authentic real-world photographs anchored to every single menu tab
const geoscienceVisual = computed(() => {
  if (props.wkp.image_url) {
    return {
      src: props.wkp.image_url,
      caption: props.wkp.image_caption || `Bentang Alam & Sistem Panas Bumi ${props.wkp.name}`,
    }
  }
  const isl = props.wkp.island || ''
  if (isl === 'Sumatera') {
    return {
      src: '/images/wkp/wkp-sibayak.jpg',
      caption: 'Morfologi Gunung Api Aktif pada Koridor Busur Vulkanik Sumatera',
    }
  }
  if (isl === 'Bali' || isl === 'Nusa Tenggara') {
    return {
      src: '/images/wkp/wkp-sembalun.jpg',
      caption: 'Lembah Kaldera & Sistem Vulkanik Busur Sunda Kecil',
    }
  }
  if (isl === 'Sulawesi' || isl === 'Maluku') {
    return {
      src: '/images/wkp/wkp-sokoria.jpg',
      caption: 'Sistem Hidrotermal Busur Kepulauan Vulkanik Indonesia Timur',
    }
  }
  return {
    src: '/images/wkp/wkp-tangkuban-perahu.jpg',
    caption: 'Manifestasi Kawah & Aktivitas Hidrotermal Busur Vulkanik Jawa',
  }
})

const facilitiesVisual = computed(() => {
  if (installedMw.value > 0 && props.wkp.image_url) {
    return {
      src: props.wkp.image_url,
      caption: props.wkp.image_caption || `Fasilitas Pembangkitan ${props.wkp.name}`,
    }
  }
  const isl = props.wkp.island || ''
  if (isl === 'Sumatera') {
    return {
      src: '/images/pltp/pltp-muara-laboh.jpg',
      caption: 'Referensi Rekayasa PLTP & Jaringan Pipa Uap Rendah-Jejak-Lahan di Sumatera',
    }
  }
  if (isl === 'Sulawesi' || isl === 'Maluku' || isl === 'Nusa Tenggara') {
    return {
      src: '/images/pltp/pltp-lahendong.jpg',
      caption: 'Referensi Infrastruktur Pembangkitan Panas Bumi Terintegrasi Jaringan Regional',
    }
  }
  return {
    src: '/images/pltp/pltp-wayang-windu.jpg',
    caption: 'Referensi Tata Letak PLTP & Pipa Uap di Tengah Kawasan Hutan Pegunungan',
  }
})

const societyVisual = computed(() => {
  const isl = props.wkp.island || ''
  if (isl === 'Bali' || isl === 'Nusa Tenggara' || isl === 'Sulawesi' || isl === 'Maluku') {
    return {
      src: '/images/wkp/wkp-sembalun.jpg',
      caption: 'Koeksistensi Pertanian Masyarakat & Kawasan Penyangga Lereng Vulkanik',
    }
  }
  return {
    src: '/images/pltp/pltp-dieng.jpg',
    caption: 'Harmoni Pertanian Dataran Tinggi Masyarakat Lokal & Pipa Panas Bumi Siklus Tertutup',
  }
})

const learningVisual = computed(() => {
  const lvl = selectedLearningLevel.value
  if (lvl === 1) {
    return {
      src: props.wkp.image_url || '/images/wkp/wkp-sibayak.jpg',
      caption: `Level 01 · Asal-Usul Panas Bumi Alami pada ${props.wkp.name}`,
    }
  }
  if (lvl === 2) {
    return {
      src: '/images/wkp/wkp-tangkuban-perahu.jpg',
      caption: 'Level 02 · Investigasi Geologi, Geokimia & Geofisika (3G) Bawah Permukaan',
    }
  }
  if (lvl === 3) {
    return {
      src: '/images/pltp/pltp-kamojang.jpg',
      caption: 'Level 03 · Konversi Uap Panas Bumi Menjadi Listrik Bersih Beban Dasar 24/7',
    }
  }
  return {
    src: '/images/wkp/wkp-arjuno-welirang.jpg',
    caption: 'Level 04 · Pelestarian Hutan Lindung, Tata Air & Pemberdayaan Desa Penyangga',
  }
})

const relatedFallbackPhoto = (rel: any): string => {
  if (rel.image_url) return rel.image_url
  const isl = rel.island || ''
  if (isl === 'Sumatera') return '/images/wkp/wkp-sibayak.jpg'
  if (isl === 'Bali' || isl === 'Nusa Tenggara') return '/images/wkp/wkp-sembalun.jpg'
  if (isl === 'Sulawesi' || isl === 'Maluku') return '/images/wkp/wkp-sokoria.jpg'
  return '/images/wkp/wkp-ciremai.jpg'
}

const researchPapers = computed(() => props.wkp.research_publications || props.wkp.research || [])
const learningList = computed(() => props.wkp.learning_modules || [])
const currentLearningModule = computed(
  () => learningList.value.find((m: any) => Number(m.level) === selectedLearningLevel.value) || learningList.value[0] || null
)

const tabGroups: { id: TabGroupKey; label: string }[] = [
  { id: 'overview', label: 'Ringkasan' },
  { id: 'region', label: 'Wilayah & Geosains' },
  { id: 'facilities', label: 'Fasilitas & Rekayasa' },
  { id: 'society', label: 'Masyarakat & Lingkungan' },
  { id: 'learning', label: 'Edukasi Panas Bumi' },
  { id: 'research', label: 'Riset & Legalitas' },
]

const scrollToContent = () => {
  const el = document.getElementById('wkp-intelligence-section')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth' })
  }
}

onMounted(() => {
  if (!miniMapContainer.value || !props.wkp.latitude || !props.wkp.longitude) return

  const style = {
    version: 8,
    glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
    sources: {
      'topo-tiles': {
        type: 'raster',
        tiles: [
          'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        ],
        tileSize: 256,
        attribution: '&copy; Esri, USGS',
      },
    },
    layers: [
      {
        id: 'topo-tiles-layer',
        type: 'raster',
        source: 'topo-tiles',
        minzoom: 0,
        maxzoom: 18,
      },
    ],
  }

  try {
    miniMap = new maplibregl.Map({
      container: miniMapContainer.value,
      style: style as any,
      center: [Number(props.wkp.longitude), Number(props.wkp.latitude)],
      zoom: 10.2,
      minZoom: 4.5,
      maxBounds: [[94.0, -11.5], [141.5, 6.5]],
      interactive: true,
    })

    miniMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right')

    miniMap.on('load', () => {
      miniMap?.resize()
      setTimeout(() => miniMap?.resize(), 200)

      if (props.wkp.geometry) {
        try {
          const geojson = typeof props.wkp.geometry === 'string' ? JSON.parse(props.wkp.geometry) : props.wkp.geometry
          miniMap?.addSource('wkp-poly', {
            type: 'geojson',
            data: {
              type: 'Feature',
              geometry: geojson,
              properties: {},
            },
          })

          miniMap?.addLayer({
            id: 'wkp-poly-fill',
            type: 'fill',
            source: 'wkp-poly',
            paint: {
              'fill-color': '#82B82E',
              'fill-opacity': 0.25,
            },
          })

          miniMap?.addLayer({
            id: 'wkp-poly-line',
            type: 'line',
            source: 'wkp-poly',
            paint: {
              'line-color': '#5C9A11',
              'line-width': 2.4,
            },
          })

          if (geojson.coordinates && geojson.coordinates[0]) {
            const coords = geojson.coordinates[0]
            let minLng = coords[0][0], maxLng = coords[0][0]
            let minLat = coords[0][1], maxLat = coords[0][1]
            coords.forEach((pt: number[]) => {
              minLng = Math.min(minLng, pt[0])
              maxLng = Math.max(maxLng, pt[0])
              minLat = Math.min(minLat, pt[1])
              maxLat = Math.max(maxLat, pt[1])
            })
            miniMap?.fitBounds([[minLng, minLat], [maxLng, maxLat]], {
              padding: 36,
              maxZoom: 11.8,
            })
          }
        } catch {
          // Ignore malformed geometry
        }
      }

      const popupNode = document.createElement('div')
      popupNode.className = 'p-1 text-xs font-bold text-[#111C10]'
      popupNode.textContent = props.wkp.name

      if (miniMap) {
        new maplibregl.Marker({ color: '#65A30D' })
          .setLngLat([Number(props.wkp.longitude), Number(props.wkp.latitude)])
          .setPopup(new maplibregl.Popup().setDOMContent(popupNode))
          .addTo(miniMap)
      }
    })
  } catch {
    webglUnavailable.value = true
  }
})

onUnmounted(() => {
  miniMap?.remove()
})
</script>

<template>
  <Head :title="`${fullName} — GEONUSA`" />

  <PublicLayout>
    <!-- ═══════════════════════════════════════════════════════════════════════
         SECTION 1: FULL-BLEED WKP HERO SECTION (Beranda Architecture + WKP Identity)
         ═══════════════════════════════════════════════════════════════════════ -->
    <section
      class="relative h-[100dvh] min-h-[640px] max-h-[960px] w-full flex flex-col justify-between overflow-hidden bg-[#0A261E] text-white select-none"
    >
      <!-- Layer 0: Full-Bleed Authentic WKP Photograph or Atmospheric Volcanic Contours -->
      <div class="absolute inset-0 z-0">
        <img
          v-if="wkp.image_url"
          :src="wkp.image_url"
          :alt="wkp.image_caption || fullName"
          class="w-full h-full object-cover object-center scale-[1.015] transition-transform duration-700 ease-out"
        />
        <div
          v-else
          class="relative w-full h-full bg-gradient-to-br from-[#071D15] via-[#0F3523] to-[#1D542E]"
        >
          <div class="absolute -top-24 -right-24 w-[620px] h-[620px] rounded-full bg-[#C9F330]/12 blur-3xl pointer-events-none"></div>
          <div class="absolute -bottom-32 -left-24 w-[520px] h-[520px] rounded-full bg-emerald-400/10 blur-3xl pointer-events-none"></div>
          <svg
            class="absolute inset-0 w-full h-full text-[#C9F330]/[0.08] pointer-events-none"
            viewBox="0 0 1200 720"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
          >
            <circle cx="600" cy="400" r="140" stroke="currentColor" stroke-width="1.4" />
            <circle cx="600" cy="400" r="240" stroke="currentColor" stroke-width="1.2" />
            <circle cx="600" cy="400" r="350" stroke="currentColor" stroke-width="1.1" />
            <circle cx="600" cy="400" r="470" stroke="currentColor" stroke-width="1" />
            <circle cx="600" cy="400" r="600" stroke="currentColor" stroke-width="0.9" />
          </svg>
        </div>
      </div>

      <!-- Subtle Editorial Vignettes (Preserves Crisp Natural Colors at Mid-Sky While Securing Contrast) -->
      <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-[#061812]/48 via-[#061812]/16 to-transparent pointer-events-none z-[5]"></div>
      <div class="absolute inset-x-0 bottom-0 h-[54%] bg-gradient-to-t from-[#061812]/82 via-[#061812]/32 via-50% to-transparent pointer-events-none z-[5]"></div>

      <!-- Layer 1 Top Bar: Floating Breadcrumb & Live Operational Pill (Cleared Below Fixed Navbar) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto pt-22 sm:pt-26 px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3">
        <nav class="inline-flex items-center gap-2 text-xs font-medium text-white/95 bg-[#0A2217]/35 backdrop-blur-xl px-4 py-1.5 rounded-full border border-white/20 shadow-sm">
          <Link href="/" class="hover:text-[#C9F330] transition-colors">Beranda</Link>
          <span class="text-white/40">/</span>
          <Link href="/wkp" class="hover:text-[#C9F330] transition-colors">Direktori WKP</Link>
          <span class="text-white/40">/</span>
          <span class="text-white font-semibold truncate max-w-[160px] sm:max-w-xs">{{ heroDisplayTitle }}</span>
        </nav>

        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#0A2217]/35 backdrop-blur-xl border border-white/20 text-xs font-semibold text-white shadow-sm">
          <span class="w-2 h-2 rounded-full bg-[#C9F330] shadow-[0_0_8px_rgba(201,243,48,0.8)]"></span>
          <span>{{ statusLabel }}</span>
          <span class="hidden sm:inline text-white/45">&middot;</span>
          <span class="hidden sm:inline text-white/85 font-medium">{{ wkp.province }}</span>
        </div>
      </div>

      <!-- Layer 2 Center Sky Wordmark (Monumental Interactive Typography Matching Beranda) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col items-center justify-center my-auto py-4 text-center pointer-events-none">
        <span class="mb-3 sm:mb-4 inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#061812]/38 backdrop-blur-md border border-white/20 text-[10.5px] sm:text-xs font-mono uppercase tracking-[0.2em] text-white/95 shadow-sm">
          {{ wkp.code || 'WKP-' + wkp.id }} &middot; {{ formatCoordLabel(wkp.latitude, true) }} &middot; {{ formatCoordLabel(wkp.longitude, false) }}
        </span>

        <h1
          :class="[
            heroWordmarkClass,
            'font-hero-wordmark font-bold text-white tracking-[-0.045em] leading-[0.92] select-none drop-shadow-[0_6px_34px_rgba(6,21,16,0.52)]'
          ]"
        >
          <span
            v-for="(word, wIdx) in heroDisplayTitle.split(' ')"
            :key="wIdx"
            class="inline-block whitespace-nowrap"
          >
            <span
              v-for="(char, cIdx) in word.split('')"
              :key="cIdx"
              class="inline-block pointer-events-auto transition-colors duration-200 ease-out cursor-pointer hover:text-[#C9F330]"
            >{{ char }}</span>
            <span v-if="wIdx < heroDisplayTitle.split(' ').length - 1">&nbsp;</span>
          </span>
        </h1>
      </div>

      <!-- Layer 3 Bottom Editorial Horizon (Formal Designation + Clean Actions + Quick Telemetry HUD) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-14 sm:pb-16 lg:pb-20">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
          <!-- Bottom-Left: Full Legal Name & CTAs -->
          <div class="max-w-2xl space-y-4">
            <div class="space-y-1.5">
              <p class="text-xs sm:text-[13px] font-medium text-[#C9F330] tracking-wide flex items-center gap-2">
                <span class="w-1.5 h-1.5 rounded-full bg-[#C9F330]"></span>
                <span>{{ wkp.island || 'Kepulauan Nusantara' }}{{ wkp.regency ? ' · ' + wkp.regency : '' }}</span>
              </p>
              <h2 class="font-display text-xl sm:text-2xl lg:text-[26px] font-medium text-white tracking-[-0.015em] leading-snug drop-shadow-[0_2px_10px_rgba(0,0,0,0.45)]">
                {{ fullName }}
              </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3">
              <Link
                :href="`/atlas?search=${encodeURIComponent(wkp.name)}`"
                class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_8px_24px_rgba(201,243,48,0.28)] transition-all duration-200 hover:-translate-y-0.5 group"
              >
                <span>Buka di Geothermal Atlas</span>
                <svg class="w-4 h-4 text-[#142608] transition-transform duration-200 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
              </Link>

              <button
                type="button"
                @click="scrollToContent"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-md text-white text-xs sm:text-sm font-medium border border-white/30 transition-all duration-200 cursor-pointer"
              >
                <span>Detail Konsesi</span>
                <svg class="w-4 h-4 text-white/85" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
            </div>
          </div>

          <!-- Bottom-Right: Clean Frosted Key Metrics Bar & Authentic Photo Credit -->
          <div class="hidden md:flex flex-col items-end gap-2 shrink-0">
            <div class="inline-flex items-center divide-x divide-white/15 rounded-2xl bg-[#0A2217]/42 backdrop-blur-xl border border-white/20 px-5 py-3 text-left shadow-[0_12px_32px_rgba(0,0,0,0.18)]">
              <div class="pr-5">
                <span class="block text-[10px] uppercase tracking-wider text-white/65 font-semibold">
                  {{ installedMw > 0 ? 'Terpasang' : 'Potensi Teruji' }}
                </span>
                <span class="font-display text-lg font-semibold text-white tabular-nums">
                  {{ installedMw > 0 ? formatNum(installedMw) : formatNum(wkp.proven_potential_mwe) }}
                  <span class="text-xs font-semibold text-[#C9F330]">{{ installedMw > 0 ? 'MW' : (wkp.proven_potential_mwe ? 'MWe' : '') }}</span>
                </span>
              </div>
              <div class="px-5">
                <span class="block text-[10px] uppercase tracking-wider text-white/65 font-semibold">Estimasi</span>
                <span class="font-display text-lg font-semibold text-white tabular-nums">
                  {{ formatNum(wkp.estimated_potential_mwe) }}
                  <span v-if="wkp.estimated_potential_mwe" class="text-xs font-semibold text-[#C9F330]">MWe</span>
                </span>
              </div>
              <div class="pl-5">
                <span class="block text-[10px] uppercase tracking-wider text-white/65 font-semibold">Luas Area</span>
                <span class="font-display text-lg font-semibold text-white tabular-nums">
                  {{ formatNum(wkp.area_km2) }}
                  <span v-if="wkp.area_km2" class="text-xs font-semibold text-[#C9F330]">km²</span>
                </span>
              </div>
            </div>

            <p v-if="wkp.image_caption" class="text-[11px] text-white/75 text-right max-w-sm truncate">
              {{ wkp.image_caption }}
            </p>
          </div>
        </div>
      </div>

      <!-- Subtle Feathered Glass-Mist Seam Blending Into #F9FBF6 Page Canvas -->
      <div class="absolute inset-x-0 bottom-0 z-20 pointer-events-none overflow-hidden h-14 sm:h-16 md:h-20">
        <div
          class="absolute inset-0"
          style="backdrop-filter: blur(8px) saturate(130%); -webkit-backdrop-filter: blur(8px) saturate(130%); mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%);"
        ></div>
        <div
          class="absolute inset-0"
          style="background: linear-gradient(to bottom, transparent 0%, transparent 45%, rgba(249,251,246,0.45) 75%, #F9FBF6 100%);"
        ></div>
      </div>
    </section>

    <div class="px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8">
      <div class="w-full">
        <!-- ═════════ CLEAN 5-COLUMN SUMMARY BAR (Pure White & Logo Green) ═════════ -->
        <section
          id="wkp-intelligence-section"
          class="max-w-7xl mx-auto rounded-[24px] bg-white shadow-[0_8px_32px_rgba(20,38,8,0.05)] grid grid-cols-2 lg:grid-cols-5 divide-x divide-y lg:divide-y-0 divide-[#EFF3EA] overflow-hidden"
        >
          <div class="p-5 sm:p-6">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D827A] block">Status Konsesi</span>
            <p class="mt-2 text-base sm:text-lg font-bold text-[#111C10] leading-snug">{{ statusLabel }}</p>
            <p class="mt-1 text-xs font-medium text-[#5C9A11]">{{ governanceScheme }}</p>
          </div>

          <div class="p-5 sm:p-6">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D827A] block">
              {{ installedMw > 0 ? 'Kapasitas Terpasang' : 'Potensi Teruji' }}
            </span>
            <div class="mt-2 flex items-baseline gap-1.5">
              <span class="font-display text-2xl sm:text-[26px] font-semibold tabular-nums text-[#111C10]">
                {{ installedMw > 0 ? formatNum(installedMw) : formatNum(wkp.proven_potential_mwe) }}
              </span>
              <span class="text-xs font-semibold text-[#5C9A11]">
                {{ installedMw > 0 ? 'MW' : (wkp.proven_potential_mwe ? 'MWe' : '') }}
              </span>
            </div>
            <p class="mt-1 text-xs text-[#6D827A]">{{ installedMw > 0 ? 'Operasi Komersial' : 'Cadangan Terbukti/Mungkin' }}</p>
          </div>

          <div class="p-5 sm:p-6">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D827A] block">Estimasi Potensi</span>
            <div class="mt-2 flex items-baseline gap-1.5">
              <span class="font-display text-2xl sm:text-[26px] font-semibold tabular-nums text-[#111C10]">
                {{ formatNum(wkp.estimated_potential_mwe) }}
              </span>
              <span v-if="wkp.estimated_potential_mwe" class="text-xs font-semibold text-[#5C9A11]">MWe</span>
            </div>
            <p class="mt-1 text-xs text-[#6D827A]">Neraca Sumber Daya ESDM</p>
          </div>

          <div class="p-5 sm:p-6">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D827A] block">Luas Konsesi</span>
            <div class="mt-2 flex items-baseline gap-1.5">
              <span class="font-display text-2xl sm:text-[26px] font-semibold tabular-nums text-[#111C10]">
                {{ formatNum(wkp.area_km2) }}
              </span>
              <span v-if="wkp.area_km2" class="text-xs font-semibold text-[#5C9A11]">km²</span>
            </div>
            <p class="mt-1 text-xs text-[#6D827A]">
              {{ polygonVertexCount > 0 ? `${polygonVertexCount} Titik Koordinat Sah` : 'Batas Wilayah Resmi' }}
            </p>
          </div>

          <div class="p-5 sm:p-6 col-span-2 lg:col-span-1">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D827A] block">
              {{ isGovOpen ? 'Otoritas Penetapan' : 'Pengembang Resmi' }}
            </span>
            <p class="mt-2 text-sm sm:text-[15px] font-bold text-[#111C10] leading-snug line-clamp-2">
              {{ wkp.developer?.name || 'Ditjen EBTKE Kementerian ESDM' }}
            </p>
            <p class="mt-1 text-xs text-[#6D827A]">Elevasi &plusmn;{{ formatNum(wkp.elevation_m, 0) }} mdpl</p>
          </div>
        </section>
      </div>
    </div>

    <!-- ═════════ MAIN CONTENT (Calm, Uncluttered, Logo-Green & Image-Led) ═════════ -->
    <div class="px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
      <div class="max-w-7xl mx-auto flex flex-col gap-7">

        <!-- Clean GEONUSA Logo-Green Menu Bar (Zero Black, Zero Cluttered Badges) -->
        <div class="bg-white p-1.5 rounded-full shadow-[0_4px_20px_rgba(20,38,8,0.04)] overflow-x-auto no-scrollbar">
          <nav class="flex items-center gap-1 min-w-max lg:w-full" aria-label="Menu Profil WKP">
            <button
              v-for="tab in tabGroups"
              :key="tab.id"
              type="button"
              @click="activeGroup = tab.id"
              class="lg:flex-1 py-2.5 px-4 rounded-[10px] text-xs sm:text-[13px] font-semibold whitespace-nowrap transition-all cursor-pointer text-center"
              :class="activeGroup === tab.id
                ? 'bg-[#C9F330] text-[#142608] shadow-xs rounded-full'
                : 'text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3] rounded-full'"
            >
              {{ tab.label }}
            </button>
          </nav>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 1: RINGKASAN (Clean Editorial + Green GIS Map + Photo Cards)   -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'overview'" class="space-y-8">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-stretch">

            <!-- Left (7 cols): Editorial Summary & Specifications -->
            <div class="lg:col-span-7 rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7 sm:p-9 flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                  <span>Profil Wilayah Kerja Resmi</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] tracking-tight mt-2">
                  Deskripsi &amp; Tata Kelola Konsesi
                </h2>

                <p class="mt-4 text-[15px] text-[#4A5E56] leading-[1.8]">
                  {{ wkp.description }}
                </p>

                <!-- Calm 4-Step Lifecycle Progress in Logo Green -->
                <div class="mt-7 pt-6 border-t border-[#EFF3EA]">
                  <span class="text-xs font-semibold text-[#6D827A] block mb-3.5">Tahapan Pengusahaan Berjalan</span>
                  <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div
                      v-for="item in lifecycleStages"
                      :key="item.step"
                      class="p-3 rounded-xl border transition-colors"
                      :class="item.current
                        ? 'bg-[#F4FCE3] shadow-[0_6px_20px_rgba(130,184,46,0.12)]'
                        : item.active
                          ? 'bg-[#FAFDF7]'
                          : 'bg-[#F9FBF6] opacity-70'"
                    >
                      <span class="text-[11px] font-bold" :class="item.active ? 'text-[#5C9A11]' : 'text-[#8FA19A]'">
                        Tahap {{ item.step }}
                      </span>
                      <p class="text-xs font-semibold text-[#111C10] mt-0.5 leading-snug">{{ item.title }}</p>
                    </div>
                  </div>
                </div>

                <!-- Clean Hairline Specification Grid -->
                <div class="mt-7 pt-6 border-t border-[#EFF3EA] grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 text-sm">
                  <div>
                    <span class="text-xs text-[#6D827A] block">Pengembang / Pemegang IPB</span>
                    <p class="font-bold text-[#111C10] mt-0.5">
                      {{ wkp.developer?.name || 'Ditjen EBTKE Kementerian ESDM' }}
                    </p>
                    <p v-if="wkp.developer?.parent_company" class="text-xs text-[#6D827A] mt-0.5">
                      {{ wkp.developer.parent_company }}
                    </p>
                  </div>

                  <div>
                    <span class="text-xs text-[#6D827A] block">Operator Lapangan</span>
                    <p class="font-bold text-[#111C10] mt-0.5">
                      {{ isGovOpen ? 'Menunggu Penugasan / Lelang IPB' : (wkp.operator?.name || wkp.developer?.name) }}
                    </p>
                    <a
                      v-if="safeExternalUrl(wkp.developer?.website)"
                      :href="safeExternalUrl(wkp.developer?.website)!"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-block text-xs font-semibold text-[#5C9A11] hover:underline mt-0.5"
                    >
                      Situs Resmi Pengembang &nearr;
                    </a>
                  </div>

                  <div>
                    <span class="text-xs text-[#6D827A] block">Kabupaten / Kota Administrasi</span>
                    <p class="font-semibold text-[#111C10] mt-0.5 leading-relaxed">
                      {{ wkp.regency || wkp.province }}
                    </p>
                  </div>

                  <div v-if="villageList.length > 0">
                    <span class="text-xs text-[#6D827A] block">Desa / Kelurahan Lingkar Konsesi ({{ villageList.length }})</span>
                    <p class="text-xs text-[#4A5E56] mt-1 leading-relaxed">
                      {{ (showAllVillages ? villageList : villageList.slice(0, 8)).join(', ') }}
                      <button
                        v-if="villageList.length > 8"
                        type="button"
                        @click="showAllVillages = !showAllVillages"
                        class="ml-1 font-semibold text-[#5C9A11] hover:underline cursor-pointer"
                      >
                        {{ showAllVillages ? 'Ringkas' : `+${villageList.length - 8} desa lainnya` }}
                      </button>
                    </p>
                  </div>
                </div>
              </div>

              <!-- Calm Monochrome Green Potential Bar -->
              <div class="mt-7 pt-6 border-t border-[#EFF3EA]">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-2">
                  <span class="font-semibold text-[#111C10]">
                    Neraca Potensi Energi: {{ formatNum(estimatedMwe) }} MWe
                    <template v-if="provenMwe > 0"> (Teruji {{ formatNum(provenMwe) }} MWe)</template>
                  </span>
                  <span v-if="householdEquivalent" class="text-[#5C9A11] font-medium">
                    Setara suplai &plusmn;{{ householdEquivalent }} rumah tangga
                  </span>
                </div>
                <div class="w-full h-2 rounded-full bg-[#EEF4EB] overflow-hidden">
                  <div
                    class="h-full rounded-full bg-[#82B82E]"
                    :style="{ width: `${secondaryRatioPct || 100}%` }"
                  ></div>
                </div>
              </div>
            </div>

            <!-- Right (5 cols): Interactive WGS 84 Cadastral Map -->
            <div class="lg:col-span-5 rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-6 sm:p-7 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between gap-2 mb-4">
                  <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Geospasial Resmi</span>
                    <h3 class="text-lg font-bold text-[#111C10] mt-0.5">Peta Batas Wilayah Kerja</h3>
                  </div>
                  <span class="px-2.5 py-1 rounded-md bg-[#F4F9EE] text-[#3D7A14] text-[11px] font-semibold">
                    EPSG:4326
                  </span>
                </div>

                <div v-show="!webglUnavailable" ref="miniMapContainer" class="w-full h-72 sm:h-80 rounded-2xl overflow-hidden shadow-[0_4px_16px_rgba(20,38,8,0.04)]"></div>

                <div
                  v-if="webglUnavailable && svgPolygonPreview"
                  class="w-full h-72 sm:h-80 rounded-2xl overflow-hidden bg-[#F9FBF6] relative flex items-center justify-center"
                >
                  <svg viewBox="0 0 320 210" class="w-full h-full">
                    <polygon
                      :points="svgPolygonPreview.points"
                      fill="rgba(111, 180, 44, 0.22)"
                      stroke="#3D7A14"
                      stroke-width="2.2"
                      stroke-linejoin="round"
                    />
                    <circle :cx="svgPolygonPreview.cx" :cy="svgPolygonPreview.cy" r="5" fill="#82B82E" stroke="#ffffff" stroke-width="2" />
                  </svg>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                  <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-[11px] text-[#8A998E] block">Lintang (Latitude)</span>
                    <span class="text-sm font-bold text-[#111C10] mt-0.5 block">{{ formatCoordLabel(wkp.latitude, true) }}</span>
                  </div>
                  <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-[11px] text-[#8A998E] block">Bujur (Longitude)</span>
                    <span class="text-sm font-bold text-[#111C10] mt-0.5 block">{{ formatCoordLabel(wkp.longitude, false) }}</span>
                  </div>
                </div>
              </div>

              <Link
                :href="`/atlas?search=${encodeURIComponent(wkp.name)}`"
                class="mt-5 w-full py-3.5 px-6 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-sm font-semibold flex items-center justify-center gap-2 transition-colors shadow-[0_6px_20px_rgba(130,184,46,0.2)]"
              >
                <span>Buka Peta Interaktif di Geothermal Atlas</span>
                <span>&rarr;</span>
              </Link>
            </div>
          </div>

          <!-- Visual Landscape Cards: WKP Terdekat di Kawasan Ini -->
          <div v-if="relatedWkps.length > 0" class="pt-2">
            <div class="flex items-end justify-between gap-4 mb-5">
              <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Eksplorasi Kawasan Sekitar</span>
                <h3 class="text-xl font-bold text-[#111C10] mt-0.5">Wilayah Kerja Panas Bumi Terdekat</h3>
              </div>
              <Link href="/wkp" class="text-sm font-semibold text-[#5C9A11] hover:underline">
                Lihat Semua 61 WKP &rarr;
              </Link>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <Link
                v-for="rel in relatedWkps"
                :key="rel.id"
                :href="`/wkp/${rel.slug}`"
                class="group relative h-[270px] rounded-[24px] overflow-hidden flex flex-col justify-end p-6 shadow-[0_10px_30px_rgba(20,38,8,0.08)]"
              >
                <img
                  :src="relatedFallbackPhoto(rel)"
                  :alt="rel.name"
                  class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  loading="lazy"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>

                <div class="relative z-10 text-white">
                  <span class="inline-block px-3 py-0.5 rounded-full bg-[#C9F330] text-[#142608] text-[11px] font-bold mb-2">
                    &plusmn;{{ formatNum(rel.distance_km, 0) }} km &middot; {{ rel.province }}
                  </span>
                  <h4 class="text-lg font-bold leading-snug text-white">
                    {{ shortRelatedName(rel.name) }}
                  </h4>
                  <p class="text-xs text-white/85 mt-1">
                    Potensi {{ formatNum(rel.estimated_potential_mwe || rel.proven_potential_mwe) }} MWe &middot; Luas {{ formatNum(rel.area_km2) }} km²
                  </p>
                </div>
              </Link>
            </div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 2: WILAYAH & GEOSAINS (Image-Anchored Split + Calm Monochrome) -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'region'" class="space-y-7">
          <!-- Editorial Image + Geoscience Showcase -->
          <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-5 relative min-h-[280px] lg:min-h-[380px]">
              <img
                :src="geoscienceVisual.src"
                :alt="geoscienceVisual.caption"
                class="absolute inset-0 w-full h-full object-cover"
              />
              <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black/70 to-transparent">
                <p class="text-xs text-white/95 font-medium leading-snug">{{ geoscienceVisual.caption }}</p>
              </div>
            </div>

            <div class="lg:col-span-7 p-7 sm:p-9 flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                  <span>Karakteristik Geosains</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] mt-2">
                  Tatanan Vulkanik &amp; Sistem Hidrotermal
                </h2>
                <p class="mt-3 text-sm sm:text-[15px] text-[#5A6B58] leading-relaxed">
                  Sistem panas bumi pada {{ wkp.name }} dikontrol oleh aktivitas magmatik kuarter dan zona rekahan patahan geologi yang menjadi jalur sirkulasi fluida panas bawah permukaan di {{ wkp.province }}.
                </p>
              </div>

              <div class="mt-6 pt-6 border-t border-[#EFF3EA] grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
                <div>
                  <span class="text-xs text-[#8A998E] block">Zona Kepulauan &amp; Provinsi</span>
                  <p class="font-bold text-[#111C10] mt-0.5">{{ wkp.island }} &middot; {{ wkp.province }}</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Elevasi Topografi Lapangan</span>
                  <p class="font-bold text-[#111C10] mt-0.5">&plusmn;{{ formatNum(wkp.elevation_m, 0) }} meter di atas permukaan laut</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Tatanan Tektonik Regional</span>
                  <p class="font-semibold text-[#111C10] mt-0.5 leading-snug">{{ tectonicSetting }}</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Karakteristik Sistem Reservoir</span>
                  <p class="font-semibold text-[#5C9A11] mt-0.5 leading-snug">{{ wkp.reservoir_type || 'Hidrotermal Vulkanik' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- 3 Clean Monochrome White & Logo-Green Cards -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-6">
              <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-mono text-xs font-semibold">01</span>
              <h3 class="text-base font-bold text-[#111C10] mt-4">Lapisan Penudung (Clay Cap)</h3>
              <p class="text-sm text-[#5A6B58] leading-relaxed mt-2">
                Zona batuan ubahan lempung kedap fluida pada kedalaman 300–1.000 m yang menjaga tekanan dan panas uap di dalam bumi.
              </p>
            </div>

            <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-6">
              <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-mono text-xs font-semibold">02</span>
              <h3 class="text-base font-bold text-[#111C10] mt-4">Zona Reservoir Produktif</h3>
              <p class="text-sm text-[#5A6B58] leading-relaxed mt-2">
                Batuan vulkanik terekahkan pada kedalaman 1.200–2.800 m tempat sirkulasi fluida panas bersuhu 220–320&deg;C tersimpan.
              </p>
            </div>

            <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-6">
              <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-mono text-xs font-semibold">03</span>
              <h3 class="text-base font-bold text-[#111C10] mt-4">Investigasi Terpadu 3G</h3>
              <p class="text-sm text-[#5A6B58] leading-relaxed mt-2">
                Pemetaan geologi struktur, analisis geokimia mata air panas, serta survei geofisika Magnetotellurik (MT) untuk penentuan titik sumur.
              </p>
            </div>
          </div>

          <!-- Surface Thermal Manifestations (Clean White & Green) -->
          <div v-if="wkp.manifestations?.length > 0" class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7">
            <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Indikasi Termal Permukaan</span>
            <h3 class="text-lg font-bold text-[#111C10] mt-1">Titik Manifestasi Panas Bumi</h3>

            <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-5">
              <div
                v-for="man in wkp.manifestations"
                :key="man.id"
                class="p-5 rounded-2xl bg-[#F9FBF6] flex flex-col justify-between"
              >
                <div>
                  <span class="text-[11px] font-semibold text-[#5C9A11]">{{ manifestationTypeLabel(man.type) }}</span>
                  <h4 class="text-sm font-bold text-[#111C10] mt-1">{{ man.name }}</h4>
                  <p class="text-xs text-[#5A6B58] leading-relaxed mt-2">
                    {{ man.description || 'Manifestasi termal alami yang menjadi penciri aktif sistem hidrotermal bawah permukaan.' }}
                  </p>
                </div>

                <div class="mt-4 pt-3 border-t border-[#EFF3EA] flex items-center justify-between text-xs">
                  <div>
                    <span class="text-[#8A998E] block text-[10px]">Suhu</span>
                    <span class="font-bold text-[#111C10]">{{ man.temperature_c ? `${formatNum(man.temperature_c)}°C` : '—' }}</span>
                  </div>
                  <div>
                    <span class="text-[#8A998E] block text-[10px]">pH</span>
                    <span class="font-bold text-[#111C10]">{{ man.ph_level ? formatNum(man.ph_level) : '—' }}</span>
                  </div>
                  <div>
                    <span class="text-[#8A998E] block text-[10px]">Debit</span>
                    <span class="font-bold text-[#5C9A11]">{{ man.flow_rate_lps ? `${formatNum(man.flow_rate_lps)} L/dtk` : 'Aktif' }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 3: FASILITAS & REKAYASA (Image-Anchored + Clean Green Timeline)-->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'facilities'" class="space-y-7">
          <!-- Editorial Image + Engineering Showcase -->
          <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-5 relative min-h-[280px] lg:min-h-[360px]">
              <img
                :src="facilitiesVisual.src"
                :alt="facilitiesVisual.caption"
                class="absolute inset-0 w-full h-full object-cover"
              />
              <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black/70 to-transparent">
                <p class="text-xs text-white/95 font-medium leading-snug">{{ facilitiesVisual.caption }}</p>
              </div>
            </div>

            <div class="lg:col-span-7 p-7 sm:p-9 flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                  <span>Infrastruktur &amp; Rekayasa Lapangan</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] mt-2">
                  {{ wkp.power_plants?.length > 0 ? 'Unit Pembangkit Listrik Tenaga Panas Bumi (PLTP)' : 'Rancang Bangun Fasilitas Menuju Pembangkitan' }}
                </h2>
                <p class="mt-3 text-sm sm:text-[15px] text-[#5A6B58] leading-relaxed">
                  <template v-if="wkp.power_plants?.length > 0">
                    Wilayah kerja ini telah beroperasi secara komersial menyalurkan listrik beban dasar bersih dengan kapasitas aktif sebesar {{ formatNum(installedMw) }} MW ke jaringan transmisi PLN.
                  </template>
                  <template v-else>
                    Saat ini {{ wkp.name }} berada pada skema {{ governanceScheme }}. Seluruh fasilitas permukaan dirancang dengan tapak lahan ringkas (multi-well pad) dan sistem pipa reinjeksi tertutup di kawasan penyangga hutan.
                  </template>
                </p>
              </div>

              <div class="mt-6 pt-6 border-t border-[#EFF3EA] grid grid-cols-3 gap-4 text-sm">
                <div>
                  <span class="text-xs text-[#8A998E] block">Status Proyek</span>
                  <p class="font-bold text-[#111C10] mt-0.5">{{ statusLabel }}</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">{{ installedMw > 0 ? 'Kapasitas PLTP' : 'Target Potensi' }}</span>
                  <p class="font-bold text-[#5C9A11] mt-0.5">
                    {{ installedMw > 0 ? `${formatNum(installedMw)} MW` : `${formatNum(provenMwe || estimatedMwe)} MWe` }}
                  </p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Sirkulasi Fluida</span>
                  <p class="font-bold text-[#111C10] mt-0.5">100% Siklus Tertutup</p>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <!-- Left (7 cols): Operating PLTPs OR 4 Clean Engineering Steps -->
            <div class="lg:col-span-7 rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7">
              <template v-if="wkp.power_plants?.length > 0">
                <h3 class="text-lg font-bold text-[#111C10] mb-4">Daftar Unit Pembangkit Beroperasi</h3>
                <div class="divide-y divide-[#EFF3EA]">
                  <div v-for="pp in wkp.power_plants" :key="pp.id" class="py-4 first:pt-0 last:pb-0 flex items-center justify-between gap-4">
                    <div>
                      <p class="font-bold text-[#111C10] text-sm">{{ pp.name }}</p>
                      <p class="text-xs text-[#8A998E] mt-0.5">
                        Teknologi {{ pp.technology_type || 'Flash / Dry Steam' }}
                        <template v-if="pp.commercial_operation_date"> &middot; COD {{ new Date(pp.commercial_operation_date).getFullYear() }}</template>
                      </p>
                    </div>
                    <span class="px-3.5 py-1 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-display text-sm font-semibold tabular-nums shrink-0">
                      {{ formatNum(pp.installed_capacity_mw) }} MW
                    </span>
                  </div>
                </div>
              </template>

              <template v-else>
                <h3 class="text-lg font-bold text-[#111C10] mb-4">Tahapan Rekayasa Rendah-Jejak-Lahan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-xs font-bold text-[#5C9A11]">01 &middot; Pengeboran Terarah</span>
                    <p class="text-sm font-bold text-[#111C10] mt-1">Klaster Multi-Well Pad</p>
                    <p class="text-xs text-[#5A6B58] leading-relaxed mt-1.5">
                      Beberapa sumur dibor miring dari satu tapak terpusat sehingga meminimalkan pembukaan tutupan pohon.
                    </p>
                  </div>
                  <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-xs font-bold text-[#5C9A11]">02 &middot; Jaringan Pipa Uap</span>
                    <p class="text-sm font-bold text-[#111C10] mt-1">Pemisahan Fluida Tertutup</p>
                    <p class="text-xs text-[#5A6B58] leading-relaxed mt-1.5">
                      Separator memisahkan uap bersih bertekanan tinggi menuju turbin dari air panas (brine) tanpa kontak udara luar.
                    </p>
                  </div>
                  <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-xs font-bold text-[#5C9A11]">03 &middot; Konversi Energi</span>
                    <p class="text-sm font-bold text-[#111C10] mt-1">Turbin Uap / Siklus Biner</p>
                    <p class="text-xs text-[#5A6B58] leading-relaxed mt-1.5">
                      Menghasilkan listrik bersih beban dasar 24 jam sehari tanpa pembakaran bahan bakar fosil.
                    </p>
                  </div>
                  <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                    <span class="text-xs font-bold text-[#5C9A11]">04 &middot; Keberlanjutan Reservoir</span>
                    <p class="text-sm font-bold text-[#111C10] mt-1">Sumur Reinjeksi 100%</p>
                    <p class="text-xs text-[#5A6B58] leading-relaxed mt-1.5">
                      Seluruh kondensat dan brine dikembalikan ke kedalaman reservoir agar tekanan uap tetap lestari.
                    </p>
                  </div>
                </div>
              </template>
            </div>

            <!-- Right (5 cols): Clean Monochrome Logo-Green Timeline -->
            <div class="lg:col-span-5 rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7">
              <h3 class="text-lg font-bold text-[#111C10] mb-5">Kronologi Konsesi</h3>
              <ol class="relative border-l-2 border-[#E3F5B6] ml-2.5 space-y-5">
                <li class="ml-5">
                  <span class="absolute -left-[7px] w-3 h-3 rounded-full bg-[#82B82E]"></span>
                  <span class="text-[11px] font-semibold text-[#5C9A11]">Tahap Awal</span>
                  <h4 class="text-sm font-bold text-[#111C10]">Survei Geosains Badan Geologi</h4>
                  <p class="text-xs text-[#5A6B58] mt-0.5">Inventarisasi manifestasi termal dan neraca potensi di {{ wkp.province }}.</p>
                </li>
                <li class="ml-5">
                  <span class="absolute -left-[7px] w-3 h-3 rounded-full bg-[#82B82E]"></span>
                  <span class="text-[11px] font-semibold text-[#5C9A11]">SK Menteri ESDM</span>
                  <h4 class="text-sm font-bold text-[#111C10]">Penetapan Batas {{ wkp.code || wkp.name }}</h4>
                  <p class="text-xs text-[#5A6B58] mt-0.5">Ketetapan koordinat resmi seluas {{ formatNum(wkp.area_km2) }} km².</p>
                </li>
                <li class="ml-5">
                  <span class="absolute -left-[7px] w-3 h-3 rounded-full bg-[#82B82E]"></span>
                  <span class="text-[11px] font-semibold text-[#5C9A11]">{{ governanceScheme }}</span>
                  <h4 class="text-sm font-bold text-[#111C10]">{{ statusLabel }}</h4>
                  <p class="text-xs text-[#5A6B58] mt-0.5">
                    Pengelolaan wilayah kerja bersama {{ wkp.developer?.name || 'Ditjen EBTKE Kementerian ESDM' }}.
                  </p>
                </li>
              </ol>
            </div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 4: MASYARAKAT & LINGKUNGAN (Agro-Geothermal Photo + Calm Green)-->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'society'" class="space-y-7">
          <!-- Editorial Image + Socio-Ecology Showcase -->
          <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-5 relative min-h-[280px] lg:min-h-[360px]">
              <img
                :src="societyVisual.src"
                :alt="societyVisual.caption"
                class="absolute inset-0 w-full h-full object-cover"
              />
              <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black/70 to-transparent">
                <p class="text-xs text-white/95 font-medium leading-snug">{{ societyVisual.caption }}</p>
              </div>
            </div>

            <div class="lg:col-span-7 p-7 sm:p-9 flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                  <span>Sosial &amp; Ekologi Lingkar Konsesi</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] mt-2">
                  Masyarakat Desa Penyangga &amp; Kelestarian Alam
                </h2>
                <p class="mt-3 text-sm sm:text-[15px] text-[#5A6B58] leading-relaxed">
                  {{ wkp.community_profile?.population_context }}
                  {{ wkp.community_profile?.local_economic_activities }}
                </p>
              </div>

              <!-- Soft Logo-Green Callout (Replaces Harsh Black Banner) -->
              <div class="mt-6 p-4 rounded-2xl bg-[#F4FCE3]">
                <p class="text-xs font-bold text-[#3F6B0B]">Perlindungan Tata Air &amp; Sistem Siklus Tertutup 100%</p>
                <p class="text-xs text-[#4D7C0F] leading-relaxed mt-1">
                  {{ wkp.environmental_records?.[0]?.water_management || 'Seluruh fluida panas bumi disirkulasikan dalam perpipaan tertutup dan diinjeksikan kembali ke reservoir dalam sehingga aman bagi sumber mata air pertanian warga.' }}
                </p>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-7">
            <!-- Environmental Conservation Card -->
            <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7 space-y-4">
              <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Konservasi Hutan &amp; Lingkungan</span>
              <h3 class="text-lg font-bold text-[#111C10]">Pemantauan Ekologi Kawasan</h3>

              <div v-if="wkp.environmental_records?.length > 0" class="space-y-4 pt-2 text-sm">
                <div class="pb-4 border-b border-[#EFF3EA]">
                  <span class="text-xs font-semibold text-[#5C9A11] block">Keanekaragaman Hayati &amp; Hutan</span>
                  <p class="text-[#5A6B58] text-xs leading-relaxed mt-1">{{ wkp.environmental_records[0].biodiversity_conservation }}</p>
                </div>
                <div class="pb-4 border-b border-[#EFF3EA]">
                  <span class="text-xs font-semibold text-[#5C9A11] block">Efisiensi Tata Guna Lahan</span>
                  <p class="text-[#5A6B58] text-xs leading-relaxed mt-1">{{ wkp.environmental_records[0].land_use_and_zoning }}</p>
                </div>
                <div>
                  <span class="text-xs font-semibold text-[#5C9A11] block">Mitigasi &amp; Pemantauan Berkala</span>
                  <p class="text-[#5A6B58] text-xs leading-relaxed mt-1">{{ wkp.environmental_records[0].mitigation_programs }}</p>
                </div>
              </div>
            </div>

            <!-- CSR & Community Empowerment Card -->
            <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7 space-y-4">
              <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Manfaat Sosial &amp; Daerah</span>
              <h3 class="text-lg font-bold text-[#111C10]">Program TJSL / CSR &amp; Pelibatan Warga</h3>

              <div v-if="wkp.csr_programs?.length > 0" class="divide-y divide-[#EFF3EA] pt-1">
                <div v-for="csr in wkp.csr_programs" :key="csr.id" class="py-4 first:pt-0 last:pb-0">
                  <div class="flex items-center justify-between gap-2">
                    <h4 class="text-sm font-bold text-[#111C10]">{{ csr.program_name }}</h4>
                    <span class="text-xs font-semibold text-[#5C9A11] shrink-0">{{ csr.implementation_year }}</span>
                  </div>
                  <p class="text-xs text-[#5A6B58] leading-relaxed mt-1">{{ csr.description }}</p>
                  <p v-if="csr.reported_budget_idr" class="text-xs font-semibold text-[#111C10] mt-2">
                    Realisasi Program: {{ formatIdr(csr.reported_budget_idr) }}
                  </p>
                </div>
              </div>

              <div v-else class="space-y-3 pt-2 text-xs text-[#5A6B58] leading-relaxed">
                <p>
                  Sesuai amanat <strong>UU No. 21 Tahun 2014</strong> dan <strong>PP No. 28 Tahun 2016</strong>, pengusahaan panas bumi memberikan kontribusi langsung melalui skema <strong>Bonus Produksi Panas Bumi</strong> kepada Pemerintah Kabupaten/Kota penghasil serta program pemberdayaan desa penyangga.
                </p>
                <p v-if="wkp.community_profile?.community_engagement_mechanisms">
                  {{ wkp.community_profile.community_engagement_mechanisms }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 5: EDUKASI PANAS BUMI (Dynamic Photo per Level + Logo Green)   -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'learning'" class="space-y-6">
          <!-- Calm 4-Level Selector in Logo Green (No Black Cards) -->
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <button
              v-for="(stepInfo, idx) in [
                { lvl: 1, title: 'Dasar Panas Bumi', sub: 'Asal-usul & potensi alami' },
                { lvl: 2, title: 'Eksplorasi 3G', sub: 'Survei geosains & sumur' },
                { lvl: 3, title: 'Pembangkitan Bersih', sub: 'Konversi uap ke listrik' },
                { lvl: 4, title: 'Harmoni Lingkungan', sub: 'Hutan & masyarakat' },
              ]"
              :key="stepInfo.lvl"
              type="button"
              @click="selectedLearningLevel = stepInfo.lvl"
              class="p-4.5 rounded-[20px] text-left transition-all cursor-pointer"
              :class="selectedLearningLevel === stepInfo.lvl
                ? 'bg-[#F4FCE3] shadow-[0_10px_28px_rgba(130,184,46,0.12)]'
                : 'bg-white shadow-[0_6px_24px_rgba(20,38,8,0.04)] hover:bg-[#FAFDF7]'"
            >
              <span
                class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                :class="selectedLearningLevel === stepInfo.lvl ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F4FCE3] text-[#4D7C0F]'"
              >
                Modul 0{{ idx + 1 }}
              </span>
              <h3 class="text-sm font-bold text-[#111C10] mt-2">{{ stepInfo.title }}</h3>
              <p class="text-xs text-[#8A998E] mt-0.5">{{ stepInfo.sub }}</p>
            </button>
          </div>

          <!-- Dynamic Image-Anchored Learning Module Showcase -->
          <div v-if="currentLearningModule" class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-5 relative min-h-[280px] lg:min-h-[400px]">
              <img
                :src="learningVisual.src"
                :alt="learningVisual.caption"
                class="absolute inset-0 w-full h-full object-cover transition-all duration-300"
              />
              <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black/70 to-transparent">
                <p class="text-xs text-white/95 font-medium leading-snug">{{ learningVisual.caption }}</p>
              </div>
            </div>

            <div class="lg:col-span-7 p-7 sm:p-9 flex flex-col justify-between">
              <div class="space-y-5">
                <div>
                  <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                    Studi Kasus Kontekstual &middot; {{ wkp.name }}
                  </span>
                  <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] mt-1">
                    {{ currentLearningModule.title }}
                  </h2>
                </div>

                <div class="pb-4 border-b border-[#EFF3EA]">
                  <span class="text-xs font-bold text-[#5C9A11] block mb-1">Penjelasan Populer</span>
                  <p class="text-sm text-[#5A6B58] leading-relaxed">{{ currentLearningModule.simple_explanation }}</p>
                </div>

                <div class="pb-4 border-b border-[#EFF3EA]">
                  <span class="text-xs font-bold text-[#111C10] block mb-1">Tinjauan Saintifik &amp; Teknis</span>
                  <p class="text-sm text-[#5A6B58] leading-relaxed">{{ currentLearningModule.deep_explanation }}</p>
                </div>

                <div class="p-4 rounded-2xl bg-[#F4FCE3]">
                  <span class="text-xs font-bold text-[#3F6B0B] block mb-1">Konteks Nyata Lapangan</span>
                  <p class="text-sm text-[#4D7C0F] leading-relaxed">{{ currentLearningModule.territory_context }}</p>
                </div>
              </div>

              <div class="mt-6 pt-4 flex items-center justify-between gap-3">
                <span class="text-xs text-[#8A998E]">{{ currentLearningModule.source || 'Rujukan Edukasi Ditjen EBTKE ESDM' }}</span>
                <button
                  v-if="selectedLearningLevel < 4"
                  type="button"
                  @click="selectedLearningLevel++"
                  class="px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs font-semibold transition-colors cursor-pointer"
                >
                  Lanjut Modul 0{{ selectedLearningLevel + 1 }} &rarr;
                </button>
                <button
                  v-else
                  type="button"
                  @click="selectedLearningLevel = 1"
                  class="px-5 py-2.5 rounded-full bg-[#F4FCE3] hover:bg-[#E3F5B6] text-[#3F6B0B] text-xs font-semibold transition-colors cursor-pointer"
                >
                  Kembali ke Modul 01
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MENU 6: RISET & LEGALITAS (Green National Map Visual + Provenance)  -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div v-show="activeGroup === 'research'" class="space-y-7">
          <!-- Editorial Visual Map + Legal Governance Split -->
          <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-5 bg-[#FAFDF7] border-b lg:border-b-0 lg:border-r border-[#EFF3EA] p-6 flex flex-col justify-between items-center">
              <div class="w-full flex-1 flex items-center justify-center py-2">
                <img
                  src="/images/peta-persebaran-pltp-indonesia-clean.png"
                  alt="Peta Sebaran Panas Bumi Nasional"
                  class="w-full max-h-60 object-contain"
                />
              </div>
              <p class="text-xs text-[#8A998E] text-center font-medium mt-2">
                Peta Sebaran Pembangkit &amp; Wilayah Kerja Panas Bumi Nasional
              </p>
            </div>

            <div class="lg:col-span-7 p-7 sm:p-9 flex flex-col justify-between">
              <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#5C9A11]">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                  <span>Rujukan Hukum &amp; Standar Geospasial</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#111C10] mt-2">
                  Landasan Ketetapan Konsesi &amp; Integritas Data
                </h2>
                <p class="mt-3 text-sm text-[#5A6B58] leading-relaxed">
                  Seluruh batas konsesi, parameter luas wilayah kerja, dan neraca potensi pada {{ wkp.name }} mengacu pada ketetapan resmi Pemerintah Republik Indonesia tanpa rekayasa koordinat fiktif.
                </p>
              </div>

              <div class="mt-6 pt-6 border-t border-[#EFF3EA] grid grid-cols-1 sm:grid-cols-3 gap-5 text-sm">
                <div>
                  <span class="text-xs text-[#8A998E] block">Payung Regulasi</span>
                  <p class="font-bold text-[#111C10] mt-0.5">UU No. 21 Tahun 2014</p>
                  <p class="text-xs text-[#8A998E] mt-0.5">Tentang Panas Bumi</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Sumber Otoritatif</span>
                  <p class="font-bold text-[#111C10] mt-0.5">Ditjen EBTKE ESDM</p>
                  <p class="text-xs text-[#8A998E] mt-0.5">Kementerian ESDM RI</p>
                </div>
                <div>
                  <span class="text-xs text-[#8A998E] block">Sistem Proyeksi</span>
                  <p class="font-bold text-[#5C9A11] mt-0.5">WGS 84 (EPSG:4326)</p>
                  <p class="text-xs text-[#8A998E] mt-0.5">{{ polygonVertexCount }} titik batas terverifikasi</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Research & Scientific Reference List -->
          <div class="rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] p-7">
            <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11] block">Repositori Ilmiah</span>
            <h3 class="text-lg font-bold text-[#111C10] mt-1">Publikasi Riset &amp; Referensi Kajian</h3>

            <div v-if="researchPapers.length > 0" class="mt-4 divide-y divide-[#EFF3EA]">
              <div v-for="pub in researchPapers" :key="pub.id" class="py-4 first:pt-0 last:pb-0 flex items-center justify-between gap-4">
                <div>
                  <h4 class="text-sm font-bold text-[#111C10]">{{ pub.title }}</h4>
                  <p class="text-xs text-[#8A998E] mt-0.5">{{ pub.authors }} &middot; {{ pub.year }}</p>
                </div>
                <Link
                  v-if="pub.slug"
                  :href="`/research/${pub.slug}`"
                  class="text-xs font-semibold text-[#5C9A11] hover:underline shrink-0"
                >
                  Baca Kajian &rarr;
                </Link>
              </div>
            </div>

            <div v-else class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                <h4 class="text-sm font-bold text-[#111C10]">Buku Potensi Panas Bumi Indonesia — Kementerian ESDM</h4>
                <p class="text-xs text-[#5A6B58] leading-relaxed mt-1">
                  Kompilasi resmi Pusat Sumber Daya Mineral, Batubara, dan Panas Bumi (PSDMBP) Badan Geologi untuk provinsi {{ wkp.province }}.
                </p>
              </div>
              <div class="p-4 rounded-2xl bg-[#F9FBF6]">
                <h4 class="text-sm font-bold text-[#111C10]">Prosiding Ilmiah Asosiasi Panasbumi Indonesia (INAGA)</h4>
                <p class="text-xs text-[#5A6B58] leading-relaxed mt-1">
                  Rujukan pemodelan konseptual hidrotermal, geokimia mata air panas, dan evaluasi kelayakan pengembangan lapangan.
                </p>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </PublicLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
