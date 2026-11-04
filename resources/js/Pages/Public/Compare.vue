<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  allWkps: {
    id: number
    name: string
    slug: string
    island: string
    province: string
    development_status: string
  }[]
  selectedSlugs: string[]
  benchmarks: {
    id: number
    name: string
    slug: string
    code: string
    island: string
    province: string
    regency: string
    latitude: number
    longitude: number
    status: string
    developer: string
    operator: string
    area_km2: number
    potential_mwe: number
    installed_mw: number
    utilization_rate: number
    power_density_mw_km2: number
    total_wells: number
    prod_wells: number
    inj_wells: number
    exploration_wells: number
    max_temperature_c: number
    max_pressure_bar: number
    manifestations_count: number
    plants_count: number
    first_cod_year?: number
    publications_count: number
    provenance_verified: boolean
  }[]
  distances: {
    from: string
    to: string
    distance_km: number
  }[]
}>()

const activeSlugs = ref<string[]>([...props.selectedSlugs])

const toggleWkp = (slug: string) => {
  const index = activeSlugs.value.indexOf(slug)
  if (index >= 0) {
    if (activeSlugs.value.length <= 1) return // Keep at least one
    activeSlugs.value.splice(index, 1)
  } else {
    if (activeSlugs.value.length >= 4) {
      activeSlugs.value.shift() // Remove oldest to keep max 4
    }
    activeSlugs.value.push(slug)
  }

  router.get(
    '/compare',
    { wkps: activeSlugs.value.join(',') },
    { preserveState: true, replace: true }
  )
}
</script>

<template>
  <Head title="WKP Benchmarking & Comparison Tool — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Komparasi Teknis & Tolok Ukur Wilayah Kerja
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          WKP Technical Benchmarking & Comparison
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Bandingkan spesifikasi reservoir, rasio utilisasi, kepadatan daya (*power density*), parameter termal sumur,
          dan jarak spasial antar Wilayah Kerja Panas Bumi secara berdampingan.
        </p>
      </div>

      <!-- WKP Selector Pills -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8">
        <div class="text-xs font-bold text-gn-text uppercase tracking-wider mb-2">
          Pilih WKP untuk Dibandingkan (Maksimal 4 Wilayah Kerja):
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="w in allWkps"
            :key="w.slug"
            @click="toggleWkp(w.slug)"
            :class="[
              'text-xs px-3 py-1.5 rounded-lg border font-medium transition-all',
              activeSlugs.includes(w.slug)
                ? 'bg-gn-deep-forest text-white border-gn-deep-forest shadow-xs'
                : 'bg-gn-bg text-gn-text-secondary border-gn-border hover:bg-white hover:text-gn-text'
            ]"
          >
            <span v-if="activeSlugs.includes(w.slug)" class="mr-1">✓</span>
            {{ w.name }}
          </button>
        </div>
      </div>

      <!-- Comparison Matrix Table -->
      <div v-if="benchmarks.length > 0" class="overflow-x-auto bg-white border border-gn-border rounded-xl shadow-xs mb-10">
        <table class="w-full text-xs text-left">
          <thead class="bg-gn-bg border-b border-gn-border">
            <tr>
              <th class="py-3 px-4 font-bold text-gn-text uppercase tracking-wider w-1/4">Parameter / Metrik</th>
              <th
                v-for="b in benchmarks"
                :key="b.id"
                class="py-3 px-4 font-bold text-gn-text text-center border-l border-gn-border"
              >
                <div class="font-bold text-sm text-gn-deep-forest">{{ b.name }}</div>
                <div class="text-2xs font-normal text-gn-text-secondary mt-0.5">{{ b.province }} · {{ b.island }}</div>
                <Link :href="'/wkp/' + b.slug" class="text-2xs font-semibold text-gn-deep-forest hover:underline mt-1 inline-block">
                  Buka Detail →
                </Link>
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gn-border">
            <!-- Classification -->
            <tr class="bg-gn-soft/40 font-semibold text-2xs uppercase tracking-wider text-gn-deep-forest">
              <td colspan="5" class="py-2 px-4">1. Identifikasi & Wilayah</td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Kode WKP</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.code }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Status Operasional</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center capitalize border-l border-gn-border font-semibold">
                {{ b.status }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Pengembang (Developer)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center border-l border-gn-border">
                {{ b.developer }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Operator</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center border-l border-gn-border">
                {{ b.operator }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Luas Konsesi (km²)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.area_km2.toLocaleString('id-ID') }} km²
              </td>
            </tr>

            <!-- Capacity & Power -->
            <tr class="bg-gn-soft/40 font-semibold text-2xs uppercase tracking-wider text-gn-deep-forest">
              <td colspan="5" class="py-2 px-4">2. Kapasitas Daya & Efisiensi</td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Estimasi Potensi (MWe)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono font-bold text-gn-deep-forest border-l border-gn-border">
                {{ b.potential_mwe }} MWe
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Kapasitas Terpasang (MW)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono font-bold border-l border-gn-border">
                {{ b.installed_mw }} MW
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Rasio Utilisasi Potensi</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono font-semibold border-l border-gn-border">
                {{ b.utilization_rate }}%
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Kepadatan Daya (Power Density)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.power_density_mw_km2 }} MW/km²
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Tahun Pertama Operasi (First COD)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.first_cod_year || '-' }}
              </td>
            </tr>

            <!-- Wells & Subsurface -->
            <tr class="bg-gn-soft/40 font-semibold text-2xs uppercase tracking-wider text-gn-deep-forest">
              <td colspan="5" class="py-2 px-4">3. Sumur Dalam & Termodinamika Reservoir</td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Total Sumur Terdata</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono font-bold border-l border-gn-border">
                {{ b.total_wells }} sumur
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Rincian Sumur (Produksi / Injeksi / Eksplorasi)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center text-2xs border-l border-gn-border">
                Prod: {{ b.prod_wells }} · Inj: {{ b.inj_wells }} · Eks: {{ b.exploration_wells }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Temperatur Maksimum Reservoir (°C)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono font-bold text-rose-600 border-l border-gn-border">
                {{ b.max_temperature_c ? `${b.max_temperature_c}°C` : 'N/A' }}
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Tekanan Maksimum (bar)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.max_pressure_bar ? `${b.max_pressure_bar} bar` : 'N/A' }}
              </td>
            </tr>

            <!-- Surface & Science -->
            <tr class="bg-gn-soft/40 font-semibold text-2xs uppercase tracking-wider text-gn-deep-forest">
              <td colspan="5" class="py-2 px-4">4. Fasilitas Permukaan & Riset Ilmiah</td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Jumlah Kompleks PLTP</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.plants_count }} PLTP
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Manifestasi Permukaan Terpetakan</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.manifestations_count }} titik
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Publikasi Riset Terindeks DOI</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center font-mono border-l border-gn-border">
                {{ b.publications_count }} paper
              </td>
            </tr>
            <tr>
              <td class="py-2 px-4 font-medium text-gn-text-secondary">Status Verifikasi Data (Provenance)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2 px-4 text-center border-l border-gn-border">
                <span :class="['px-2 py-0.5 rounded text-2xs font-semibold', b.provenance_verified ? 'bg-gn-soft text-gn-deep-forest' : 'bg-gray-100 text-gray-600']">
                  {{ b.provenance_verified ? 'Terverifikasi Resmi' : 'Tinjauan Internal' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pairwise Spatial Distance Analysis -->
      <div v-if="distances.length > 0" class="mb-10">
        <GNCard>
          <div class="mb-4 pb-2 border-b border-gn-border">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gn-text">
              Analisis Jarak Spasial Antar Wilayah Kerja (Haversine Distance)
            </h3>
            <p class="text-2xs text-gn-text-secondary mt-0.5">
              Jarak garis lurus geografis antar titik pusat koordinat Wilayah Kerja Panas Bumi yang dibandingkan.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="(d, idx) in distances"
              :key="idx"
              class="p-3 rounded-lg bg-gn-bg/50 border border-gn-border/60 flex items-center justify-between"
            >
              <div class="text-xs space-y-0.5">
                <p class="font-bold text-gn-text">{{ d.from }}</p>
                <p class="text-2xs text-gn-text-secondary">↔ {{ d.to }}</p>
              </div>
              <div class="text-right">
                <span class="text-sm font-bold text-gn-deep-forest font-mono">{{ d.distance_km }} km</span>
              </div>
            </div>
          </div>
        </GNCard>
      </div>
    </div>
  </PublicLayout>
</template>

