<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNButton from '@/Components/UI/GNButton.vue'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}

defineProps<{
  developers: { id: number; name: string }[]
  operators: { id: number; name: string }[]
  dataSources: { id: number; name: string; type: string }[]
  statuses: { value: string; label: string }[]
  verificationStatuses: { value: string; label: string }[]
}>()

const form = useForm({
  name: '',
  code: '',
  province: '',
  regency: '',
  island: 'Jawa',
  latitude: '',
  longitude: '',
  geometry: '',
  area_km2: '',
  development_status: 'exploration',
  project_phase: '',
  developer_id: '',
  operator_id: '',
  elevation_m: '',
  reservoir_type: '',
  estimated_potential_mwe: '',
  proven_potential_mwe: '',
  description: '',
  data_source_id: '',
  source_url: '',
  source_date: '',
  verification_status: 'verified',
  published: true,
})

// Spatial validation & preview state
const previewContainer = ref<HTMLDivElement | null>(null)
let previewMap: maplibregl.Map | null = null
const validationMessage = ref<string | null>(null)
const validationSuccess = ref<boolean | null>(null)

// Calculate approximate spherical polygon area in km2
const computeApproxAreaKm2 = (coordinates: number[][]): number => {
  if (!coordinates || coordinates.length < 3) return 0
  let area = 0
  const R = 6378.137 // Earth radius in km
  for (let i = 0; i < coordinates.length; i++) {
    const j = (i + 1) % coordinates.length
    const xi = (coordinates[i][0] * Math.PI) / 180
    const yi = (coordinates[i][1] * Math.PI) / 180
    const xj = (coordinates[j][0] * Math.PI) / 180
    const yj = (coordinates[j][1] * Math.PI) / 180
    area += (xj - xi) * (2 + Math.sin(yi) + Math.sin(yj))
  }
  area = (Math.abs(area) * R * R) / 2
  return Math.round(area * 100) / 100
}

// Validate GeoJSON geometry format, CRS, coordinates, and update map preview
const validateAndPreview = async () => {
  validationMessage.value = null
  validationSuccess.value = null

  if (!form.geometry || !form.geometry.trim()) {
    if (previewMap && previewMap.getSource('wkp-preview')) {
      (previewMap.getSource('wkp-preview') as maplibregl.GeoJSONSource).setData({
        type: 'FeatureCollection',
        features: [],
      })
    }
    return
  }

  try {
    let parsed = JSON.parse(form.geometry.trim())

    // If wrapped in Feature or FeatureCollection, extract pure geometry
    if (parsed.type === 'FeatureCollection' && parsed.features && parsed.features.length > 0) {
      parsed = parsed.features[0].geometry
    } else if (parsed.type === 'Feature' && parsed.geometry) {
      parsed = parsed.geometry
    }

    if (!['Polygon', 'MultiPolygon'].includes(parsed.type)) {
      validationSuccess.value = false
      validationMessage.value = `Tipe geometri '${parsed.type}' tidak didukung. WKP harus berupa Polygon atau MultiPolygon.`
      return
    }

    // Extract outer ring coordinates for validation
    const rings = parsed.type === 'Polygon' ? parsed.coordinates[0] : parsed.coordinates[0][0]
    if (!rings || rings.length < 4) {
      validationSuccess.value = false
      validationMessage.value = 'Polygon tidak valid: sebuah polygon tertutup membutuhkan minimal 4 pasang koordinat.'
      return
    }

    // Verify CRS coordinates are within Indonesian archipelago bounds (WGS84 EPSG:4326)
    let minLng = 180, maxLng = -180, minLat = 90, maxLat = -90
    let sumLng = 0, sumLat = 0
    for (const pt of rings) {
      const lng = Number(pt[0])
      const lat = Number(pt[1])
      if (isNaN(lng) || isNaN(lat)) {
        validationSuccess.value = false
        validationMessage.value = 'Terdapat koordinat non-numerik pada berkas geometri.'
        return
      }
      minLng = Math.min(minLng, lng)
      maxLng = Math.max(maxLng, lng)
      minLat = Math.min(minLat, lat)
      maxLat = Math.max(maxLat, lat)
      sumLng += lng
      sumLat += lat
    }

    // Check Indonesia bounding envelope (94°E to 142°E, -12°S to 7°N)
    if (minLng < 94 || maxLng > 142 || minLat < -12 || maxLat > 7) {
      validationSuccess.value = false
      validationMessage.value = `Peringatan CRS / Lokasi: Koordinat [${minLng.toFixed(2)}, ${minLat.toFixed(2)}] berada di luar wilayah kedaulatan Indonesia. Pastikan sistem koordinat adalah WGS 84 (EPSG:4326) bukan UTM.`
      return
    }

    // Auto-populate centroid if empty
    const centroidLng = (sumLng / rings.length).toFixed(7)
    const centroidLat = (sumLat / rings.length).toFixed(7)
    if (!form.longitude) form.longitude = centroidLng
    if (!form.latitude) form.latitude = centroidLat

    // Auto-populate area in km2 if empty
    const approxArea = computeApproxAreaKm2(rings)
    if (!form.area_km2 && approxArea > 0) {
      form.area_km2 = String(approxArea)
    }

    // Normalize form.geometry to valid GeoJSON string
    form.geometry = JSON.stringify(parsed)

    validationSuccess.value = true
    validationMessage.value = `Geometri VALID (EPSG:4326). ${rings.length} vertex terverifikasi. Luas terestimasi: ${approxArea} km². Centroid: [${centroidLat}, ${centroidLng}].`

    // Update map preview
    await nextTick()
    if (!previewMap && previewContainer.value) {
      initPreviewMap(parsed, [[minLng, minLat], [maxLng, maxLat]])
    } else if (previewMap) {
      const src = previewMap.getSource('wkp-preview') as maplibregl.GeoJSONSource
      if (src) {
        src.setData({
          type: 'Feature',
          geometry: parsed,
          properties: {},
        })
      }
      previewMap.fitBounds([[minLng, minLat], [maxLng, maxLat]], { padding: 40, maxZoom: 12.0 })
    }
  } catch (err: any) {
    validationSuccess.value = false
    validationMessage.value = 'Sintaks GeoJSON tidak valid: ' + (err.message || 'JSON Parse Error')
  }
}

// Handle file upload (.geojson / .json)
const handleFileUpload = (e: Event) => {
  const target = e.target as HTMLInputElement
  if (!target.files || target.files.length === 0) return

  const file = target.files[0]
  const reader = new FileReader()
  reader.onload = (event) => {
    form.geometry = String(event.target?.result || '')
    validateAndPreview()
  }
  reader.readAsText(file)
}

// Initialize MapLibre preview map
const initPreviewMap = (geometry: any, bbox: [[number, number], [number, number]]) => {
  if (!previewContainer.value) return

  previewMap = new maplibregl.Map({
    container: previewContainer.value,
    style: {
      version: 8,
      glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
      sources: {
        'base-tiles': {
          type: 'raster',
          tiles: [
            'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
          ],
          tileSize: 256,
          attribution: '&copy; Esri',
        },
        'wkp-preview': {
          type: 'geojson',
          data: {
            type: 'Feature',
            geometry: geometry,
            properties: {},
          },
        },
      },
      layers: [
        {
          id: 'base-raster',
          type: 'raster',
          source: 'base-tiles',
        },
        {
          id: 'wkp-preview-fill',
          type: 'fill',
          source: 'wkp-preview',
          paint: {
            'fill-color': '#004D31',
            'fill-opacity': 0.4,
          },
        },
        {
          id: 'wkp-preview-line',
          type: 'line',
          source: 'wkp-preview',
          paint: {
            'line-color': '#11D876',
            'line-width': 2.5,
          },
        },
      ],
    } as any,
    bounds: bbox,
    fitBoundsOptions: { padding: 40, maxZoom: 12.0 },
    attributionControl: false,
  })
}

onUnmounted(() => {
  previewMap?.remove()
  previewMap = null
})

const submit = () => {
  form.post('/admin/wkp')
}
</script>

<template>
  <Head title="Tambah WKP Baru — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Tambah Wilayah Kerja Panas Bumi (WKP) Baru
    </template>

    <div class="max-w-4xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <Link href="/admin/wkp" class="text-xs text-gn-text-secondary hover:text-gn-text flex items-center gap-1">
          ← Kembali ke Daftar WKP
        </Link>
      </div>

      <form @submit.prevent="submit" class="bg-white p-6 rounded-2xl border border-gn-border shadow-xs space-y-6 text-xs">
        <!-- Section 1: Basic Identifiers -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            1. Identitas Wilayah Kerja
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-gn-text mb-1">Nama WKP *</label>
              <input
                v-model="form.name"
                type="text"
                required
                placeholder="Contoh: WKP Kamojang - Darajat"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
              />
              <p v-if="form.errors.name" class="text-red-600 mt-1">{{ form.errors.name }}</p>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Kode WKP / Lelang</label>
              <input
                v-model="form.code"
                type="text"
                placeholder="Contoh: WKP-KMJ-01"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest font-mono"
              />
            </div>
          </div>
        </div>

        <!-- Section 2: Location & Spatial -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            2. Lokasi Administratif & Koordinat
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-gn-text mb-1">Provinsi *</label>
              <input
                v-model="form.province"
                type="text"
                required
                placeholder="Jawa Barat"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Kabupaten / Kota</label>
              <input
                v-model="form.regency"
                type="text"
                placeholder="Bandung & Garut"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Kepulauan / Region</label>
              <select v-model="form.island" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="Jawa">Jawa</option>
                <option value="Sumatera">Sumatera</option>
                <option value="Sulawesi">Sulawesi</option>
                <option value="Bali & Nusa Tenggara">Bali & Nusa Tenggara</option>
                <option value="Maluku">Maluku</option>
                <option value="Kalimantan">Kalimantan</option>
                <option value="Papua">Papua</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Lintang (Latitude)</label>
              <input
                v-model="form.latitude"
                type="number"
                step="0.0000001"
                placeholder="-7.1512000"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text font-mono focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Bujur (Longitude)</label>
              <input
                v-model="form.longitude"
                type="number"
                step="0.0000001"
                placeholder="107.7954000"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text font-mono focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Luas Wilayah (km²)</label>
              <input
                v-model="form.area_km2"
                type="number"
                step="0.01"
                placeholder="104.50"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>
          </div>

          <!-- GeoJSON Geometry & Spatial Upload Area -->
          <div class="mt-4 space-y-3">
            <div class="flex items-center justify-between">
              <label class="block font-semibold text-gn-text">
                Polygon Geospasial (Format GeoJSON EPSG:4326)
              </label>
              <div class="flex items-center gap-2">
                <label class="cursor-pointer px-2.5 py-1 text-2xs font-semibold rounded bg-gn-soft text-gn-deep-forest hover:bg-emerald-100 border border-gn-emerald/30 transition-colors">
                  <span>Unggah Berkas .GeoJSON</span>
                  <input type="file" accept=".geojson,.json" @change="handleFileUpload" class="hidden" />
                </label>
                <button
                  type="button"
                  @click="validateAndPreview"
                  class="px-2.5 py-1 text-2xs font-semibold rounded bg-white text-gn-text border border-gn-border hover:bg-gn-bg"
                >
                  Validasi Geometri
                </button>
              </div>
            </div>

            <textarea
              v-model="form.geometry"
              @input="validateAndPreview"
              rows="4"
              placeholder='{"type":"Polygon","coordinates":[[[107.76,-7.16],[107.82,-7.13],[107.84,-7.16],[107.76,-7.16]]]}'
              class="w-full rounded-lg border border-gn-border p-3 text-gn-text font-mono text-2xs focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            ></textarea>
            <p v-if="form.errors.geometry" class="text-red-600 mt-1">{{ form.errors.geometry }}</p>

            <!-- Validation Feedback Alert -->
            <div
              v-if="validationMessage"
              class="p-3 rounded-lg border text-2xs flex items-start gap-2"
              :class="validationSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-red-50 border-red-200 text-red-900'"
            >
              <span class="font-bold shrink-0">{{ validationSuccess ? '✓ Valid:' : '⚠ Perhatian:' }}</span>
              <p class="leading-relaxed">{{ validationMessage }}</p>
            </div>

            <!-- Interactive Map Preview Box -->
            <div v-show="form.geometry && validationSuccess" class="space-y-1.5 pt-2">
              <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">
                Preview Kartografis Geometri Polygon (MapLibre Engine)
              </span>
              <div ref="previewContainer" class="w-full h-48 rounded-xl border border-gn-border overflow-hidden bg-white shadow-2xs"></div>
            </div>
          </div>
        </div>

        <!-- Section 3: Technical & Status -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            3. Potensi Teknis & Status Pengembangan
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-gn-text mb-1">Status Pengembangan *</label>
              <select v-model="form.development_status" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Potensi Teruji (MWe)</label>
              <input
                v-model="form.proven_potential_mwe"
                type="number"
                step="0.1"
                placeholder="235.0"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Estimasi Cadangan (MWe)</label>
              <input
                v-model="form.estimated_potential_mwe"
                type="number"
                step="0.1"
                placeholder="300.0"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Tipe Reservoir</label>
              <input
                v-model="form.reservoir_type"
                type="text"
                placeholder="Liquid-dominated / Vapour-dominated"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Elevasi (mdpl)</label>
              <input
                v-model="form.elevation_m"
                type="number"
                placeholder="1500"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Tahap Proyek Berjalan</label>
              <input
                v-model="form.project_phase"
                type="text"
                placeholder="Operasi Unit 1-5"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>
          </div>
        </div>

        <!-- Section 4: Developers & Provenance -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            4. Pengembang & Sumber Data (Provenance)
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-gn-text mb-1">Pengembang (Developer)</label>
              <select v-model="form.developer_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Pengembang --</option>
                <option v-for="dev in developers" :key="dev.id" :value="dev.id">{{ dev.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Operator Lapangan</label>
              <select v-model="form.operator_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Operator --</option>
                <option v-for="op in operators" :key="op.id" :value="op.id">{{ op.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Sumber Data Resmi *</label>
              <select v-model="form.data_source_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Sumber Data --</option>
                <option v-for="src in dataSources" :key="src.id" :value="src.id">{{ src.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Status Verifikasi *</label>
              <select v-model="form.verification_status" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option v-for="v in verificationStatuses" :key="v.value" :value="v.value">{{ v.label }}</option>
              </select>
            </div>
          </div>

          <div class="mt-4">
            <label class="block font-semibold text-gn-text mb-1">Deskripsi Narasi WKP</label>
            <textarea
              v-model="form.description"
              rows="3"
              placeholder="Uraian ringkas potensi geologi dan sejarah pengusahaan wilayah kerja..."
              class="w-full rounded-lg border border-gn-border p-3 text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            ></textarea>
          </div>
        </div>

        <!-- Section 5: Publication Options -->
        <div class="pt-4 border-t border-gn-border flex items-center justify-between">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input
              type="checkbox"
              v-model="form.published"
              class="rounded border-gn-border text-gn-deep-forest focus:ring-gn-emerald h-4 w-4"
            />
            <span class="font-semibold text-gn-text">Publikasikan Langsung ke Atlas Publik</span>
          </label>

          <div class="flex items-center gap-3">
            <Link href="/admin/wkp">
              <GNButton variant="outline" size="md">Batal</GNButton>
            </Link>
            <GNButton type="submit" variant="primary" size="md" :loading="form.processing">
              Simpan Data WKP
            </GNButton>
          </div>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

