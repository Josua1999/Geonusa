<script setup lang="ts">
import { ref, computed, reactive, onMounted, onUnmounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import { formatCoord, formatIdNumber, resolveVerificationMeta } from '@/utils/wkpVerification'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

interface SpatialObjectDetail {
  id: string
  layerKey: string
  layerLabel: string
  name: string
  category: string
  lng?: number
  lat?: number
  coordinates?: string | null
  attributes: { label: string; value: string }[]
  sourceName?: string | null
  verificationStatus?: string | null
}

const props = defineProps<{
  wkp: any
}>()

const mapContainer = ref<HTMLDivElement | null>(null)
const webglUnavailable = ref(false)
const basemapMode = ref<'topo' | 'satellite' | 'vector'>('topo')
const selectedObject = ref<SpatialObjectDetail | null>(null)
const showEmptyLayers = ref(false)
const copiedCoords = ref(false)
let map: maplibregl.Map | null = null
let wkpBoundsTuple: [[number, number], [number, number]] | null = null
const activeMarkers: { id: string; layerKey: string; marker: maplibregl.Marker }[] = []

const layersState = reactive<Record<string, boolean>>({
  wkp_boundary: true,
  admin_info: true,
  fields: true,
  wells_exploration: true,
  wells_production: true,
  wells_injection: true,
  manifestations: true,
  power_plants: true,
  geology_structure: true,
  fault: true,
  infrastructure: true,
  conservation_zone: true,
})

const wellsWithCoords = computed(() => (props.wkp.wells || []).filter((w: any) => w.latitude && w.longitude))
const spatialFeatures = computed(() => props.wkp.spatial_features || [])

const parseGeojson = (raw: any) => {
  if (!raw) return null
  try {
    return typeof raw === 'string' ? JSON.parse(raw) : raw
  } catch {
    return null
  }
}

const layerDefinitions = computed(() => {
  const countWellType = (t: string) => wellsWithCoords.value.filter((w: any) => w.well_type === t).length
  const countSpatial = (k: string) => spatialFeatures.value.filter((f: any) => f.layer_key === k).length

  return [
    { key: 'wkp_boundary', label: 'Batas Resmi WKP', color: '#5C9A11', count: props.wkp.geometry ? 1 : 0 },
    { key: 'admin_info', label: 'Titik Pusat & Administrasi', color: '#C9F330', count: props.wkp.latitude && props.wkp.longitude ? 1 : 0 },
    { key: 'fields', label: 'Lapangan Panas Bumi', color: '#82B82E', count: (props.wkp.fields || []).filter((f: any) => f.latitude && f.longitude).length },
    { key: 'power_plants', label: 'Lokasi Pembangkit (PLTP)', color: '#142608', count: (props.wkp.power_plants || []).filter((p: any) => p.latitude && p.longitude).length },
    { key: 'manifestations', label: 'Manifestasi Termal', color: '#ea580c', count: (props.wkp.manifestations || []).filter((m: any) => m.latitude && m.longitude).length },
    { key: 'fault', label: 'Sesar / Patahan', color: '#dc2626', count: countSpatial('fault') },
    { key: 'geology_structure', label: 'Struktur Geologi', color: '#64748b', count: countSpatial('geology_structure') },
    { key: 'conservation_zone', label: 'Kawasan Konservasi', color: '#15803d', count: countSpatial('conservation_zone') },
    { key: 'infrastructure', label: 'Infrastruktur Pendukung', color: '#0f766e', count: (props.wkp.infrastructure || []).filter((i: any) => i.latitude && i.longitude).length },
    { key: 'wells_exploration', label: 'Sumur Eksplorasi', color: '#0284c7', count: countWellType('exploration') },
    { key: 'wells_production', label: 'Sumur Produksi', color: '#16a34a', count: countWellType('production') },
    { key: 'wells_injection', label: 'Sumur Reinjeksi', color: '#7c3aed', count: countWellType('injection') },
  ]
})

const visibleLayerDefinitions = computed(() =>
  showEmptyLayers.value ? layerDefinitions.value : layerDefinitions.value.filter((l) => l.count > 0)
)

const wkpSummaryObject = computed<SpatialObjectDetail>(() => ({
  id: 'wkp-summary',
  layerKey: 'wkp_boundary',
  layerLabel: 'Batas Resmi Wilayah Kerja',
  name: props.wkp.name,
  category: props.wkp.code || 'WKP Nasional',
  lng: Number(props.wkp.longitude) || undefined,
  lat: Number(props.wkp.latitude) || undefined,
  coordinates: `${formatCoord(props.wkp.latitude, true)} · ${formatCoord(props.wkp.longitude, false)}`,
  attributes: [
    { label: 'Provinsi', value: props.wkp.province || 'Data belum tersedia' },
    { label: 'Kabupaten / Kota', value: props.wkp.regency || 'Data belum tersedia' },
    { label: 'Luas Konsesi', value: props.wkp.area_km2 ? `${formatIdNumber(props.wkp.area_km2, 0)} km²` : 'Data belum tersedia' },
    { label: 'Dasar Hukum', value: props.wkp.legal_basis || 'Data belum tersedia' },
  ],
  sourceName: props.wkp.data_source?.name || 'Ditjen EBTKE Kementerian ESDM',
  verificationStatus: props.wkp.verification_status || 'official',
}))

interface MapPointItem {
  id: string
  layerKey: string
  lng: number
  lat: number
  color: string
  size: number
  badge: string
  detail: SpatialObjectDetail
}

const allPointFeatures = computed<MapPointItem[]>(() => {
  const list: MapPointItem[] = []

  if (props.wkp.latitude && props.wkp.longitude) {
    list.push({
      id: 'admin-center',
      layerKey: 'admin_info',
      lng: Number(props.wkp.longitude),
      lat: Number(props.wkp.latitude),
      color: '#C9F330',
      size: 20,
      badge: 'W',
      detail: {
        id: 'admin-center',
        layerKey: 'admin_info',
        layerLabel: 'Titik Acuan WKP & Administrasi',
        name: props.wkp.name,
        category: props.wkp.code || 'WKP',
        lng: Number(props.wkp.longitude),
        lat: Number(props.wkp.latitude),
        coordinates: `${formatCoord(props.wkp.latitude, true)} · ${formatCoord(props.wkp.longitude, false)}`,
        attributes: [
          { label: 'Kabupaten / Kota', value: props.wkp.regency || 'Data belum tersedia' },
          { label: 'Elevasi Rata-Rata', value: props.wkp.elevation_m ? `±${formatIdNumber(props.wkp.elevation_m, 0)} mdpl` : 'Data belum tersedia' },
        ],
        sourceName: props.wkp.data_source?.name || 'Ditjen EBTKE ESDM',
        verificationStatus: props.wkp.verification_status || 'official',
      },
    })
  }

  ;(props.wkp.fields || []).forEach((f: any) => {
    if (!f.latitude || !f.longitude) return
    list.push({
      id: `field-${f.id}`,
      layerKey: 'fields',
      lng: Number(f.longitude),
      lat: Number(f.latitude),
      color: '#82B82E',
      size: 22,
      badge: 'L',
      detail: {
        id: `field-${f.id}`,
        layerKey: 'fields',
        layerLabel: 'Lapangan Panas Bumi',
        name: f.name,
        category: f.code || 'Field',
        lng: Number(f.longitude),
        lat: Number(f.latitude),
        coordinates: `${formatCoord(f.latitude, true)} · ${formatCoord(f.longitude, false)}`,
        attributes: [
          { label: 'Luas Lapangan', value: f.area_km2 ? `${formatIdNumber(f.area_km2)} km²` : 'Data belum tersedia' },
          { label: 'Status', value: f.status === 'operational' ? 'Beroperasi' : (f.status || 'Aktif') },
          { label: 'Keterangan', value: f.description || 'Lapangan panas bumi terintegrasi dalam WKP' },
        ],
        sourceName: 'Data Lapangan WKP GEONUSA',
        verificationStatus: 'official',
      },
    })
  })

  ;(props.wkp.power_plants || []).forEach((p: any) => {
    if (!p.latitude || !p.longitude) return
    list.push({
      id: `plant-${p.id}`,
      layerKey: 'power_plants',
      lng: Number(p.longitude),
      lat: Number(p.latitude),
      color: '#142608',
      size: 24,
      badge: 'P',
      detail: {
        id: `plant-${p.id}`,
        layerKey: 'power_plants',
        layerLabel: 'Lokasi Pembangkit (PLTP)',
        name: p.name,
        category: p.code || 'PLTP',
        lng: Number(p.longitude),
        lat: Number(p.latitude),
        coordinates: `${formatCoord(p.latitude, true)} · ${formatCoord(p.longitude, false)}`,
        attributes: [
          { label: 'Kapasitas Terpasang', value: p.installed_capacity_mw ? `${formatIdNumber(p.installed_capacity_mw)} MW` : 'Data belum tersedia' },
          { label: 'Status', value: p.status === 'operational' ? 'Beroperasi Komersial' : (p.status || '—') },
        ],
        sourceName: 'Ditjen EBTKE & Pengelola PLTP',
        verificationStatus: 'official',
      },
    })
  })

  ;(props.wkp.manifestations || []).forEach((m: any) => {
    if (!m.latitude || !m.longitude) return
    list.push({
      id: `manif-${m.id}`,
      layerKey: 'manifestations',
      lng: Number(m.longitude),
      lat: Number(m.latitude),
      color: '#ea580c',
      size: 20,
      badge: 'M',
      detail: {
        id: `manif-${m.id}`,
        layerKey: 'manifestations',
        layerLabel: 'Manifestasi Termal Permukaan',
        name: m.name,
        category: m.type || 'Manifestasi',
        lng: Number(m.longitude),
        lat: Number(m.latitude),
        coordinates: `${formatCoord(m.latitude, true)} · ${formatCoord(m.longitude, false)}`,
        attributes: [
          { label: 'Suhu', value: m.temperature_c ? `${formatIdNumber(m.temperature_c)}°C` : 'Data belum tersedia' },
          { label: 'pH Fluida', value: (m.ph ?? m.ph_level) ? formatIdNumber(m.ph ?? m.ph_level) : 'Data belum tersedia' },
          { label: 'Keterangan', value: m.description || 'Manifestasi panas bumi permukaan' },
        ],
        sourceName: 'Badan Geologi — PSDMBP',
        verificationStatus: 'official',
      },
    })
  })

  wellsWithCoords.value.forEach((w: any) => {
    const key = w.well_type === 'injection' ? 'wells_injection' : w.well_type === 'exploration' ? 'wells_exploration' : 'wells_production'
    const clr = w.well_type === 'injection' ? '#7c3aed' : w.well_type === 'exploration' ? '#0284c7' : '#5C9A11'
    list.push({
      id: `well-${w.id}`,
      layerKey: key,
      lng: Number(w.longitude),
      lat: Number(w.latitude),
      color: clr,
      size: 18,
      badge: 'S',
      detail: {
        id: `well-${w.id}`,
        layerKey: key,
        layerLabel: w.well_type === 'injection' ? 'Sumur Reinjeksi' : w.well_type === 'exploration' ? 'Sumur Eksplorasi' : 'Sumur Produksi',
        name: w.name,
        category: w.code || 'Well',
        lng: Number(w.longitude),
        lat: Number(w.latitude),
        coordinates: `${formatCoord(w.latitude, true)} · ${formatCoord(w.longitude, false)}`,
        attributes: [
          { label: 'Kedalaman', value: w.depth_m ? `${formatIdNumber(w.depth_m, 0)} m` : 'Data belum tersedia' },
          { label: 'Suhu Reservoir', value: w.temperature_c ? `${formatIdNumber(w.temperature_c)}°C` : 'Data belum tersedia' },
        ],
        sourceName: w.source_note || 'Basis Data Sumur',
        verificationStatus: w.verification_status || 'verified',
      },
    })
  })

  ;(props.wkp.infrastructure || []).forEach((inf: any) => {
    if (!inf.latitude || !inf.longitude) return
    list.push({
      id: `infra-${inf.id}`,
      layerKey: 'infrastructure',
      lng: Number(inf.longitude),
      lat: Number(inf.latitude),
      color: '#0f766e',
      size: 18,
      badge: 'I',
      detail: {
        id: `infra-${inf.id}`,
        layerKey: 'infrastructure',
        layerLabel: 'Infrastruktur Pendukung',
        name: inf.name,
        category: inf.type || 'Infrastruktur',
        lng: Number(inf.longitude),
        lat: Number(inf.latitude),
        coordinates: `${formatCoord(inf.latitude, true)} · ${formatCoord(inf.longitude, false)}`,
        attributes: [
          { label: 'Status', value: inf.status === 'operational' ? 'Operasional' : (inf.status || 'Aktif') },
          { label: 'Keterangan', value: inf.description || 'Fasilitas penunjang penyaluran energi' },
        ],
        sourceName: 'Basis Data Infrastruktur GEONUSA',
        verificationStatus: 'official',
      },
    })
  })

  return list
})

const quickJumpPoints = computed(() =>
  allPointFeatures.value.filter((pt) => layersState[pt.layerKey]).slice(0, 8)
)

const svgViewportData = computed(() => {
  const wkpPoly = parseGeojson(props.wkp.geometry)
  const wkpRing: number[][] = Array.isArray(wkpPoly?.coordinates?.[0]) ? wkpPoly.coordinates[0] : []

  const allLngs: number[] = []
  const allLats: number[] = []

  wkpRing.forEach(([lng, lat]) => {
    allLngs.push(lng)
    allLats.push(lat)
  })
  allPointFeatures.value.forEach((pt) => {
    allLngs.push(pt.lng)
    allLats.push(pt.lat)
  })
  spatialFeatures.value.forEach((sf: any) => {
    const geom = parseGeojson(sf.geometry)
    if (geom?.type === 'LineString' && Array.isArray(geom.coordinates)) {
      geom.coordinates.forEach(([lng, lat]: number[]) => { allLngs.push(lng); allLats.push(lat) })
    } else if (geom?.type === 'Polygon' && Array.isArray(geom.coordinates?.[0])) {
      geom.coordinates[0].forEach(([lng, lat]: number[]) => { allLngs.push(lng); allLats.push(lat) })
    }
  })

  if (allLngs.length === 0) return null

  const minLng = Math.min(...allLngs)
  const maxLng = Math.max(...allLngs)
  const minLat = Math.min(...allLats)
  const maxLat = Math.max(...allLats)
  const spanLng = Math.max(maxLng - minLng, 0.03)
  const spanLat = Math.max(maxLat - minLat, 0.03)
  const pad = 34
  const width = 480
  const height = 320
  const scale = Math.min((width - pad * 2) / spanLng, (height - pad * 2) / spanLat)
  const ox = (width - spanLng * scale) / 2
  const oy = (height - spanLat * scale) / 2

  const toXY = (lng: number, lat: number) => ({
    x: Number((ox + (lng - minLng) * scale).toFixed(1)),
    y: Number((height - (oy + (lat - minLat) * scale)).toFixed(1)),
  })

  const ptsToAttr = (ring: number[][]) =>
    ring.map(([lng, lat]) => {
      const { x, y } = toXY(lng, lat)
      return `${x},${y}`
    }).join(' ')

  const polygons = spatialFeatures.value
    .filter((sf: any) => ['geology_structure', 'conservation_zone'].includes(sf.layer_key))
    .map((sf: any) => {
      const geom = parseGeojson(sf.geometry)
      const ring: number[][] = geom?.coordinates?.[0] || []
      if (ring.length < 3) return null
      return {
        id: `sf-${sf.id}`,
        layerKey: sf.layer_key,
        points: ptsToAttr(ring),
        detail: {
          id: `sf-${sf.id}`,
          layerKey: sf.layer_key,
          layerLabel: sf.layer_key === 'conservation_zone' ? 'Kawasan Konservasi' : 'Struktur Geologi',
          name: sf.name,
          category: sf.layer_key === 'conservation_zone' ? 'Zona Penyangga Lingkungan' : 'Struktur Geologi Regional',
          attributes: [{ label: 'Keterangan', value: sf.properties?.description || 'Fitur geologi / lingkungan terdata' }],
          sourceName: sf.source_name,
          verificationStatus: sf.verification_status,
        } as SpatialObjectDetail,
      }
    })
    .filter(Boolean) as any[]

  const faults = spatialFeatures.value
    .filter((sf: any) => sf.layer_key === 'fault')
    .map((sf: any) => {
      const geom = parseGeojson(sf.geometry)
      const coords: number[][] = geom?.coordinates || []
      if (coords.length < 2) return null
      return {
        id: `sf-${sf.id}`,
        layerKey: 'fault',
        points: ptsToAttr(coords),
        detail: {
          id: `sf-${sf.id}`,
          layerKey: 'fault',
          layerLabel: 'Sesar / Patahan',
          name: sf.name,
          category: 'Patahan / Sesar Utama',
          attributes: [{ label: 'Keterangan', value: sf.properties?.description || 'Zona sesar pengendali permeabilitas' }],
          sourceName: sf.source_name,
          verificationStatus: sf.verification_status,
        } as SpatialObjectDetail,
      }
    })
    .filter(Boolean) as any[]

  const points = allPointFeatures.value.map((pt) => {
    const pos = toXY(pt.lng, pt.lat)
    return {
      ...pt,
      x: pos.x,
      y: pos.y,
    }
  })

  return {
    width,
    height,
    wkpPoints: wkpRing.length >= 3 ? ptsToAttr(wkpRing) : '',
    polygons,
    faults,
    points,
  }
})

const selectWkpSummary = () => {
  selectedObject.value = wkpSummaryObject.value
}

const focusPoint = (pt: MapPointItem) => {
  selectedObject.value = pt.detail
  if (map && !webglUnavailable.value && basemapMode.value !== 'vector') {
    map.flyTo({ center: [pt.lng, pt.lat], zoom: Math.max(map.getZoom(), 11.6), duration: 750 })
  }
}

const resetMapView = () => {
  selectWkpSummary()
  if (!map || webglUnavailable.value || basemapMode.value === 'vector') return
  if (wkpBoundsTuple) {
    map.fitBounds(wkpBoundsTuple, { padding: 36, maxZoom: 11.8, duration: 700 })
  } else if (props.wkp.longitude && props.wkp.latitude) {
    map.flyTo({ center: [Number(props.wkp.longitude), Number(props.wkp.latitude)], zoom: 10.2, duration: 700 })
  }
}

const switchBasemap = (mode: 'topo' | 'satellite' | 'vector') => {
  basemapMode.value = mode
  if (!map || webglUnavailable.value || mode === 'vector') return
  if (map.getLayer('topo-tiles-layer')) {
    map.setLayoutProperty('topo-tiles-layer', 'visibility', mode === 'topo' ? 'visible' : 'none')
  }
  if (map.getLayer('sat-tiles-layer')) {
    map.setLayoutProperty('sat-tiles-layer', 'visibility', mode === 'satellite' ? 'visible' : 'none')
  }
}

const syncLayerVisibility = (key: string) => {
  const visible = layersState[key]
  activeMarkers
    .filter((m) => m.layerKey === key)
    .forEach((m) => {
      m.marker.getElement().style.display = visible ? 'flex' : 'none'
    })

  if (!map) return
  const mapLayerIds: Record<string, string[]> = {
    wkp_boundary: ['wkp-poly-fill', 'wkp-poly-line'],
    geology_structure: ['geology-fill', 'geology-line'],
    fault: ['fault-line'],
    conservation_zone: ['conservation-fill', 'conservation-line'],
  }
  ;(mapLayerIds[key] || []).forEach((id) => {
    if (map?.getLayer(id)) {
      map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none')
    }
  })
}

const toggleLayer = (key: string) => {
  layersState[key] = !layersState[key]
  syncLayerVisibility(key)
}

const copyCoordinates = async (text?: string | null) => {
  if (!text || typeof navigator === 'undefined' || !navigator.clipboard) return
  try {
    await navigator.clipboard.writeText(text)
    copiedCoords.value = true
    setTimeout(() => { copiedCoords.value = false }, 1600)
  } catch {}
}

const createMarkerNode = (color: string, sizePx: number, labelChar: string) => {
  const el = document.createElement('button')
  el.type = 'button'
  el.style.width = `${sizePx}px`
  el.style.height = `${sizePx}px`
  el.style.borderRadius = '9999px'
  el.style.backgroundColor = color
  el.style.border = '2px solid #ffffff'
  el.style.color = color === '#C9F330' ? '#142608' : '#ffffff'
  el.style.fontSize = '10px'
  el.style.fontWeight = '700'
  el.style.display = 'flex'
  el.style.alignItems = 'center'
  el.style.justifyContent = 'center'
  el.style.boxShadow = '0 2px 8px rgba(20,38,8,0.3)'
  el.style.cursor = 'pointer'
  el.textContent = labelChar
  return el
}

onMounted(() => {
  selectWkpSummary()

  if (!mapContainer.value || !props.wkp.latitude || !props.wkp.longitude) {
    webglUnavailable.value = true
    return
  }

  const style = {
    version: 8,
    glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
    sources: {
      'topo-tiles': {
        type: 'raster',
        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}'],
        tileSize: 256,
        attribution: '&copy; Esri, USGS',
      },
      'sat-tiles': {
        type: 'raster',
        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
        tileSize: 256,
        attribution: '&copy; Esri',
      },
    },
    layers: [
      { id: 'topo-tiles-layer', type: 'raster', source: 'topo-tiles', minzoom: 0, maxzoom: 18 },
      { id: 'sat-tiles-layer', type: 'raster', source: 'sat-tiles', layout: { visibility: 'none' }, minzoom: 0, maxzoom: 18 },
    ],
  }

  try {
    map = new maplibregl.Map({
      container: mapContainer.value,
      style: style as any,
      center: [Number(props.wkp.longitude), Number(props.wkp.latitude)],
      zoom: 10.2,
      minZoom: 4.5,
      maxBounds: [[94.0, -11.5], [141.5, 6.5]],
      interactive: true,
    })

    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right')

    map.on('error', () => {
      // Keep interactive MapLibre controls if tiles fail, or fallback cleanly on WebGL context errors
    })

    map.on('load', () => {
      map?.resize()

      const geojson = parseGeojson(props.wkp.geometry)
      if (geojson) {
        map?.addSource('wkp-poly', {
          type: 'geojson',
          data: { type: 'Feature', geometry: geojson, properties: {} },
        })
        map?.addLayer({
          id: 'wkp-poly-fill',
          type: 'fill',
          source: 'wkp-poly',
          paint: { 'fill-color': '#82B82E', 'fill-opacity': 0.24 },
        })
        map?.addLayer({
          id: 'wkp-poly-line',
          type: 'line',
          source: 'wkp-poly',
          paint: { 'line-color': '#5C9A11', 'line-width': 2.4 },
        })
        map?.on('click', 'wkp-poly-fill', () => selectWkpSummary())

        if (geojson.coordinates?.[0]) {
          const coords = geojson.coordinates[0]
          let minLng = coords[0][0], maxLng = coords[0][0], minLat = coords[0][1], maxLat = coords[0][1]
          coords.forEach((pt: number[]) => {
            minLng = Math.min(minLng, pt[0]); maxLng = Math.max(maxLng, pt[0])
            minLat = Math.min(minLat, pt[1]); maxLat = Math.max(maxLat, pt[1])
          })
          wkpBoundsTuple = [[minLng, minLat], [maxLng, maxLat]]
          map?.fitBounds(wkpBoundsTuple, { padding: 36, maxZoom: 11.8 })
        }
      }

      const byLayer = (k: string) =>
        spatialFeatures.value
          .filter((f: any) => f.layer_key === k)
          .map((f: any) => ({
            type: 'Feature',
            geometry: parseGeojson(f.geometry),
            properties: {
              id: `sf-${f.id}`,
              name: f.name,
              description: f.properties?.description || '',
              source_name: f.source_name,
              verification_status: f.verification_status,
              layerLabel: k === 'fault' ? 'Sesar / Patahan' : k === 'conservation_zone' ? 'Kawasan Konservasi' : 'Struktur Geologi',
            },
          }))

      const geoList = byLayer('geology_structure')
      if (geoList.length > 0 && map) {
        map.addSource('geology-src', { type: 'geojson', data: { type: 'FeatureCollection', features: geoList } as any })
        map.addLayer({ id: 'geology-fill', type: 'fill', source: 'geology-src', paint: { 'fill-color': '#64748b', 'fill-opacity': 0.14 } })
        map.addLayer({ id: 'geology-line', type: 'line', source: 'geology-src', paint: { 'line-color': '#475569', 'line-width': 1.5, 'line-dasharray': [3, 2] } })
        map.on('click', 'geology-fill', (ev: any) => {
          const p = ev.features?.[0]?.properties
          if (p) {
            selectedObject.value = {
              id: p.id,
              layerKey: 'geology_structure',
              layerLabel: p.layerLabel,
              name: p.name,
              category: 'Struktur Geologi Regional',
              attributes: [{ label: 'Keterangan', value: p.description || 'Zona pengaruh struktur hidrotermal' }],
              sourceName: p.source_name,
              verificationStatus: p.verification_status,
            }
          }
        })
      }

      const consList = byLayer('conservation_zone')
      if (consList.length > 0 && map) {
        map.addSource('conservation-src', { type: 'geojson', data: { type: 'FeatureCollection', features: consList } as any })
        map.addLayer({ id: 'conservation-fill', type: 'fill', source: 'conservation-src', paint: { 'fill-color': '#15803d', 'fill-opacity': 0.18 } })
        map.addLayer({ id: 'conservation-line', type: 'line', source: 'conservation-src', paint: { 'line-color': '#15803d', 'line-width': 1.8 } })
        map.on('click', 'conservation-fill', (ev: any) => {
          const p = ev.features?.[0]?.properties
          if (p) {
            selectedObject.value = {
              id: p.id,
              layerKey: 'conservation_zone',
              layerLabel: p.layerLabel,
              name: p.name,
              category: 'Zona Penyangga Lingkungan',
              attributes: [{ label: 'Keterangan', value: p.description || 'Kawasan konservasi sekitar WKP' }],
              sourceName: p.source_name,
              verificationStatus: p.verification_status,
            }
          }
        })
      }

      const faultList = byLayer('fault')
      if (faultList.length > 0 && map) {
        map.addSource('fault-src', { type: 'geojson', data: { type: 'FeatureCollection', features: faultList } as any })
        map.addLayer({ id: 'fault-line', type: 'line', source: 'fault-src', paint: { 'line-color': '#dc2626', 'line-width': 2.5, 'line-dasharray': [4, 2] } })
        map.on('click', 'fault-line', (ev: any) => {
          const p = ev.features?.[0]?.properties
          if (p) {
            selectedObject.value = {
              id: p.id,
              layerKey: 'fault',
              layerLabel: p.layerLabel,
              name: p.name,
              category: 'Patahan / Sesar Utama',
              attributes: [{ label: 'Keterangan', value: p.description || 'Struktur sesar pengendali permeabilitas' }],
              sourceName: p.source_name,
              verificationStatus: p.verification_status,
            }
          }
        })
      }

      allPointFeatures.value.forEach((pt) => {
        if (!map) return
        const node = createMarkerNode(pt.color, pt.size, pt.badge)
        node.addEventListener('click', (e) => {
          e.stopPropagation()
          focusPoint(pt)
        })
        const mk = new maplibregl.Marker({ element: node }).setLngLat([pt.lng, pt.lat]).addTo(map)
        activeMarkers.push({ id: pt.id, layerKey: pt.layerKey, marker: mk })
      })
    })
  } catch {
    webglUnavailable.value = true
  }
})

onUnmounted(() => {
  map?.remove()
})
</script>

<template>
  <div class="bg-white rounded-[28px] shadow-[0_18px_48px_rgba(20,38,8,0.06)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch">
    <!-- Left Rail: Toggleable GIS Layers -->
    <div class="lg:col-span-3 p-5 sm:p-6 border-b lg:border-b-0 lg:border-r border-[#EFF3EA] flex flex-col justify-between gap-4 bg-[#F9FBF6]/70">
      <div class="space-y-3">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11]">Lapisan GIS</span>
          <button
            type="button"
            @click="showEmptyLayers = !showEmptyLayers"
            class="text-[11px] font-semibold text-[#6D827A] hover:text-[#5C9A11] cursor-pointer"
          >
            {{ showEmptyLayers ? 'Ringkas Layer Kosong' : 'Tampilkan Semua (12)' }}
          </button>
        </div>

        <div class="space-y-1.5 max-h-[340px] overflow-y-auto pr-1">
          <label
            v-for="layer in visibleLayerDefinitions"
            :key="layer.key"
            class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs cursor-pointer transition-all duration-150"
            :class="layersState[layer.key]
              ? 'bg-white text-[#111C10] shadow-2xs ring-1 ring-[#82B82E]/25'
              : 'text-[#6D827A] hover:bg-white/60'"
          >
            <span class="flex items-center gap-2 min-w-0">
              <input
                type="checkbox"
                :checked="layersState[layer.key]"
                @change="toggleLayer(layer.key)"
                class="rounded border-[#D7E2D2] text-[#5C9A11] focus:ring-[#82B82E]"
              />
              <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: layer.color }"></span>
              <span class="truncate font-medium">{{ layer.label }}</span>
            </span>
            <span
              class="text-[10px] font-mono font-bold shrink-0 px-1.5 py-0.5 rounded-full"
              :class="layer.count > 0 ? 'bg-[#F4FCE3] text-[#4D7C0F]' : 'bg-[#F9FBF6] text-[#6D827A]'"
            >
              {{ layer.count }}
            </span>
          </label>
        </div>
      </div>

      <Link
        :href="`/atlas?search=${encodeURIComponent(wkp.name)}`"
        class="inline-flex items-center justify-center gap-1.5 w-full px-4 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs font-bold transition-colors"
      >
        <span>Buka di Geothermal Atlas</span>
        <span>&rarr;</span>
      </Link>
    </div>

    <!-- Center: Interactive MapLibre + Interactive Multi-Layer SVG Fallback Viewport -->
    <div class="lg:col-span-6 bg-[#F4F8EF] min-h-[420px] sm:min-h-[490px] relative flex flex-col">
      <!-- Top Floating Map Controls -->
      <div class="absolute top-3.5 left-3.5 right-3.5 z-10 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="inline-flex items-center gap-1 rounded-full bg-white/95 backdrop-blur-md p-1 shadow-[0_6px_18px_rgba(20,38,8,0.08)] pointer-events-auto">
          <button
            v-if="!webglUnavailable"
            type="button"
            @click="switchBasemap('topo')"
            class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors cursor-pointer"
            :class="basemapMode === 'topo' ? 'bg-[#142608] text-[#C9F330]' : 'text-[#5A6B58] hover:text-[#111C10]'"
          >
            Topografi
          </button>
          <button
            v-if="!webglUnavailable"
            type="button"
            @click="switchBasemap('satellite')"
            class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors cursor-pointer"
            :class="basemapMode === 'satellite' ? 'bg-[#142608] text-[#C9F330]' : 'text-[#5A6B58] hover:text-[#111C10]'"
          >
            Satelit
          </button>
          <button
            type="button"
            @click="switchBasemap('vector')"
            class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors cursor-pointer"
            :class="webglUnavailable || basemapMode === 'vector' ? 'bg-[#142608] text-[#C9F330]' : 'text-[#5A6B58] hover:text-[#111C10]'"
          >
            Vektor WKP
          </button>
        </div>

        <button
          type="button"
          @click="resetMapView"
          class="px-3 py-1.5 rounded-full bg-white/95 backdrop-blur-md text-[11px] font-semibold text-[#142608] hover:bg-[#C9F330] shadow-[0_6px_18px_rgba(20,38,8,0.08)] transition-colors cursor-pointer pointer-events-auto"
        >
          Reset Fokus WKP
        </button>
      </div>

      <!-- MapLibre Canvas -->
      <div
        v-show="!webglUnavailable && basemapMode !== 'vector'"
        ref="mapContainer"
        class="w-full flex-1 min-h-[380px] sm:min-h-[430px]"
      ></div>

      <!-- Interactive Multi-Layer SVG Canvas (always crisp in Vektor mode / fallback) -->
      <div
        v-if="(webglUnavailable || basemapMode === 'vector') && svgViewportData"
        class="w-full flex-1 min-h-[380px] sm:min-h-[430px] bg-gradient-to-br from-[#F9FBF6] to-[#EFF6E6] flex flex-col items-center justify-center p-4 pt-14 relative"
      >
        <svg :viewBox="`0 0 ${svgViewportData.width} ${svgViewportData.height}`" class="w-full h-full max-h-[340px]">
          <defs>
            <pattern id="geo-grid" width="24" height="24" patternUnits="userSpaceOnUse">
              <path d="M 24 0 L 0 0 0 24" fill="none" stroke="rgba(92,154,17,0.09)" stroke-width="0.8" />
            </pattern>
          </defs>
          <rect :width="svgViewportData.width" :height="svgViewportData.height" fill="url(#geo-grid)" rx="16" />

          <!-- Geological & Conservation Polygons -->
          <polygon
            v-for="poly in svgViewportData.polygons"
            v-show="layersState[poly.layerKey]"
            :key="poly.id"
            :points="poly.points"
            :fill="poly.layerKey === 'conservation_zone' ? 'rgba(21,128,61,0.16)' : 'rgba(100,116,139,0.14)'"
            :stroke="poly.layerKey === 'conservation_zone' ? '#15803d' : '#64748b'"
            stroke-width="1.4"
            stroke-dasharray="4 3"
            class="cursor-pointer transition-opacity hover:opacity-80"
            @click="selectedObject = poly.detail"
          />

          <!-- Official WKP Boundary Polygon -->
          <polygon
            v-if="svgViewportData.wkpPoints && layersState.wkp_boundary"
            :points="svgViewportData.wkpPoints"
            fill="rgba(130, 184, 46, 0.22)"
            stroke="#5C9A11"
            stroke-width="2.4"
            stroke-linejoin="round"
            class="cursor-pointer transition-all hover:fill-[#82B82E]/35"
            @click="selectWkpSummary"
          />

          <!-- Fault Lines -->
          <polyline
            v-for="flt in svgViewportData.faults"
            v-show="layersState.fault"
            :key="flt.id"
            :points="flt.points"
            fill="none"
            stroke="#dc2626"
            stroke-width="2.6"
            stroke-dasharray="5 3"
            class="cursor-pointer"
            @click="selectedObject = flt.detail"
          />

          <!-- Clickable Interactive Point Features -->
          <g
            v-for="pt in svgViewportData.points"
            v-show="layersState[pt.layerKey]"
            :key="pt.id"
            class="cursor-pointer"
            @click="focusPoint(pt)"
          >
            <circle
              v-if="selectedObject?.id === pt.id"
              :cx="pt.x"
              :cy="pt.y"
              r="14"
              fill="rgba(201,243,48,0.45)"
            />
            <circle
              :cx="pt.x"
              :cy="pt.y"
              :r="pt.size / 2.2"
              :fill="pt.color"
              stroke="#ffffff"
              stroke-width="2"
            />
            <text
              :x="pt.x"
              :y="pt.y + 3"
              text-anchor="middle"
              font-size="8.5"
              font-weight="700"
              :fill="pt.color === '#C9F330' ? '#142608' : '#ffffff'"
            >
              {{ pt.badge }}
            </text>
          </g>
        </svg>
        <span class="text-[11px] font-mono text-[#6D827A] mt-1">
          Klik titik pembangkit, sumur, manifestasi, atau sesar untuk memeriksa koordinat &amp; sumber
        </span>
      </div>

      <!-- Quick Interactive Object Selector Strip -->
      <div
        v-if="quickJumpPoints.length > 0"
        class="px-4 py-2.5 bg-white/85 border-t border-[#EFF3EA] flex items-center gap-1.5 overflow-x-auto no-scrollbar"
      >
        <span class="text-[10px] font-bold uppercase tracking-wider text-[#6D827A] shrink-0 mr-1">Objek:</span>
        <button
          v-for="pt in quickJumpPoints"
          :key="`chip-${pt.id}`"
          type="button"
          @click="focusPoint(pt)"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium whitespace-nowrap transition-colors cursor-pointer shrink-0"
          :class="selectedObject?.id === pt.id
            ? 'bg-[#142608] text-[#C9F330] font-semibold'
            : 'bg-[#F9FBF6] text-[#4A5E56] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
        >
          <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: pt.color }"></span>
          <span>{{ pt.detail.name }}</span>
        </button>
      </div>
    </div>

    <!-- Right Rail: Selected Map Object Inspector -->
    <div class="lg:col-span-3 p-5 sm:p-6 border-t lg:border-t-0 lg:border-l border-[#EFF3EA] flex flex-col justify-between gap-4 bg-white">
      <div v-if="selectedObject" class="space-y-4">
        <div class="space-y-1.5 pb-3 border-b border-[#EFF3EA]">
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#5C9A11] block">
            {{ selectedObject.layerLabel }}
          </span>
          <h3 class="font-display text-base font-bold text-[#111C10] leading-snug">
            {{ selectedObject.name }}
          </h3>
          <div v-if="selectedObject.coordinates" class="flex items-center justify-between gap-2 pt-0.5">
            <span class="text-[11px] font-mono text-[#6D827A]">{{ selectedObject.coordinates }}</span>
            <button
              type="button"
              @click="copyCoordinates(selectedObject.coordinates)"
              class="text-[10px] font-semibold text-[#5C9A11] hover:underline cursor-pointer shrink-0"
            >
              {{ copiedCoords ? 'Tersalin ✓' : 'Salin' }}
            </button>
          </div>
        </div>

        <dl class="space-y-3 text-xs">
          <div v-for="attr in selectedObject.attributes" :key="attr.label">
            <dt class="text-[11px] text-[#6D827A]">{{ attr.label }}</dt>
            <dd class="font-medium text-[#111C10] mt-0.5 leading-snug">{{ attr.value }}</dd>
          </div>
        </dl>
      </div>

      <div v-if="selectedObject" class="pt-3 border-t border-[#EFF3EA] space-y-2">
        <span
          class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
          :class="resolveVerificationMeta(selectedObject.verificationStatus).badgeClass"
        >
          {{ resolveVerificationMeta(selectedObject.verificationStatus).label }}
        </span>
        <p class="text-[11px] text-[#6D827A] leading-snug">
          Sumber: {{ selectedObject.sourceName || 'Basis Data GEONUSA' }}
        </p>
      </div>
    </div>
  </div>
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
