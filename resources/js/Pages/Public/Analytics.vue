<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  totals: {
    potential_mwe: number
    installed_mw: number
    national_utilization_percent: number
    total_wkp: number
    total_fields: number
    total_wells: number
    total_plants: number
  }
  islands: {
    island: string
    total_wkp: number
    operational_wkp: number
    potential_mwe: number
    installed_mw: number
    utilization_rate: number
  }[]
  statusDistribution: {
    development_status: string
    count: number
    potential_mwe: number
  }[]
  codTimeline: {
    year: number
    unit_name: string
    capacity_mw: number
    cumulative_mw: number
  }[]
  topOperators: {
    name: string
    slug: string
    installed_mw: number
    wkp_count: number
  }[]
}>()

const statusLabels: Record<string, string> = {
  identification: 'Identifikasi',
  preliminary_survey: 'Survei Pendahuluan',
  exploration: 'Eksplorasi',
  feasibility_study: 'Studi Kelayakan',
  development: 'Pengembangan',
  construction: 'Konstruksi',
  operation: 'Operasi Komersial',
}

const statusColors: Record<string, string> = {
  operation: 'bg-[#82B82E] text-white',
  construction: 'bg-[#94C93D] text-[#142608]',
  development: 'bg-[#A8D65A] text-[#142608]',
  exploration: 'bg-[#C9F330] text-[#142608]',
  feasibility_study: 'bg-[#DDF874] text-[#3F6B0B]',
  identification: 'bg-[#EFF3EA] text-[#5A6B58]',
  preliminary_survey: 'bg-[#E3ECD8] text-[#5A6B58]',
}
</script>

<template>
  <Head title="National Geothermal Analytics — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
        <div>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F4FCE3] text-[11px] font-semibold text-[#3F6B0B] uppercase tracking-wider mb-2.5">
            Analitik Spasial & Kapasitas Nasional
          </span>
          <h1 class="text-3xl font-semibold tracking-tight text-[#111C10]">
            National Geothermal Intelligence Analytics
          </h1>
          <p class="text-sm text-[#5A6B58] mt-1.5 max-w-2xl">
            Dasbor pemantauan agregat potensi sumber daya, kapasitas terpasang, rasio utilisasi regional,
            dan rekam jejak pembangunan pembangkit listrik tenaga panas bumi Indonesia.
          </p>
        </div>

        <div class="flex items-center gap-3">
          <Link
            href="/compare"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-semibold rounded-full bg-white shadow-[0_6px_24px_rgba(20,38,8,0.05)] text-[#111C10] hover:bg-[#F4FCE3] transition-colors"
          >
            <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            Bandingkan WKP
          </Link>
          <a
            href="/api/v1/analytics/national"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-semibold rounded-full bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] transition-colors font-mono"
          >
            Raw JSON API →
          </a>
        </div>
      </div>

      <!-- Key National Metrics -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <GNStatCard
          label="Total Potensi Nasional"
          :value="totals.potential_mwe.toLocaleString('id-ID')"
          unit="MWe"
          subtext="Akumulasi potensi cadangan terbukti & terduga"
          provenance="Geothermal Intelligence Repository"
        />
        <GNStatCard
          label="Kapasitas Terpasang"
          :value="totals.installed_mw.toLocaleString('id-ID')"
          unit="MW"
          subtext="Unit pembangkit beroperasi aktif"
          provenance="Basis Data Panas Bumi Nasional"
        />
        <GNStatCard
          label="Rasio Utilisasi Nasional"
          :value="totals.national_utilization_percent"
          unit="%"
          subtext="Perbandingan terpasang terhadap potensi"
        />
        <GNStatCard
          label="Cakupan Entitas Data"
          :value="totals.total_wkp"
          unit="WKP"
          :subtext="`${totals.total_plants} PLTP · ${totals.total_wells} Sumur PTS`"
        />
      </div>

      <!-- Section: Regional Island Breakdown -->
      <div class="mb-10">
        <h2 class="text-base font-bold text-gn-text uppercase tracking-wider mb-4">
          Distribusi & Utilisasi Kapasitas per Pulau
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <GNCard v-for="item in islands" :key="item.island" hoverable>
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-[#111C10]">{{ item.island }}</span>
                <span class="text-2xs font-mono px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
                  {{ item.total_wkp }} WKP ({{ item.operational_wkp }} Operasi)
                </span>
              </div>

              <!-- Progress bar: Installed vs Potential -->
              <div>
                <div class="flex justify-between text-2xs text-[#5A6B58] mb-1.5">
                  <span>Terpasang: <strong class="text-[#111C10]">{{ item.installed_mw }} MW</strong></span>
                  <span>Potensi: <strong class="text-[#111C10]">{{ item.potential_mwe }} MWe</strong></span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-[#F4FCE3] overflow-hidden">
                  <div
                    class="h-full bg-[#82B82E] rounded-full transition-all"
                    :style="{ width: `${Math.min(item.utilization_rate, 100)}%` }"
                  ></div>
                </div>
                <div class="text-right text-2xs text-[#5C9A11] font-mono font-semibold mt-1.5">
                  Utilisasi: {{ item.utilization_rate }}%
                </div>
              </div>
            </div>
          </GNCard>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
        <!-- Top Operators -->
        <GNCard>
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#EFF3EA]">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#111C10]">Operator Terkemuka (Kapasitas Terpasang)</h3>
            <span class="text-2xs font-mono text-[#8A998E]">Peringkat MW</span>
          </div>

          <div class="space-y-2.5">
            <div
              v-for="(op, idx) in topOperators"
              :key="op.name"
              class="flex items-center justify-between p-3.5 rounded-2xl bg-[#F9FBF6]"
            >
              <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-[#C9F330] text-[#142608] text-xs font-bold flex items-center justify-center shrink-0">
                  {{ idx + 1 }}
                </span>
                <div>
                  <h4 class="text-xs font-bold text-[#111C10]">{{ op.name }}</h4>
                  <p class="text-2xs text-[#5A6B58]">{{ op.wkp_count }} WKP dioperasikan</p>
                </div>
              </div>

              <div class="text-right">
                <span class="text-sm font-bold text-[#5C9A11] font-mono">{{ op.installed_mw }} MW</span>
              </div>
            </div>
          </div>
        </GNCard>

        <!-- Status Distribution -->
        <GNCard>
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#EFF3EA]">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#111C10]">Tahapan Pengembangan WKP</h3>
            <span class="text-2xs font-mono text-[#8A998E]">Distribusi Status</span>
          </div>

          <div class="space-y-2.5">
            <div
              v-for="st in statusDistribution"
              :key="st.development_status"
              class="flex items-center justify-between p-3.5 rounded-2xl bg-[#F9FBF6]"
            >
              <div class="flex items-center gap-2.5">
                <span :class="['w-2.5 h-2.5 rounded-full', statusColors[st.development_status] || 'bg-[#8A998E]']"></span>
                <span class="text-xs font-semibold text-[#111C10] capitalize">
                  {{ statusLabels[st.development_status] || st.development_status }}
                </span>
              </div>

              <div class="flex items-center gap-3 text-xs">
                <span class="text-2xs text-[#5A6B58] font-mono">{{ st.potential_mwe }} MWe</span>
                <span class="font-bold text-[#3F6B0B] font-mono px-2.5 py-0.5 rounded-full bg-[#F4FCE3]">
                  {{ st.count }} WKP
                </span>
              </div>
            </div>
          </div>
        </GNCard>
      </div>

      <!-- Historical COD Timeline -->
      <GNCard class="mb-10">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#EFF3EA]">
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#111C10]">
              Rekam Jejak Pembangunan Unit Pembangkit Listrik (COD Timeline)
            </h3>
            <p class="text-2xs text-[#5A6B58] mt-0.5">
              Kronologi beroperasinya unit-unit PLTP dari Kamojang Unit 1 (1982) hingga ekspansi kontemporer.
            </p>
          </div>
          <span class="text-2xs font-mono font-semibold text-[#142608] bg-[#C9F330] px-3 py-1 rounded-full">
            Kumulatif: {{ totals.installed_mw }} MW
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-[#5A6B58] uppercase border-b border-[#EFF3EA] bg-[#F9FBF6]">
              <tr>
                <th class="py-3 px-3">Tahun COD</th>
                <th class="py-3 px-3">Unit PLTP</th>
                <th class="py-3 px-3 text-right">Kapasitas (MW)</th>
                <th class="py-3 px-3 text-right">Kumulatif Nasional (MW)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#EFF3EA]">
              <tr v-for="unit in codTimeline" :key="unit.unit_name + unit.year" class="hover:bg-[#F4FCE3]/50 transition-colors">
                <td class="py-2.5 px-3 font-mono font-bold text-[#5C9A11]">{{ unit.year }}</td>
                <td class="py-2.5 px-3 font-semibold text-[#111C10]">{{ unit.unit_name }}</td>
                <td class="py-2.5 px-3 text-right font-mono font-medium text-[#5A6B58]">{{ unit.capacity_mw }}</td>
                <td class="py-2.5 px-3 text-right font-mono font-bold text-[#111C10]">{{ unit.cumulative_mw }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </GNCard>
    </div>
  </PublicLayout>
</template>

