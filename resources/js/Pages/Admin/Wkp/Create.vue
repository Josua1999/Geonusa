<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNButton from '@/Components/UI/GNButton.vue'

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

          <!-- GeoJSON Geometry Area -->
          <div class="mt-4">
            <label class="block font-semibold text-gn-text mb-1">
              Polygon Geospasial (Format GeoJSON Polygon / MultiPolygon)
            </label>
            <textarea
              v-model="form.geometry"
              rows="4"
              placeholder='{"type":"Polygon","coordinates":[[[107.76,-7.16],[107.82,-7.13],[107.84,-7.16],[107.76,-7.16]]]}'
              class="w-full rounded-lg border border-gn-border p-3 text-gn-text font-mono text-2xs focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            ></textarea>
            <p v-if="form.errors.geometry" class="text-red-600 mt-1">{{ form.errors.geometry }}</p>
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

