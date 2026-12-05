<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

const props = defineProps<{
  wkps: {
    data: any[]
    links: { url: string | null; label: string; active: boolean }[]
    current_page: number
    last_page: number
    from?: number | null
    to?: number | null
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
  summaryStats?: {
    operationalCount: number
    installedMw: number
    islandCounts: Record<string, number>
  }
}>()

const search = ref(props.filters.q || '')
const island = ref(props.filters.island || '')
const province = ref(props.filters.province || '')
const status = ref(props.filters.status || '')
const developer = ref(props.filters.developer ? String(props.filters.developer) : '')
const sort = ref(props.filters.sort || 'priority')
const viewMode = ref<'grid' | 'table' | 'map'>('grid')

const hasActiveFilters = computed(() =>
  Boolean(search.value || island.value || province.value || status.value || developer.value)
)

const selectedDeveloperName = computed(() => {
  if (!developer.value) return ''
  const found = props.options.developers.find((d) => String(d.id) === String(developer.value))
  return found?.name || ''
})

const selectedStatusLabel = computed(() => {
  if (!status.value) return ''
  const found = props.options.statuses.find((s) => s.value === status.value)
  return found?.label || getDevStatusLabel(status.value)
})

const getDevStatusLabel = (s?: string) => {
  switch (s) {
    case 'operation':
      return 'Operasi'
    case 'development':
      return 'Eksploitasi'
    case 'construction':
      return 'Konstruksi'
    case 'feasibility_study':
      return 'Studi Kelayakan'
    case 'exploration':
      return 'Eksplorasi'
    case 'preliminary_survey':
      return 'Survei Pendahuluan'
    case 'identification':
      return 'Penetapan WKP'
    default:
      return 'Aktif'
  }
}

const getStatusDotClass = (s?: string) => {
  switch (s) {
    case 'operation':
      return 'bg-[#65A30D]'
    case 'development':
    case 'construction':
      return 'bg-[#82B82E]'
    case 'exploration':
    case 'feasibility_study':
      return 'bg-[#A3B88C]'
    default:
      return 'bg-[#9CA899]'
  }
}

const getStatusBadgeClasses = (s?: string) => {
  switch (s) {
    case 'operation':
      return 'bg-[#EFFAD2] text-[#2F4F09]'
    case 'development':
    case 'construction':
      return 'bg-[#F4FCE3] text-[#4D7C0F]'
    case 'exploration':
    case 'feasibility_study':
      return 'bg-[#F4F6F1] text-[#3E4C3B]'
    default:
      return 'bg-[#F2F4F0] text-[#5A6B58]'
  }
}

const formatArea = (val: any) => {
  if (!val || Number(val) <= 0) return '—'
  return Number(val).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km²'
}

const formatPotential = (wkp: any) => {
  if (wkp.installed_capacity_mw && Number(wkp.installed_capacity_mw) > 0) {
    return Number(wkp.installed_capacity_mw).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MW'
  }
  if (wkp.proven_potential_mwe && Number(wkp.proven_potential_mwe) > 0) {
    return Number(wkp.proven_potential_mwe).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MWe'
  }
  if (wkp.estimated_potential_mwe && Number(wkp.estimated_potential_mwe) > 0) {
    return Number(wkp.estimated_potential_mwe).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MWe'
  }
  return 'Prospek'
}

const getPotentialTypeLabel = (wkp: any) => {
  if (wkp.installed_capacity_mw && Number(wkp.installed_capacity_mw) > 0) return 'Kapasitas Terpasang'
  if (wkp.proven_potential_mwe && Number(wkp.proven_potential_mwe) > 0) return 'Cadangan Teruji'
  if (wkp.estimated_potential_mwe && Number(wkp.estimated_potential_mwe) > 0) return 'Estimasi Potensi'
  return 'Tahap Evaluasi'
}

const formatCleanWkpName = (rawName: string) => {
  if (!rawName) return ''
  return rawName.replace(/^Wilayah Kerja Panas Bumi\s+/i, 'WKP ')
}

const formatPageLabel = (raw: string) => {
  const cleaned = String(raw || '')
    .replace(/&laquo;/gi, '‹')
    .replace(/&raquo;/gi, '›')
    .replace(/<[^>]*>/g, '')
    .trim()
  if (/previous/i.test(cleaned)) return '‹ Sebelumnya'
  if (/next/i.test(cleaned)) return 'Berikutnya ›'
  return cleaned
}

const selectIslandPill = (isl: string) => {
  island.value = island.value === isl ? '' : isl
}

// Interactive Map Mode State
const mapContainer = ref<HTMLDivElement | null>(null)
let dirMap: maplibregl.Map | null = null
let dirHoverPopup: maplibregl.Popup | null = null
const activeMapWkp = ref<any | null>(null)
const showWkpPolygons = ref(false)

const syncDirectoryPolygonVisibility = () => {
  if (!dirMap) return
  const vis = showWkpPolygons.value ? 'visible' : 'none'
  for (const lid of ['wkp-polygons-fill', 'wkp-polygons-line', 'wkp-polygon-selected', 'wkp-polygon-highlight', 'wkp-polygons-label']) {
    if (dirMap.getLayer(lid)) {
      dirMap.setLayoutProperty(lid, 'visibility', vis)
    }
  }
}

watch(showWkpPolygons, () => {
  syncDirectoryPolygonVisibility()
})

const applyFilters = () => {
  router.get(
    '/wkp',
    {
      q: search.value || undefined,
      island: island.value || undefined,
      province: province.value || undefined,
      status: status.value || undefined,
      developer: developer.value || undefined,
      sort: sort.value && sort.value !== 'priority' ? sort.value : undefined,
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
  sort.value = 'priority'
  applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(search, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    applyFilters()
  }, 320)
})

watch([island, province, status, developer, sort], () => {
  applyFilters()
})

// Safe DOM builder for MapLibre hover popup (Zero innerHTML / Zero setHTML)
const buildMapPopupNode = (p: Record<string, any>): HTMLElement => {
  const title = String(p.power_plant_name || p.name || 'Wilayah Kerja Panas Bumi')
  const subtitle = p.province
    ? p.regency
      ? `${p.province} · ${p.regency}`
      : String(p.province)
    : String(p.island || 'Indonesia')
  const statusText = p.development_status === 'operation' ? 'Operasi' : String(p.development_status_label || 'Aktif')
  const islandTag = String(p.island || 'Nusantara')
  const mwVal = Number(p.installed_capacity_mw || p.proven_potential_mwe || p.estimated_potential_mwe || 0)
  const mwDisplay = mwVal > 0 ? `${mwVal.toLocaleString('id-ID', { maximumFractionDigits: 1 })} MWe` : 'Konsesi Resmi'
  const operatorName = String(p.developer_name || p.operator_name || 'Kementerian ESDM RI')

  const wrapper = document.createElement('div')
  wrapper.className = 'w-[276px] bg-white rounded-2xl overflow-hidden text-left font-sans select-none'

  const mediaBox = document.createElement('div')
  mediaBox.className = 'relative w-full h-[148px] overflow-hidden bg-gradient-to-br from-[#EAF5EE] to-[#D4EBDD]'

  const safeImgUrl = typeof p.image_url === 'string' && p.image_url.startsWith('/') ? p.image_url : ''
  if (safeImgUrl) {
    const img = document.createElement('img')
    img.src = safeImgUrl
    img.alt = title
    img.className = 'w-full h-full object-cover'
    mediaBox.appendChild(img)

    const scrim = document.createElement('div')
    scrim.className = 'absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent pointer-events-none'
    mediaBox.appendChild(scrim)
  } else {
    const placeholder = document.createElement('div')
    placeholder.className = 'w-full h-full flex flex-col justify-center items-center text-center p-4 bg-[#F4FCE3]'
    const tag = document.createElement('span')
    tag.className = 'px-2.5 py-1 rounded-full bg-white/92 text-[10px] font-mono font-semibold text-[#4D7C0F] shadow-2xs'
    tag.textContent = 'EPSG:4326 · KONSESI RESMI'
    placeholder.appendChild(tag)
    mediaBox.appendChild(placeholder)
  }

  const badgeRow = document.createElement('div')
  badgeRow.className = 'absolute top-3 left-3 flex items-center gap-1.5 z-10'

  const b1 = document.createElement('span')
  b1.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white/92 text-[#111C10] shadow-2xs'
  b1.textContent = islandTag
  badgeRow.appendChild(b1)

  const b2 = document.createElement('span')
  b2.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#C9F330] text-[#142608] shadow-2xs'
  b2.textContent = statusText
  badgeRow.appendChild(b2)
  mediaBox.appendChild(badgeRow)

  wrapper.appendChild(mediaBox)

  const body = document.createElement('div')
  body.className = 'p-4'

  const heading = document.createElement('h4')
  heading.className = 'font-bold text-[14px] text-[#111C10] leading-snug truncate'
  heading.textContent = title
  body.appendChild(heading)

  const sub = document.createElement('p')
  sub.className = 'text-[11.5px] text-[#5A6B58] mt-0.5 truncate'
  sub.textContent = `${subtitle} · ${mwDisplay}`
  body.appendChild(sub)

  const dev = document.createElement('p')
  dev.className = 'text-[11px] font-semibold text-[#5C9A11] mt-1.5 truncate'
  dev.textContent = operatorName
  body.appendChild(dev)

  if (p.slug) {
    const link = document.createElement('a')
    link.href = `/wkp/${encodeURIComponent(String(p.slug))}`
    link.className =
      'mt-3 w-full py-2 px-3.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs font-semibold text-center transition-colors block'
    link.textContent = 'Lihat Profil WKP →'
    body.appendChild(link)
  }

  wrapper.appendChild(body)
  return wrapper
}

const makePltpPinImageData = (): ImageData => {
  const canvas = document.createElement('canvas')
  canvas.width = 96
  canvas.height = 112
  const ctx = canvas.getContext('2d') as CanvasRenderingContext2D
  const cx = 48
  const cy = 40
  const r = 28.5
  const tipY = 102
  const d = tipY - cy
  const tanLen = Math.sqrt(d * d - r * r)
  const cosA = tanLen / d
  const sinA = r / d
  const angleOffset = Math.atan2(sinA, cosA)
  const rx = r * cosA
  const ry = r * sinA

  const tracePin = (radius = r, tip = tipY) => {
    ctx.beginPath()
    ctx.arc(cx, cy, radius, Math.PI - angleOffset, angleOffset, false)
    ctx.bezierCurveTo(cx + rx - sinA * 15, cy + ry + cosA * 15, cx + 7.5, tip - 9, cx + 1.8, tip - 1.2)
    ctx.quadraticCurveTo(cx, tip + 0.8, cx - 1.8, tip - 1.2)
    ctx.bezierCurveTo(cx - 7.5, tip - 9, cx - rx + sinA * 15, cy + ry + cosA * 15, cx - rx, cy + ry)
    ctx.closePath()
  }

  const groundGrad = ctx.createRadialGradient(cx, 105.5, 1, cx, 105.5, 16)
  groundGrad.addColorStop(0, 'rgba(17, 28, 16, 0.30)')
  groundGrad.addColorStop(0.55, 'rgba(21, 128, 61, 0.14)')
  groundGrad.addColorStop(1, 'rgba(17, 28, 16, 0)')
  ctx.fillStyle = groundGrad
  ctx.beginPath()
  ctx.ellipse(cx, 105.5, 16, 4.5, 0, 0, Math.PI * 2)
  ctx.fill()

  ctx.save()
  ctx.shadowColor = 'rgba(17, 28, 16, 0.28)'
  ctx.shadowBlur = 9
  ctx.shadowOffsetY = 3
  tracePin()
  ctx.lineWidth = 6.2
  ctx.strokeStyle = 'rgba(20, 83, 45, 0.18)'
  ctx.lineJoin = 'round'
  ctx.stroke()
  ctx.restore()

  tracePin()
  ctx.lineWidth = 4.6
  ctx.strokeStyle = '#FFFFFF'
  ctx.lineJoin = 'round'
  ctx.stroke()
  const bodyGrad = ctx.createLinearGradient(cx - r, cy - r, cx + r * 0.8, tipY)
  bodyGrad.addColorStop(0, '#34D399')
  bodyGrad.addColorStop(0.32, '#16A34A')
  bodyGrad.addColorStop(1, '#14532D')
  ctx.fillStyle = bodyGrad
  ctx.fill()

  ctx.save()
  tracePin(r - 0.5, tipY - 1)
  ctx.clip()
  const glossGrad = ctx.createRadialGradient(cx - 11, cy - 15, 2, cx - 8, cy - 12, 34)
  glossGrad.addColorStop(0, 'rgba(201, 243, 48, 0.44)')
  glossGrad.addColorStop(0.58, 'rgba(201, 243, 48, 0.10)')
  glossGrad.addColorStop(1, 'rgba(201, 243, 48, 0)')
  ctx.fillStyle = glossGrad
  ctx.fillRect(10, 4, 76, 64)
  ctx.restore()

  ctx.save()
  ctx.shadowColor = 'rgba(20, 83, 45, 0.22)'
  ctx.shadowBlur = 4
  ctx.shadowOffsetY = 1.5
  ctx.fillStyle = '#FAFDF7'
  ctx.beginPath()
  ctx.arc(cx, cy, 16.4, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()

  ctx.beginPath()
  ctx.arc(cx, cy, 16.4, 0, Math.PI * 2)
  ctx.lineWidth = 1.8
  ctx.strokeStyle = '#C9F330'
  ctx.stroke()

  ctx.fillStyle = '#15803D'
  ctx.beginPath()
  ctx.moveTo(cx + 1.4, cy - 10.0)
  ctx.lineTo(cx - 7.5, cy + 1.2)
  ctx.lineTo(cx - 1.0, cy + 1.2)
  ctx.lineTo(cx - 2.3, cy + 10.0)
  ctx.lineTo(cx + 7.5, cy - 1.2)
  ctx.lineTo(cx + 0.8, cy - 1.2)
  ctx.closePath()
  ctx.fill()

  ctx.fillStyle = '#82B82E'
  ctx.beginPath()
  ctx.moveTo(cx + 1.4, cy - 10.0)
  ctx.lineTo(cx - 4.0, cy - 1.2)
  ctx.lineTo(cx + 0.2, cy - 1.2)
  ctx.closePath()
  ctx.fill()

  return ctx.getImageData(0, 0, 96, 112)
}

const initDirectoryMap = async () => {
  await nextTick()
  if (!mapContainer.value) return

  if (dirMap) {
    dirMap.resize()
    return
  }

  dirMap = new maplibregl.Map({
    container: mapContainer.value,
    style: '/data/indonesia-atlas-style.json',
    center: [118.0, -2.5],
    zoom: 4.5,
    minZoom: 3.6,
    maxBounds: [
      [88.0, -18.0],
      [148.0, 12.0],
    ],
    attributionControl: false,
  })

  dirMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right')
  dirHoverPopup = new maplibregl.Popup({
    closeButton: false,
    closeOnClick: false,
    offset: 14,
    className: 'gn-atlas-popup',
    maxWidth: '300px',
  })

  dirMap.on('load', async () => {
    dirMap?.resize()
    if (dirMap && !dirMap.hasImage('pltp-pin-operational')) {
      dirMap.addImage('pltp-pin-operational', makePltpPinImageData(), { pixelRatio: 2 })
    }

    const operationalExpr: any = [
      'any',
      ['==', ['get', 'development_status'], 'operation'],
      ['>', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0],
    ]
    if (dirMap?.getLayer('wkp-points-circle')) {
      dirMap.setFilter('wkp-points-circle', [
        'all',
        ['in', ['get', 'feature_type'], ['literal', ['wkp_point', 'power_plant']]],
        ['!', operationalExpr],
      ])
    }
    if (dirMap && !dirMap.getLayer('wkp-points-pin')) {
      dirMap.addLayer(
        {
          id: 'wkp-points-pin',
          type: 'symbol',
          source: 'wkp-data',
          filter: ['all', ['in', ['get', 'feature_type'], ['literal', ['wkp_point', 'power_plant']]], operationalExpr],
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
        },
        dirMap.getLayer('label-indo-country') ? 'label-indo-country' : undefined,
      )
    }

    syncDirectoryPolygonVisibility()
    if (props.allGeojson?.features?.length) {
      const src = dirMap?.getSource('wkp-data') as maplibregl.GeoJSONSource
      if (src) src.setData(props.allGeojson)
    } else {
      try {
        const res = await fetch('/api/v1/atlas/wkp')
        if (res.ok) {
          const data = await res.json()
          const src = dirMap?.getSource('wkp-data') as maplibregl.GeoJSONSource
          if (src) src.setData(data)
        }
      } catch {}
    }
  })

  dirMap.on('mousemove', (e) => {
    if (!dirMap || !dirHoverPopup) return
    const queryLayers = ['wkp-polygons-fill', 'wkp-points-circle', 'wkp-points-pin'].filter((lid) => dirMap?.getLayer(lid))
    const features = dirMap.queryRenderedFeatures(e.point, {
      layers: queryLayers,
    })

    if (features && features.length > 0) {
      dirMap.getCanvas().style.cursor = 'pointer'
      const node = buildMapPopupNode(features[0].properties || {})
      dirHoverPopup.setLngLat(e.lngLat).setDOMContent(node).addTo(dirMap)
    } else {
      dirMap.getCanvas().style.cursor = ''
      dirHoverPopup.remove()
    }
  })

  dirMap.on('click', (e) => {
    if (!dirMap) return
    const queryLayers = ['wkp-polygons-fill', 'wkp-points-circle', 'wkp-points-pin'].filter((lid) => dirMap?.getLayer(lid))
    const features = dirMap.queryRenderedFeatures(e.point, {
      layers: queryLayers,
    })
    if (features && features.length > 0) {
      selectWkpOnMap(features[0].properties)
    }
  })
}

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
    try {
      bbox = JSON.parse(bbox)
    } catch {}
  }

  if (Array.isArray(bbox) && bbox.length === 4) {
    dirMap.fitBounds(bbox as [number, number, number, number], {
      padding: 64,
      maxZoom: 11,
      duration: 950,
    })
  } else if (wkpProps.longitude && wkpProps.latitude) {
    dirMap.flyTo({
      center: [Number(wkpProps.longitude), Number(wkpProps.latitude)],
      zoom: 9.2,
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
  if (searchTimer) clearTimeout(searchTimer)
  dirHoverPopup?.remove()
  dirMap?.remove()
  dirMap = null
})
</script>

<template>
  <PublicLayout>
    <Head title="Direktori WKP — Wilayah Kerja Panas Bumi Indonesia" />

    <div class="min-h-screen bg-geonusa-bg pb-6">
      <!-- =========================================================
           HERO & NATIONAL SUMMARY HEADER (Seamless Behind Navbar + Flush Width)
           ========================================================= -->
      <section class="relative -mt-16 pt-22 sm:pt-24 pb-7 px-4 sm:px-6 lg:px-8 overflow-hidden bg-gradient-to-b from-[#F4F9EC] via-[#F9FBF6] to-geonusa-bg">
        <!-- Soft fresh lime glow behind header -->
        <div class="absolute -top-20 right-0 w-[560px] h-[380px] bg-gradient-to-bl from-[#C9F330]/18 via-[#82B82E]/8 to-transparent rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -top-20 left-0 w-[480px] h-[340px] bg-gradient-to-br from-[#F4FCE3]/50 via-[#82B82E]/10 to-transparent rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto">
          <!-- Breadcrumb & Official Eyebrow -->
          <div class="flex flex-wrap items-center gap-2.5 text-xs text-[#5A6B58] mb-4">
            <Link href="/" class="hover:text-[#5C9A11] transition-colors font-medium">Beranda</Link>
            <span class="text-[#C8D4C2]">/</span>
            <span class="text-[#5C9A11] font-semibold">Direktori WKP</span>
            <span class="hidden sm:inline-block mx-1 text-[#C8D4C2]">&bull;</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/95 shadow-[0_2px_8px_rgba(20,38,8,0.04)] text-[11px] font-semibold text-[#4D7C0F]">
              <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E]"></span>
              Basis Data Konsesi Resmi KESDM
            </span>
          </div>

          <!-- Title & Primary Atlas CTA -->
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-3xl">
              <h1 class="font-display text-3xl sm:text-4xl font-semibold tracking-tight text-[#111C10] leading-[1.16]">
                Direktori Wilayah Kerja
                <span class="text-[#5C9A11]">
                  Panas Bumi Indonesia
                </span>
              </h1>
              <p class="text-sm sm:text-[15px] text-[#5A6B58] mt-2.5 leading-relaxed">
                Eksplorasi {{ totalCount }} wilayah konsesi panas bumi resmi di seluruh kepulauan Nusantara — dilengkapi status tahapan pengusahaan, estimasi cadangan energi, luas wilayah, serta badan usaha pengembang.
              </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
              <Link
                href="/atlas"
                class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_6px_18px_rgba(163,217,34,0.28)] transition-all duration-200 hover:-translate-y-0.5 group"
              >
                <svg class="w-4 h-4 text-[#142608] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                  <line x1="8" y1="2" x2="8" y2="18"></line>
                  <line x1="16" y1="6" x2="16" y2="22"></line>
                </svg>
                <span>Buka Peta Geothermal Atlas</span>
                <span class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
              </Link>
            </div>
          </div>

          <!-- Clean 4-Card National Summary Strip (Borderless Floating) -->
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-7">
            <div class="bg-white rounded-[22px] px-4 sm:px-5 py-4 shadow-[0_6px_24px_rgba(20,38,8,0.04)] flex items-center gap-3.5">
              <div class="w-10 h-10 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
              </div>
              <div class="min-w-0">
                <div class="font-display text-xl sm:text-2xl font-semibold text-[#111C10] tracking-tight tabular-nums leading-none">
                  {{ totalCount }}
                </div>
                <div class="text-[11.5px] text-[#5A6B58] font-medium mt-1 truncate">Wilayah Kerja Resmi</div>
              </div>
            </div>

            <div class="bg-white rounded-[22px] px-4 sm:px-5 py-4 shadow-[0_6px_24px_rgba(20,38,8,0.04)] flex items-center gap-3.5">
              <div class="w-10 h-10 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
              </div>
              <div class="min-w-0">
                <div class="font-display text-xl sm:text-2xl font-semibold text-[#111C10] tracking-tight tabular-nums leading-none">
                  {{ summaryStats?.operationalCount ?? 14 }}
                </div>
                <div class="text-[11.5px] text-[#5A6B58] font-medium mt-1 truncate">WKP Tahap Operasi</div>
              </div>
            </div>

            <div class="bg-white rounded-[22px] px-4 sm:px-5 py-4 shadow-[0_6px_24px_rgba(20,38,8,0.04)] flex items-center gap-3.5">
              <div class="w-10 h-10 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
              </div>
              <div class="min-w-0">
                <div class="font-display text-xl sm:text-2xl font-semibold text-[#111C10] tracking-tight tabular-nums leading-none">
                  {{ (summaryStats?.installedMw ?? 2323.2).toLocaleString('id-ID') }} <span class="text-xs font-semibold text-[#5C9A11]">MW</span>
                </div>
                <div class="text-[11.5px] text-[#5A6B58] font-medium mt-1 truncate">Kapasitas PLTP Aktif</div>
              </div>
            </div>

            <div class="bg-white rounded-[22px] px-4 sm:px-5 py-4 shadow-[0_6px_24px_rgba(20,38,8,0.04)] flex items-center gap-3.5">
              <div class="w-10 h-10 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
              </div>
              <div class="min-w-0">
                <div class="font-display text-xl sm:text-2xl font-semibold text-[#111C10] tracking-tight tabular-nums leading-none">
                  {{ options.provinces.length }} <span class="text-xs font-semibold text-[#5C9A11]">Provinsi</span>
                </div>
                <div class="text-[11.5px] text-[#5A6B58] font-medium mt-1 truncate">Sebaran Kepulauan RI</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- =========================================================
           MAIN DIRECTORY CONTENT (Flush max-w-7xl Matching Navbar)
           ========================================================= -->
      <section class="px-4 sm:px-6 lg:px-8 pt-7">
        <div class="max-w-7xl mx-auto">
        <!-- Refined Search, Corridor Pills & Filter Command Bar -->
        <div class="bg-white rounded-[26px] shadow-[0_6px_26px_rgba(20,38,8,0.04)] p-4 sm:p-5 mb-7 space-y-4">
          <!-- Row 1: Quick Island Corridor Filter Pills -->
          <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <button
              type="button"
              @click="island = ''"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all shrink-0 cursor-pointer"
              :class="!island
                ? 'bg-[#C9F330] text-[#142608] font-bold shadow-[0_2px_8px_rgba(163,217,34,0.28)]'
                : 'bg-[#F4F7F0] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#4D7C0F]'"
            >
              <span>Semua Kepulauan</span>
              <span
                class="px-1.5 py-0.2 rounded-full text-[10px] tabular-nums"
                :class="!island ? 'bg-[#142608]/12 text-[#142608]' : 'bg-white text-[#5A6B58]'"
              >
                {{ totalCount }}
              </span>
            </button>

            <button
              v-for="isl in options.islands"
              :key="isl"
              type="button"
              @click="selectIslandPill(isl)"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all shrink-0 cursor-pointer"
              :class="island === isl
                ? 'bg-[#C9F330] text-[#142608] font-bold shadow-[0_2px_8px_rgba(163,217,34,0.28)]'
                : 'bg-[#F4F7F0] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#4D7C0F]'"
            >
              <span>{{ isl }}</span>
              <span
                v-if="summaryStats?.islandCounts?.[isl]"
                class="px-1.5 py-0.2 rounded-full text-[10px] tabular-nums"
                :class="island === isl ? 'bg-[#142608]/12 text-[#142608]' : 'bg-white text-[#5A6B58]'"
              >
                {{ summaryStats.islandCounts[isl] }}
              </span>
            </button>
          </div>

          <!-- Row 2: Search Input + Sort Dropdown + Segmented View Switcher -->
          <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3 pt-1">
            <!-- Search Input -->
            <div class="relative flex-1">
              <svg class="w-4 h-4 text-[#8A998E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input
                v-model="search"
                type="text"
                placeholder="Cari nama WKP, kode wilayah, provinsi, atau kabupaten..."
                class="w-full text-sm rounded-xl border-0 bg-[#F6F9F2] pl-10 pr-9 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#82B82E]/35 transition-all"
              />
              <button
                v-if="search"
                type="button"
                @click="search = ''"
                class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-[#E6ECE0] hover:bg-[#D5DFCC] text-[#4A5948] flex items-center justify-center text-xs cursor-pointer"
                title="Hapus pencarian"
              >
                &times;
              </button>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5">
              <!-- Custom Sort Select -->
              <div class="relative flex-1 sm:flex-initial sm:min-w-[215px]">
                <select
                  v-model="sort"
                  aria-label="Urutkan WKP"
                  class="w-full appearance-none text-xs font-medium rounded-xl border-0 bg-[#F6F9F2] hover:bg-[#EFF5E8] pl-3.5 pr-9 py-2.5 text-[#111C10] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#82B82E]/35 transition-all cursor-pointer"
                >
                  <option value="priority">Urutan: Operasional &amp; Utama</option>
                  <option value="name_asc">Urutan: Nama WKP (A – Z)</option>
                  <option value="potential_desc">Urutan: Potensi Tertinggi</option>
                  <option value="area_desc">Urutan: Luas Konsesi Terluas</option>
                  <option value="newest">Urutan: Terbaru Ditambahkan</option>
                </select>
                <svg class="w-4 h-4 text-[#8A998E] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </div>

              <!-- Segmented View Switcher -->
              <div class="inline-flex items-center rounded-xl p-1 bg-[#F3F6EE] shrink-0">
                <button
                  type="button"
                  @click="viewMode = 'grid'"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                  :class="viewMode === 'grid'
                    ? 'bg-white text-[#111C10] shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]'"
                >
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                  </svg>
                  <span>Grid</span>
                </button>

                <button
                  type="button"
                  @click="viewMode = 'table'"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                  :class="viewMode === 'table'
                    ? 'bg-white text-[#111C10] shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]'"
                >
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                  </svg>
                  <span>Tabel</span>
                </button>

                <button
                  type="button"
                  @click="viewMode = 'map'"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                  :class="viewMode === 'map'
                    ? 'bg-[#C9F330] text-[#142608] shadow-2xs'
                    : 'text-[#5A6B58] hover:text-[#111C10]'"
                >
                  <svg class="w-3.5 h-3.5" :class="viewMode === 'map' ? 'text-[#142608]' : 'text-[#5C9A11]'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                  </svg>
                  <span>Peta GIS</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Row 3: Faceted Dropdowns (Provinsi, Status Pengembangan, Badan Usaha) -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3.5 border-t border-[#EFF3EA]">
            <div>
              <label class="block text-[10.5px] font-bold uppercase tracking-wider text-[#8A998E] mb-1.5">
                Provinsi
              </label>
              <div class="relative">
                <select
                  v-model="province"
                  class="w-full appearance-none text-xs font-medium rounded-xl border-0 bg-[#F6F9F2] hover:bg-[#EFF5E8] pl-3 pr-8 py-2 text-[#111C10] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#82B82E]/35 transition-all cursor-pointer"
                >
                  <option value="">Semua Provinsi ({{ options.provinces.length }})</option>
                  <option v-for="prv in options.provinces" :key="prv" :value="prv">{{ prv }}</option>
                </select>
                <svg class="w-3.5 h-3.5 text-[#8A998E] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </div>
            </div>

            <div>
              <label class="block text-[10.5px] font-bold uppercase tracking-wider text-[#8A998E] mb-1.5">
                Tahap Pengembangan
              </label>
              <div class="relative">
                <select
                  v-model="status"
                  class="w-full appearance-none text-xs font-medium rounded-xl border-0 bg-[#F6F9F2] hover:bg-[#EFF5E8] pl-3 pr-8 py-2 text-[#111C10] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#82B82E]/35 transition-all cursor-pointer"
                >
                  <option value="">Semua Tahap Pengembangan</option>
                  <option v-for="st in options.statuses" :key="st.value" :value="st.value">{{ st.label }}</option>
                </select>
                <svg class="w-3.5 h-3.5 text-[#8A998E] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </div>
            </div>

            <div>
              <label class="block text-[10.5px] font-bold uppercase tracking-wider text-[#8A998E] mb-1.5">
                Badan Usaha / Pengembang
              </label>
              <div class="relative">
                <select
                  v-model="developer"
                  class="w-full appearance-none text-xs font-medium rounded-xl border-0 bg-[#F6F9F2] hover:bg-[#EFF5E8] pl-3 pr-8 py-2 text-[#111C10] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#82B82E]/35 transition-all cursor-pointer"
                >
                  <option value="">Semua Pengembang</option>
                  <option v-for="dev in options.developers" :key="dev.id" :value="String(dev.id)">{{ dev.name }}</option>
                </select>
                <svg class="w-3.5 h-3.5 text-[#8A998E] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </div>
            </div>
          </div>

          <!-- Row 4: Result Summary & Active Filter Chips -->
          <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#EFF3EA] text-xs text-[#5A6B58]">
            <div class="flex flex-wrap items-center gap-2">
              <span>
                Menampilkan <strong class="text-[#111C10] font-semibold">{{ wkps.total }}</strong> dari
                <strong class="text-[#111C10] font-semibold">{{ totalCount }}</strong> Wilayah Kerja Panas Bumi
              </span>

              <!-- Active Filter Chips -->
              <span
                v-if="island"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[11px] font-semibold"
              >
                {{ island }}
                <button type="button" @click="island = ''" class="hover:text-[#142608] ml-0.5 cursor-pointer">&times;</button>
              </span>

              <span
                v-if="province"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[11px] font-semibold"
              >
                {{ province }}
                <button type="button" @click="province = ''" class="hover:text-[#142608] ml-0.5 cursor-pointer">&times;</button>
              </span>

              <span
                v-if="status"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[11px] font-semibold"
              >
                {{ selectedStatusLabel }}
                <button type="button" @click="status = ''" class="hover:text-[#142608] ml-0.5 cursor-pointer">&times;</button>
              </span>

              <span
                v-if="developer && selectedDeveloperName"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[11px] font-semibold"
              >
                {{ selectedDeveloperName }}
                <button type="button" @click="developer = ''" class="hover:text-[#142608] ml-0.5 cursor-pointer">&times;</button>
              </span>
            </div>

            <button
              v-if="hasActiveFilters"
              type="button"
              @click="resetFilters"
              class="inline-flex items-center gap-1 text-xs text-[#5C9A11] hover:text-[#142608] font-semibold transition-colors cursor-pointer"
            >
              <span>Reset Semua Filter</span>
            </button>
          </div>
        </div>

        <!-- =========================================================
             1. GRID VIEW (Clean, Borderless Floating Editorial Cards)
             ========================================================= -->
        <div v-if="viewMode === 'grid' && wkps.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <article
            v-for="(wkp, idx) in wkps.data"
            :key="wkp.id"
            class="rounded-[26px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.045)] hover:shadow-[0_16px_38px_rgba(130,184,46,0.14)] hover:-translate-y-0.5 transition-all duration-300 flex flex-col justify-between overflow-hidden group"
          >
            <div>
              <!-- Card Visual Header -->
              <Link :href="'/wkp/' + wkp.slug" class="block relative w-full h-[206px] overflow-hidden bg-[#F4FCE3]">
                <!-- A. Verified Authentic Field / PLTP Photograph -->
                <template v-if="wkp.image_url">
                  <img
                    :src="wkp.image_url"
                    :alt="wkp.name"
                    :loading="idx < 6 ? 'eager' : 'lazy'"
                    decoding="async"
                    class="w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-[1.04]"
                  />
                  <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-black/5 to-transparent pointer-events-none"></div>
                </template>

                <!-- B. Clean Topographic Lime Canvas -->
                <template v-else>
                  <div class="w-full h-full bg-gradient-to-br from-[#F7FCEB] via-[#EFFAD4] to-[#E2F3BC] relative flex flex-col items-center justify-center p-5 select-none">
                    <!-- Clean Topographic Contour SVG Waves -->
                    <svg class="absolute inset-0 w-full h-full opacity-40 pointer-events-none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 360 212" preserveAspectRatio="none">
                      <path d="M-30,45 Q75,95 180,48 T390,52" fill="none" stroke="#65A30D" stroke-width="1" stroke-opacity="0.35" stroke-dasharray="4 4" />
                      <path d="M-30,88 Q90,138 195,88 T390,90" fill="none" stroke="#65A30D" stroke-width="1" stroke-opacity="0.28" />
                      <path d="M-30,132 Q105,180 210,130 T390,134" fill="none" stroke="#65A30D" stroke-width="1" stroke-opacity="0.35" stroke-dasharray="4 4" />
                      <path d="M-30,174 Q95,215 205,172 T390,176" fill="none" stroke="#65A30D" stroke-width="1" stroke-opacity="0.24" />
                      <line x1="180" y1="0" x2="180" y2="212" stroke="#65A30D" stroke-width="0.6" stroke-opacity="0.16" />
                      <line x1="0" y1="106" x2="360" y2="106" stroke="#65A30D" stroke-width="0.6" stroke-opacity="0.16" />
                    </svg>

                    <!-- Center Botanical Cartographic Emblem -->
                    <div class="relative z-10 flex flex-col items-center text-center">
                      <div class="w-11 h-11 rounded-2xl bg-white/95 shadow-2xs flex items-center justify-center text-[#5C9A11] mb-2">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-10 4 6 3-4 5 8H3z" />
                        </svg>
                      </div>
                      <span class="px-2.5 py-0.5 rounded-full bg-white/95 text-[10px] font-mono font-semibold text-[#4D7C0F] tracking-wide shadow-2xs">
                        <template v-if="wkp.latitude && wkp.longitude">
                          {{ Number(wkp.latitude).toFixed(3) }}°, {{ Number(wkp.longitude).toFixed(3) }}°
                        </template>
                        <template v-else>
                          EPSG:4326 &middot; KESDM RI
                        </template>
                      </span>
                    </div>

                    <div class="absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-[#142608]/25 via-[#142608]/5 to-transparent pointer-events-none"></div>
                  </div>
                </template>

                <!-- Top-Left: Frosted White Island & Status Pills -->
                <div class="absolute top-3.5 left-3.5 right-3.5 z-10 flex items-center justify-between gap-2">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/94 backdrop-blur-md text-[#111C10] shadow-xs">
                      {{ wkp.island || 'Nusantara' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/94 backdrop-blur-md text-[#111C10] shadow-xs">
                      <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(wkp.development_status)"></span>
                      {{ getDevStatusLabel(wkp.development_status) }}
                    </span>
                  </div>
                </div>

                <!-- Bottom Overlay: Location & Verified Potential Pill -->
                <div class="absolute bottom-3 left-3.5 right-3.5 z-10 flex items-end justify-between gap-2">
                  <p class="text-[11.5px] font-medium text-white drop-shadow-xs truncate">
                    {{ wkp.province }}{{ wkp.regency ? ' · ' + wkp.regency : '' }}
                  </p>
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#C9F330] text-[#142608] shadow-xs shrink-0 tabular-nums">
                    <span>⚡</span>
                    <span>{{ formatPotential(wkp) }}</span>
                  </span>
                </div>
              </Link>

              <!-- Card Body -->
              <div class="p-5 pb-4">
                <!-- Code & Asset Indicator Row -->
                <div class="flex items-center justify-between gap-2 mb-2">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[10.5px] font-mono font-semibold text-[#4D7C0F]">
                    {{ wkp.code || 'KONSESI RESMI' }}
                  </span>
                  <span
                    v-if="wkp.power_plants_count && wkp.power_plants_count > 0"
                    class="text-[11px] font-semibold text-[#5C9A11]"
                  >
                    {{ wkp.power_plants_count }} PLTP Aktif
                  </span>
                  <span v-else class="text-[11px] text-[#8A998E] font-medium">
                    Polygon Terverifikasi
                  </span>
                </div>

                <!-- Crisp WKP Name -->
                <Link :href="'/wkp/' + wkp.slug" class="block">
                  <h3
                    class="text-[17px] font-bold text-[#111C10] tracking-[-0.012em] leading-snug group-hover:text-[#4D7C0F] transition-colors truncate"
                    :title="wkp.name"
                  >
                    {{ formatCleanWkpName(wkp.name) }}
                  </h3>
                </Link>

                <!-- Clean 2-Column Technical Metric Box (Borderless Soft Wash) -->
                <div class="mt-3.5 grid grid-cols-2 gap-2.5 p-3 rounded-2xl bg-[#FAFDF7]">
                  <div>
                    <span class="block text-[10.5px] font-medium text-[#8A998E]">
                      {{ getPotentialTypeLabel(wkp) }}
                    </span>
                    <span class="block text-sm font-bold text-[#111C10] mt-0.5 tabular-nums">
                      {{ formatPotential(wkp) }}
                    </span>
                  </div>
                  <div class="border-l border-[#EFF3EA] pl-3">
                    <span class="block text-[10.5px] font-medium text-[#8A998E]">
                      Luas Konsesi
                    </span>
                    <span class="block text-sm font-bold text-[#111C10] mt-0.5 tabular-nums">
                      {{ formatArea(wkp.area_km2) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Card Footer: Developer + Clean Lime Action -->
            <div class="px-5 pb-5 pt-1">
              <div class="pt-3.5 border-t border-[#EFF3EA] flex items-center justify-between gap-3">
                <div class="min-w-0 flex items-center gap-2">
                  <div class="w-6 h-6 rounded-lg bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                  </div>
                  <span
                    class="text-xs font-medium text-[#5A6B58] truncate"
                    :title="wkp.developer?.name || wkp.operator?.name || 'Ditjen EBTKE Kementerian ESDM'"
                  >
                    {{ wkp.developer?.name || wkp.operator?.name || 'Kementerian ESDM RI' }}
                  </span>
                </div>

                <Link
                  :href="'/wkp/' + wkp.slug"
                  class="inline-flex items-center gap-1 px-3.5 py-2 rounded-full bg-[#F4FCE3] text-[#4D7C0F] group-hover:bg-[#C9F330] group-hover:text-[#142608] text-xs font-semibold transition-all duration-200 shrink-0"
                >
                  <span>Profil WKP</span>
                  <span class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
                </Link>
              </div>
            </div>
          </article>
        </div>

        <!-- =========================================================
             2. TABLE VIEW (Clean Borderless Data Table)
             ========================================================= -->
        <div
          v-else-if="viewMode === 'table' && wkps.data.length > 0"
          class="bg-white rounded-[26px] shadow-[0_6px_26px_rgba(20,38,8,0.04)] overflow-hidden"
        >
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#EFF3EA] text-xs text-left">
              <thead class="bg-[#FAFDF7] text-[#8A998E] uppercase text-[10.5px] font-bold tracking-wider">
                <tr>
                  <th class="px-6 py-4">Wilayah Kerja (WKP)</th>
                  <th class="px-4 py-4">Lokasi &amp; Kepulauan</th>
                  <th class="px-4 py-4">Tahap</th>
                  <th class="px-4 py-4 text-right">Potensi Energi</th>
                  <th class="px-4 py-4 text-right">Luas Area</th>
                  <th class="px-4 py-4">Pengembang / Operator</th>
                  <th class="px-6 py-4 text-right">Profil</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#F3F6EE]">
                <tr
                  v-for="wkp in wkps.data"
                  :key="wkp.id"
                  class="hover:bg-[#FAFDF7] transition-colors group"
                >
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div class="w-10 h-10 rounded-xl overflow-hidden bg-[#F4FCE3] shrink-0 flex items-center justify-center">
                        <img
                          v-if="wkp.image_url"
                          :src="wkp.image_url"
                          :alt="wkp.name"
                          loading="lazy"
                          class="w-full h-full object-cover"
                        />
                        <span v-else class="text-[10px] font-mono font-bold text-[#5C9A11]">WKP</span>
                      </div>
                      <div class="min-w-0">
                        <Link :href="'/wkp/' + wkp.slug" class="font-bold text-[13px] text-[#111C10] group-hover:text-[#4D7C0F] transition-colors block truncate max-w-[240px]">
                          {{ formatCleanWkpName(wkp.name) }}
                        </Link>
                        <span class="text-[11px] font-mono text-[#8A998E]">{{ wkp.code || '—' }}</span>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-4">
                    <div class="font-medium text-[#111C10]">{{ wkp.province }}</div>
                    <div class="text-[11px] text-[#8A998E]">{{ wkp.island || 'Nusantara' }}</div>
                  </td>
                  <td class="px-4 py-4">
                    <span
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold"
                      :class="getStatusBadgeClasses(wkp.development_status)"
                    >
                      <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(wkp.development_status)"></span>
                      {{ getDevStatusLabel(wkp.development_status) }}
                    </span>
                  </td>
                  <td class="px-4 py-4 text-right font-bold text-[#4D7C0F] tabular-nums">
                    {{ formatPotential(wkp) }}
                  </td>
                  <td class="px-4 py-4 text-right font-medium text-[#5A6B58] tabular-nums">
                    {{ formatArea(wkp.area_km2) }}
                  </td>
                  <td class="px-4 py-4 text-[#5A6B58] max-w-[210px] truncate">
                    {{ wkp.developer?.name || wkp.operator?.name || 'Kementerian ESDM RI' }}
                  </td>
                  <td class="px-6 py-4 text-right">
                    <Link
                      :href="'/wkp/' + wkp.slug"
                      class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#F4FCE3] hover:bg-[#C9F330] text-[#4D7C0F] hover:text-[#142608] font-semibold transition-colors"
                    >
                      <span>Detail</span>
                      <span>&rarr;</span>
                    </Link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- =========================================================
             3. MAP VIEW (Split Directory + Synchronized MapLibre GIS)
             ========================================================= -->
        <div v-else-if="viewMode === 'map' && wkps.data.length > 0" class="flex flex-col lg:flex-row gap-6 items-start">
          <!-- Left Column: Compact Interactive WKP Cards -->
          <div class="w-full lg:w-5/12 space-y-3 max-h-[700px] overflow-y-auto pr-1 scrollbar-thin">
            <div
              v-for="wkp in wkps.data"
              :key="wkp.id"
              class="p-4 rounded-[22px] bg-white transition-all cursor-pointer"
              :class="activeMapWkp?.id === wkp.id
                ? 'ring-2 ring-[#82B82E] shadow-[0_8px_24px_rgba(130,184,46,0.16)]'
                : 'shadow-[0_4px_18px_rgba(20,38,8,0.04)] hover:shadow-[0_10px_26px_rgba(130,184,46,0.1)]'"
              @click="selectWkpOnMap(wkp)"
            >
              <div class="flex items-center justify-between gap-2 mb-2">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold"
                  :class="getStatusBadgeClasses(wkp.development_status)"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(wkp.development_status)"></span>
                  {{ getDevStatusLabel(wkp.development_status) }}
                </span>
                <span class="text-[10.5px] font-mono font-semibold px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F]">
                  {{ wkp.code || 'WKP-' + wkp.id }}
                </span>
              </div>

              <h4 class="text-sm font-bold text-[#111C10] leading-snug">
                {{ formatCleanWkpName(wkp.name) }}
              </h4>
              <p class="text-xs text-[#5A6B58] mt-0.5 mb-3">
                {{ wkp.province }} &middot; {{ wkp.island || 'Nusantara' }}
              </p>

              <div class="grid grid-cols-2 gap-2 text-xs py-2.5 px-3 rounded-xl bg-[#FAFDF7] mb-3 tabular-nums">
                <div>
                  <span class="text-[10px] text-[#8A998E] block">Potensi</span>
                  <span class="font-bold text-[#111C10]">{{ formatPotential(wkp) }}</span>
                </div>
                <div class="border-l border-[#EFF3EA] pl-2.5">
                  <span class="text-[10px] text-[#8A998E] block">Luas Konsesi</span>
                  <span class="font-semibold text-[#5A6B58]">{{ formatArea(wkp.area_km2) }}</span>
                </div>
              </div>

              <div class="flex items-center justify-between text-xs pt-0.5">
                <button
                  type="button"
                  @click.stop="selectWkpOnMap(wkp)"
                  class="font-semibold text-[#5C9A11] hover:text-[#142608] inline-flex items-center gap-1 transition-colors cursor-pointer"
                >
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                  <span>Sorot di Peta</span>
                </button>
                <Link :href="'/wkp/' + wkp.slug" class="text-[#5A6B58] hover:text-[#4D7C0F] font-semibold transition-colors">
                  Profil WKP &rarr;
                </Link>
              </div>
            </div>
          </div>

          <!-- Right Column: Sticky MapLibre GIS Canvas -->
          <div class="w-full lg:w-7/12 sticky top-24">
            <div class="relative w-full h-[620px] sm:h-[700px] rounded-[28px] overflow-hidden shadow-[0_10px_34px_rgba(20,38,8,0.07)] bg-white">
              <div ref="mapContainer" class="w-full h-full"></div>

              <div
                v-if="activeMapWkp"
                class="absolute top-4 left-4 right-4 sm:right-auto sm:max-w-xs bg-white/95 backdrop-blur-md rounded-2xl p-3.5 shadow-[0_10px_28px_rgba(20,38,8,0.12)] z-10 text-xs"
              >
                <div class="flex items-center justify-between gap-2 mb-1">
                  <span class="font-bold text-[#111C10] truncate">{{ activeMapWkp.name }}</span>
                  <button
                    type="button"
                    @click="activeMapWkp = null"
                    class="w-5 h-5 rounded-full bg-[#F4F7F0] hover:bg-[#C9F330] text-[#142608] flex items-center justify-center text-xs cursor-pointer"
                  >
                    &times;
                  </button>
                </div>
                <p class="text-[11px] text-[#5A6B58] mb-2.5">
                  {{ activeMapWkp.province }} &middot; {{ activeMapWkp.development_status_label || activeMapWkp.development_status }}
                </p>
                <div class="flex items-center justify-between text-xs pt-2 border-t border-[#EFF3EA]">
                  <span class="font-bold text-[#4D7C0F]">
                    {{ activeMapWkp.proven_potential_mwe ? `${activeMapWkp.proven_potential_mwe} MWe` : 'Konsesi Sah' }}
                  </span>
                  <Link :href="'/wkp/' + (activeMapWkp.slug || '')" class="font-semibold text-[#5C9A11] hover:underline">
                    Buka Profil &rarr;
                  </Link>
                </div>
              </div>

              <div class="absolute bottom-3.5 left-3.5 bg-white/92 backdrop-blur-sm px-3 py-1 rounded-full shadow-xs text-[10.5px] font-mono font-medium text-[#4D7C0F] z-10">
                GEONUSA GIS &middot; EPSG:4326 (WGS 84)
              </div>

              <button
                type="button"
                @click="showWkpPolygons = !showWkpPolygons"
                class="absolute bottom-3.5 right-3.5 z-10 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full shadow-[0_6px_18px_rgba(20,38,8,0.12)] text-[11px] font-semibold transition-all cursor-pointer"
                :class="showWkpPolygons ? 'bg-[#C9F330] text-[#142608]' : 'bg-white/95 text-[#5A6B58] hover:text-[#111C10]'"
                title="Tampilkan atau sembunyikan batas area konsesi WKP"
              >
                <span class="w-2.5 h-2.5 rounded-xs border border-[#114B43]" :class="showWkpPolygons ? 'bg-[#82B82E]' : 'bg-transparent'"></span>
                <span>Polygon WKP: {{ showWkpPolygons ? 'Tampil' : 'Sembunyi' }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <GNEmptyState
          v-else
          title="Tidak Ada WKP yang Sesuai Kriteria"
          description="Tidak ditemukan data Wilayah Kerja Panas Bumi yang memenuhi pencarian dan kombinasi filter saat ini."
          actionText="Reset Semua Filter"
          @click="resetFilters"
        />

        <!-- =========================================================
             CLEAN ELEGANT PAGINATION BAR
             ========================================================= -->
        <div
          v-if="wkps.last_page > 1"
          class="mt-10 pt-6 border-t border-[#EFF3EA] flex flex-col sm:flex-row items-center justify-between gap-4"
        >
          <p class="text-xs text-[#5A6B58]">
            Halaman <strong class="text-[#111C10]">{{ wkps.current_page }}</strong> dari
            <strong class="text-[#111C10]">{{ wkps.last_page }}</strong>
            <span v-if="wkps.from && wkps.to">
              (Data {{ wkps.from }}–{{ wkps.to }} dari {{ wkps.total }} WKP)
            </span>
          </p>

          <nav class="flex flex-wrap items-center justify-center gap-1.5 text-xs" aria-label="Navigasi halaman WKP">
            <template v-for="link in wkps.links" :key="link.label">
              <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="px-3.5 py-2 rounded-full transition-all font-medium"
                :class="link.active
                  ? 'bg-[#C9F330] text-[#142608] font-bold shadow-[0_2px_10px_rgba(163,217,34,0.28)]'
                  : 'bg-white text-[#111C10] shadow-[0_2px_8px_rgba(20,38,8,0.04)] hover:bg-[#F4FCE3] hover:text-[#4D7C0F]'"
              >
                {{ formatPageLabel(link.label) }}
              </Link>
              <span
                v-else
                class="px-3.5 py-2 rounded-full bg-[#F4F7F0] text-[#9CA899] select-none"
              >
                {{ formatPageLabel(link.label) }}
              </span>
            </template>
          </nav>
        </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>
