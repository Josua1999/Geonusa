<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNButton from '@/Components/UI/GNButton.vue'

const props = defineProps<{
  wkp: any
  developers: { id: number; name: string }[]
  operators: { id: number; name: string }[]
  dataSources: { id: number; name: string; type: string }[]
  statuses: { value: string; label: string }[]
  verificationStatuses: { value: string; label: string }[]
}>()

const form = useForm({
  name: props.wkp.name || '',
  code: props.wkp.code || '',
  province: props.wkp.province || '',
  regency: props.wkp.regency || '',
  island: props.wkp.island || 'Jawa',
  latitude: props.wkp.latitude || '',
  longitude: props.wkp.longitude || '',
  geometry: props.wkp.geometry || '',
  area_km2: props.wkp.area_km2 || '',
  development_status: props.wkp.development_status || 'operation',
  project_phase: props.wkp.project_phase || '',
  developer_id: props.wkp.developer_id || '',
  operator_id: props.wkp.operator_id || '',
  elevation_m: props.wkp.elevation_m || '',
  reservoir_type: props.wkp.reservoir_type || '',
  estimated_potential_mwe: props.wkp.estimated_potential_mwe || '',
  proven_potential_mwe: props.wkp.proven_potential_mwe || '',
  description: props.wkp.description || '',
  data_source_id: props.wkp.data_source_id || '',
  source_url: props.wkp.source_url || '',
  source_date: props.wkp.source_date || '',
  verification_status: props.wkp.verification_status || 'verified',
  published: Boolean(props.wkp.published),
})

const submit = () => {
  form.put(`/admin/wkp/${props.wkp.id}`)
}
</script>

<template>
  <Head :title="`Edit ${wkp.name} — GEONUSA Control Center`" />

  <AdminLayout>
    <template #title>
      Edit Data WKP: {{ wkp.name }}
    </template>

    <div class="max-w-4xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <Link href="/admin/wkp" class="text-xs text-gn-text-secondary hover:text-gn-text flex items-center gap-1">
          ← Kembali ke Daftar WKP
        </Link>
        <Link :href="`/wkp/${wkp.slug}`" target="_blank" class="text-xs text-gn-deep-forest hover:underline">
          Lihat Tampilan Publik ↗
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
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
              />
              <p v-if="form.errors.name" class="text-red-600 mt-1">{{ form.errors.name }}</p>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Kode WKP / Lelang</label>
              <input
                v-model="form.code"
                type="text"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none font-mono"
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
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Kabupaten / Kota</label>
              <input
                v-model="form.regency"
                type="text"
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
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text font-mono focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Bujur (Longitude)</label>
              <input
                v-model="form.longitude"
                type="number"
                step="0.0000001"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text font-mono focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Luas Wilayah (km²)</label>
              <input
                v-model="form.area_km2"
                type="number"
                step="0.01"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>
          </div>

          <div class="mt-4">
            <label class="block font-semibold text-gn-text mb-1">
              Polygon Geospasial (Format GeoJSON Polygon / MultiPolygon)
            </label>
            <textarea
              v-model="form.geometry"
              rows="4"
              class="w-full rounded-lg border border-gn-border p-3 text-gn-text font-mono text-2xs focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            ></textarea>
          </div>
        </div>

        <!-- Section 3: Technical & Status -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            3. Potensi Teknis & Status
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
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Estimasi Cadangan (MWe)</label>
              <input
                v-model="form.estimated_potential_mwe"
                type="number"
                step="0.1"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Tipe Reservoir</label>
              <input
                v-model="form.reservoir_type"
                type="text"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Elevasi (mdpl)</label>
              <input
                v-model="form.elevation_m"
                type="number"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Tahap Proyek Berjalan</label>
              <input
                v-model="form.project_phase"
                type="text"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text focus:outline-none"
              />
            </div>
          </div>
        </div>

        <!-- Section 4: Developers & Provenance -->
        <div>
          <h3 class="text-sm font-bold text-gn-text mb-4 pb-2 border-b border-gn-border uppercase tracking-wider">
            4. Pengembang & Provenance
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-gn-text mb-1">Pengembang</label>
              <select v-model="form.developer_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Pengembang --</option>
                <option v-for="dev in developers" :key="dev.id" :value="dev.id">{{ dev.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Operator</label>
              <select v-model="form.operator_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Operator --</option>
                <option v-for="op in operators" :key="op.id" :value="op.id">{{ op.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Sumber Data</label>
              <select v-model="form.data_source_id" class="w-full rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
                <option value="">-- Pilih Sumber Data --</option>
                <option v-for="src in dataSources" :key="src.id" :value="src.id">{{ src.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-gn-text mb-1">Status Verifikasi</label>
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
            <span class="font-semibold text-gn-text">Tayangkan di Atlas & Direktori Publik</span>
          </label>

          <div class="flex items-center gap-3">
            <Link href="/admin/wkp">
              <GNButton variant="outline" size="md">Batal</GNButton>
            </Link>
            <GNButton type="submit" variant="primary" size="md" :loading="form.processing">
              Perbarui Data WKP
            </GNButton>
          </div>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

