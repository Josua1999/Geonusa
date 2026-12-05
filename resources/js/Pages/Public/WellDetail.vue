<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

defineProps<{
  well: any
}>()
</script>

<template>
  <Head :title="`Sumur ${well.code} (${well.name}) — GEONUSA Well Intelligence`" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
        <Link href="/" class="hover:text-gn-text">Beranda</Link>
        <span>/</span>
        <Link href="/wells" class="hover:text-gn-text">Well Explorer</Link>
        <span>/</span>
        <span class="text-gn-text font-semibold truncate">{{ well.code }}</span>
      </nav>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
          <span class="text-2xs font-mono uppercase px-3 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
            {{ well.well_type }} Well
          </span>
          <h1 class="text-3xl font-semibold text-[#111C10] mt-2">{{ well.name }}</h1>
          <p class="text-xs text-[#5A6B58] mt-1">
            Wilayah Kerja <Link :href="'/wkp/' + well.wkp?.slug" class="text-[#5C9A11] font-bold hover:underline">{{ well.wkp?.name }}</Link> ({{ well.wkp?.province }})
          </p>
        </div>

        <div class="flex items-center gap-3">
          <Link :href="'/wkp/' + well.wkp?.slug">
            <button class="px-5 py-2.5 text-xs font-semibold rounded-full bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] transition-colors">
              Buka Profil WKP Induk →
            </button>
          </Link>
        </div>
      </div>

      <!-- Technical Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="p-5 rounded-[22px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] text-center">
          <span class="text-2xs text-[#8A998E] uppercase block mb-1">Kedalaman Akhir (TD)</span>
          <span class="text-2xl font-bold text-[#111C10]">{{ well.depth_m ? well.depth_m + ' m' : '—' }}</span>
        </div>

        <div class="p-5 rounded-[22px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] text-center">
          <span class="text-2xs text-[#8A998E] uppercase block mb-1">Temperatur Bawah Permukaan</span>
          <span class="text-2xl font-bold text-[#5C9A11]">{{ well.temperature_c ? well.temperature_c + ' °C' : '—' }}</span>
        </div>

        <div class="p-5 rounded-[22px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] text-center">
          <span class="text-2xs text-[#8A998E] uppercase block mb-1">Tekanan Reservoir</span>
          <span class="text-2xl font-bold text-[#111C10]">{{ well.pressure_bar ? well.pressure_bar + ' bar' : '—' }}</span>
        </div>

        <div class="p-5 rounded-[22px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] text-center">
          <span class="text-2xs text-[#8A998E] uppercase block mb-1">Laju Alir Massa Uap</span>
          <span class="text-2xl font-bold text-[#111C10]">{{ well.flow_rate_tph ? well.flow_rate_tph + ' tph' : '—' }}</span>
        </div>
      </div>

      <GNCard>
        <template #header>
          <h3 class="text-sm font-bold text-[#111C10]">Spesifikasi Teknik Pengeboran (Drilling History)</h3>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div class="p-4 rounded-2xl bg-[#F9FBF6] space-y-2">
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Kode Resmi:</span>
              <span class="font-mono font-bold text-[#111C10]">{{ well.code }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Tanggal Tajak (Spud Date):</span>
              <span class="font-mono text-[#111C10]">{{ well.spud_date || '—' }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Status Operasi:</span>
              <span class="font-bold text-[#3F6B0B] uppercase">{{ well.status || 'Active' }}</span>
            </div>
          </div>

          <div class="p-4 rounded-2xl bg-[#F9FBF6] space-y-2 font-mono text-2xs">
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Lintang (Latitude):</span>
              <span class="font-semibold text-[#111C10]">{{ well.latitude || '—' }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Bujur (Longitude):</span>
              <span class="font-semibold text-[#111C10]">{{ well.longitude || '—' }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-[#5A6B58]">Sumber Data:</span>
              <span class="text-[#5C9A11] font-semibold">{{ well.data_source?.name || 'Basis Data Geotermal Nasional' }}</span>
            </div>
          </div>
        </div>

        <div v-if="well.description" class="mt-4 pt-4 border-t border-[#EFF3EA] text-xs text-[#5A6B58] leading-relaxed">
          <h4 class="font-bold text-[#111C10] mb-1">Catatan Geologis & Lapangan:</h4>
          <p>{{ well.description }}</p>
        </div>
      </GNCard>
    </div>
  </PublicLayout>
</template>

