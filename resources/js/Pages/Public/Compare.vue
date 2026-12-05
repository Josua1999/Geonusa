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
        <span class="inline-flex items-center gap-2 text-xs font-semibold text-[#5C9A11] uppercase tracking-wider mb-1">
          <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
          <span>Komparasi Teknis &amp; Tolok Ukur Wilayah Kerja</span>
        </span>
        <h1 class="font-display text-3xl font-semibold tracking-tight text-[#111C10]">
          WKP Technical Benchmarking &amp; Comparison
        </h1>
        <p class="text-sm text-[#5A6B58] mt-1 max-w-2xl">
          Bandingkan spesifikasi reservoir, rasio utilisasi, kepadatan daya (*power density*), parameter termal sumur,
          dan jarak spasial antar Wilayah Kerja Panas Bumi secara berdampingan.
        </p>
      </div>

      <!-- WKP Selector Pills -->
      <div class="p-5 bg-white rounded-[24px] shadow-[0_6px_24px_rgba(20,38,8,0.04)] mb-8">
        <div class="text-xs font-bold text-[#111C10] uppercase tracking-wider mb-3">
          Pilih WKP untuk Dibandingkan (Maksimal 4 Wilayah Kerja):
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="w in allWkps"
            :key="w.slug"
            @click="toggleWkp(w.slug)"
            :class="[
              'text-xs px-3.5 py-1.5 rounded-full font-medium transition-all cursor-pointer',
              activeSlugs.includes(w.slug)
                ? 'bg-[#C9F330] text-[#142608] font-bold shadow-[0_2px_8px_rgba(163,217,34,0.26)]'
                : 'bg-[#F4F7F0] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#4D7C0F]'
            ]"
          >
            <span v-if="activeSlugs.includes(w.slug)" class="mr-1">✓</span>
            {{ w.name }}
          </button>
        </div>
      </div>

      <!-- Comparison Matrix Table -->
      <div v-if="benchmarks.length > 0" class="overflow-x-auto bg-white rounded-[26px] shadow-[0_6px_26px_rgba(20,38,8,0.04)] mb-10">
        <table class="w-full text-xs text-left">
          <thead class="bg-[#FAFDF7] border-b border-[#EFF3EA]">
            <tr>
              <th class="py-3.5 px-4 font-bold text-[#111C10] uppercase tracking-wider w-1/4">Parameter / Metrik</th>
              <th
                v-for="b in benchmarks"
                :key="b.id"
                class="py-3.5 px-4 font-bold text-[#111C10] text-center border-l border-[#EFF3EA]"
              >
                <div class="font-bold text-sm text-[#111C10]">{{ b.name }}</div>
                <div class="text-2xs font-normal text-[#5A6B58] mt-0.5">{{ b.province }} · {{ b.island }}</div>
                <Link :href="'/wkp/' + b.slug" class="text-2xs font-semibold text-[#5C9A11] hover:underline mt-1 inline-block">
                  Buka Detail →
                </Link>
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-[#F2F6EE]">
            <!-- Classification -->
            <tr class="bg-[#F4FCE3]/65 font-semibold text-2xs uppercase tracking-wider text-[#4D7C0F]">
              <td colspan="5" class="py-2 px-4">1. Identifikasi &amp; Wilayah</td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Kode WKP</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.code }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Status Operasional</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center capitalize border-l border-[#EFF3EA] font-semibold">
                {{ b.status }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Pengembang (Developer)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center border-l border-[#EFF3EA]">
                {{ b.developer }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Operator</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center border-l border-[#EFF3EA]">
                {{ b.operator }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Luas Konsesi (km²)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.area_km2.toLocaleString('id-ID') }} km²
              </td>
            </tr>

            <!-- Capacity & Power -->
            <tr class="bg-[#F4FCE3]/65 font-semibold text-2xs uppercase tracking-wider text-[#4D7C0F]">
              <td colspan="5" class="py-2 px-4">2. Kapasitas Daya &amp; Efisiensi</td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Estimasi Potensi (MWe)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono font-bold text-[#4D7C0F] border-l border-[#EFF3EA]">
                {{ b.potential_mwe }} MWe
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Kapasitas Terpasang (MW)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono font-bold border-l border-[#EFF3EA]">
                {{ b.installed_mw }} MW
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Rasio Utilisasi Potensi</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono font-semibold border-l border-[#EFF3EA]">
                {{ b.utilization_rate }}%
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Kepadatan Daya (Power Density)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.power_density_mw_km2 }} MW/km²
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Tahun Pertama Operasi (First COD)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.first_cod_year || '-' }}
              </td>
            </tr>

            <!-- Wells & Subsurface -->
            <tr class="bg-[#F4FCE3]/65 font-semibold text-2xs uppercase tracking-wider text-[#4D7C0F]">
              <td colspan="5" class="py-2 px-4">3. Sumur Dalam &amp; Termodinamika Reservoir</td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Total Sumur Terdata</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono font-bold border-l border-[#EFF3EA]">
                {{ b.total_wells }} sumur
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Rincian Sumur (Produksi / Injeksi / Eksplorasi)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center text-2xs border-l border-[#EFF3EA]">
                Prod: {{ b.prod_wells }} · Inj: {{ b.inj_wells }} · Eks: {{ b.exploration_wells }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Temperatur Maksimum Reservoir (°C)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono font-bold text-rose-600 border-l border-[#EFF3EA]">
                {{ b.max_temperature_c ? `${b.max_temperature_c}°C` : 'N/A' }}
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Tekanan Maksimum (bar)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.max_pressure_bar ? `${b.max_pressure_bar} bar` : 'N/A' }}
              </td>
            </tr>

            <!-- Surface & Science -->
            <tr class="bg-[#F4FCE3]/65 font-semibold text-2xs uppercase tracking-wider text-[#4D7C0F]">
              <td colspan="5" class="py-2 px-4">4. Fasilitas Permukaan &amp; Riset Ilmiah</td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Jumlah Kompleks PLTP</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.plants_count }} PLTP
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Manifestasi Permukaan Terpetakan</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.manifestations_count }} titik
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Publikasi Riset Terindeks DOI</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center font-mono border-l border-[#EFF3EA]">
                {{ b.publications_count }} paper
              </td>
            </tr>
            <tr>
              <td class="py-2.5 px-4 font-medium text-[#5A6B58]">Status Verifikasi Data (Provenance)</td>
              <td v-for="b in benchmarks" :key="b.id" class="py-2.5 px-4 text-center border-l border-[#EFF3EA]">
                <span :class="['px-2.5 py-0.5 rounded-full text-2xs font-semibold', b.provenance_verified ? 'bg-[#EFFAD2] text-[#2F4F09]' : 'bg-[#F4F6F1] text-[#5A6B58]']">
                  {{ b.provenance_verified ? 'Tervalidasi' : 'Tinjauan Internal' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pairwise Spatial Distance Analysis -->
      <div v-if="distances.length > 0" class="mb-10">
        <GNCard>
          <div class="mb-4 pb-2 border-b border-[#EFF3EA]">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#111C10]">
              Analisis Jarak Spasial Antar Wilayah Kerja (Haversine Distance)
            </h3>
            <p class="text-2xs text-[#5A6B58] mt-0.5">
              Jarak garis lurus geografis antar titik pusat koordinat Wilayah Kerja Panas Bumi yang dibandingkan.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="(d, idx) in distances"
              :key="idx"
              class="p-3.5 rounded-2xl bg-[#FAFDF7] flex items-center justify-between"
            >
              <div class="text-xs space-y-0.5">
                <p class="font-bold text-[#111C10]">{{ d.from }}</p>
                <p class="text-2xs text-[#5A6B58]">↔ {{ d.to }}</p>
              </div>
              <div class="text-right">
                <span class="text-sm font-bold text-[#4D7C0F] font-mono">{{ d.distance_km }} km</span>
              </div>
            </div>
          </div>
        </GNCard>
      </div>
    </div>
  </PublicLayout>
</template>

