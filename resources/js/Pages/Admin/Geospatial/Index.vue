<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNButton from '@/Components/UI/GNButton.vue'

defineProps<{
  spatialDatasets: any[]
  wkpsWithGeometry: any[]
}>()

const geojsonInput = ref('')
const fileInput = ref<File | null>(null)
const validating = ref(false)
const validationResult = ref<any | null>(null)
const validationError = ref<string | null>(null)

const handleFileUpload = (e: any) => {
  const file = e.target.files[0]
  if (file) {
    fileInput.value = file
    const reader = new FileReader()
    reader.onload = (event: any) => {
      geojsonInput.value = event.target.result
      validateData()
    }
    reader.readAsText(file)
  }
}

const validateData = async () => {
  if (!geojsonInput.value.trim()) return

  validating.value = true
  validationError.value = null
  validationResult.value = null

  try {
    const res = await fetch('/admin/geospatial/validate', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        geojson: geojsonInput.value,
      }),
    })

    const data = await res.json()

    if (!res.ok) {
      validationError.value = data.message || 'Validasi geometri gagal.'
    } else {
      validationResult.value = data
    }
  } catch (err: any) {
    validationError.value = err.message || 'Terjadi kesalahan jaringan.'
  } finally {
    validating.value = false
  }
}

const clearInput = () => {
  geojsonInput.value = ''
  fileInput.value = null
  validationResult.value = null
  validationError.value = null
}
</script>

<template>
  <Head title="Geospatial Data Management — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Geospatial Data & Layer Management
    </template>

    <div class="space-y-8">
      <!-- Section 1: Validator Tool -->
      <div class="bg-white rounded-2xl border border-gn-border p-6 shadow-xs">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gn-border">
          <div>
            <h3 class="text-sm font-bold text-gn-text">Validasi Geospasial & Analisis CRS (EPSG:4326)</h3>
            <p class="text-xs text-gn-text-secondary">
              Uji kelayakan topologi geometri, batas wilayah koordinat Indonesia, dan struktur GeoJSON sebelum diunggah ke layer Atlas.
            </p>
          </div>
          <button
            v-if="geojsonInput"
            @click="clearInput"
            class="text-xs text-red-600 hover:underline font-semibold"
          >
            Bersihkan Input
          </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Left: Input area -->
          <div class="space-y-4">
            <!-- File upload drag drop -->
            <div>
              <label class="block text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider mb-1.5">
                Unggah Berkas GeoJSON (.geojson, .json)
              </label>
              <input
                type="file"
                accept=".geojson,.json"
                @change="handleFileUpload"
                class="block w-full text-xs text-gn-text file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gn-soft file:text-gn-deep-forest hover:file:bg-[#d8e8dc] cursor-pointer border border-gn-border rounded-lg p-1.5"
              />
            </div>

            <!-- Raw JSON textarea -->
            <div>
              <label class="block text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider mb-1.5">
                Atau Tempel (Paste) Payload GeoJSON di Sini
              </label>
              <textarea
                v-model="geojsonInput"
                rows="7"
                placeholder='{"type": "FeatureCollection", "features": [...]}'
                class="w-full rounded-xl border border-gn-border p-3 text-2xs font-mono text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest scrollbar-thin"
              ></textarea>
            </div>

            <div class="flex justify-end">
              <GNButton
                variant="primary"
                size="md"
                :disabled="!geojsonInput.trim()"
                :loading="validating"
                @click="validateData"
              >
                Jalankan Validasi Geometri
              </GNButton>
            </div>
          </div>

          <!-- Right: Validation Result Preview -->
          <div class="rounded-xl border border-gn-border p-5 bg-gn-bg/50 flex flex-col justify-between">
            <div>
              <h4 class="text-xs font-bold text-gn-text uppercase tracking-wider mb-3">Hasil Audit Validasi Spasial</h4>

              <div v-if="validationError" class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                <p class="font-bold">Validasi Gagal:</p>
                <p>{{ validationError }}</p>
              </div>

              <div v-else-if="validationResult" class="space-y-4 text-xs">
                <!-- Status banner -->
                <div
                  class="p-3.5 rounded-xl border flex items-center gap-2.5 font-semibold text-xs"
                  :class="validationResult.within_indonesia ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800'"
                >
                  <span class="text-base">{{ validationResult.within_indonesia ? '✓' : '⚠️' }}</span>
                  <span>{{ validationResult.message }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div class="p-3 bg-white rounded-lg border border-gn-border">
                    <span class="text-2xs text-gn-text-secondary block">Jumlah Fitur:</span>
                    <span class="text-lg font-bold text-gn-text">{{ validationResult.feature_count }}</span>
                  </div>

                  <div class="p-3 bg-white rounded-lg border border-gn-border">
                    <span class="text-2xs text-gn-text-secondary block">Sistem Koordinat (CRS):</span>
                    <span class="text-xs font-mono font-bold text-gn-deep-forest">{{ validationResult.crs }}</span>
                  </div>
                </div>

                <div class="p-3 bg-white rounded-lg border border-gn-border">
                  <span class="text-2xs text-gn-text-secondary block mb-1">Tipe Geometri Terdeteksi:</span>
                  <div class="flex gap-1.5 flex-wrap">
                    <span
                      v-for="gt in validationResult.geometry_types"
                      :key="gt"
                      class="text-2xs font-mono px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold"
                    >
                      {{ gt }}
                    </span>
                  </div>
                </div>

                <!-- Bounding Box -->
                <div class="p-3 bg-white rounded-lg border border-gn-border font-mono text-2xs space-y-1">
                  <span class="text-2xs font-sans text-gn-text-secondary block mb-1">Bounding Box Ekstremitas:</span>
                  <div class="flex justify-between"><span>Min Longitude (Bujur Barat):</span> <span>{{ validationResult.bounds.min_lng }}° E</span></div>
                  <div class="flex justify-between"><span>Max Longitude (Bujur Timur):</span> <span>{{ validationResult.bounds.max_lng }}° E</span></div>
                  <div class="flex justify-between"><span>Min Latitude (Lintang Selatan):</span> <span>{{ validationResult.bounds.min_lat }}° S</span></div>
                  <div class="flex justify-between"><span>Max Latitude (Lintang Utara):</span> <span>{{ validationResult.bounds.max_lat }}° N</span></div>
                </div>
              </div>

              <div v-else class="text-center py-12 text-gn-text-secondary text-xs">
                <svg class="w-10 h-10 mx-auto mb-2 text-gn-border" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Unggah file atau masukkan string GeoJSON untuk memverifikasi topologi data.
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 2: Published Spatial WKP Boundaries -->
      <div class="bg-white rounded-2xl border border-gn-border p-6 shadow-xs">
        <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border">
          Batas Wilayah Kerja Panas Bumi Aktif di Atlas ({{ wkpsWithGeometry.length }} Polygon)
        </h3>

        <div class="divide-y divide-gn-border text-xs">
          <div
            v-for="w in wkpsWithGeometry"
            :key="w.id"
            class="py-3 flex items-center justify-between"
          >
            <div>
              <p class="font-bold text-gn-text">{{ w.name }}</p>
              <p class="text-2xs text-gn-text-secondary">{{ w.province }} · Luas: {{ w.area_km2 || '—' }} km²</p>
            </div>

            <div class="flex items-center gap-3">
              <span class="text-2xs font-mono px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">
                Layer Atlas Aktif
              </span>
              <Link :href="`/admin/wkp/${w.id}/edit`" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                Ubah Geometri
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
