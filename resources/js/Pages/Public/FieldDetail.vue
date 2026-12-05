<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

defineProps<{
  field: any
}>()
</script>

<template>
  <Head :title="`${field.name} — Profil Lapangan Panas Bumi`" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
        <Link href="/" class="hover:text-gn-text">Beranda</Link>
        <span>/</span>
        <Link href="/fields" class="hover:text-gn-text">Field Explorer</Link>
        <span>/</span>
        <span class="text-gn-text font-semibold truncate">{{ field.name }}</span>
      </nav>

      <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8">
        <div>
          <span class="text-2xs font-mono uppercase px-3 py-1 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
            {{ field.field_type }}
          </span>
          <h1 class="text-3xl font-semibold text-[#111C10] mt-2.5">{{ field.name }}</h1>
          <p class="text-xs text-[#5A6B58] mt-1">
            Bagian dari <Link :href="'/wkp/' + field.wkp?.slug" class="text-[#5C9A11] font-bold hover:text-[#3F6B0B] transition-colors">{{ field.wkp?.name }}</Link> ({{ field.wkp?.province }})
          </p>
        </div>

        <div class="flex items-center gap-3">
          <Link :href="'/wkp/' + field.wkp?.slug">
            <button class="px-5 py-2.5 text-xs font-semibold rounded-full bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] transition-colors">
              Lihat WKP Induk →
            </button>
          </Link>
        </div>
      </div>

      <!-- Content Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
          <GNCard>
            <template #header>
              <h3 class="text-sm font-bold text-gn-text">Deskripsi Lapangan</h3>
            </template>
            <p class="text-xs text-gn-text leading-relaxed">{{ field.description }}</p>
          </GNCard>

          <!-- Wells in this Field -->
          <div class="bg-white rounded-[24px] p-6 shadow-[0_6px_28px_rgba(20,38,8,0.04)]">
            <h3 class="text-sm font-bold text-[#111C10] mb-4 pb-2 border-b border-[#EFF3EA]">
              Sumur Panas Bumi Terkait ({{ field.wells?.length || 0 }})
            </h3>
            <div v-if="field.wells && field.wells.length > 0" class="divide-y divide-[#EFF3EA] text-xs">
              <div v-for="well in field.wells" :key="well.id" class="py-3 flex items-center justify-between">
                <div>
                  <p class="font-bold text-[#111C10]">{{ well.name }}</p>
                  <p class="text-2xs text-[#5A6B58]">Tipe: {{ well.well_type }} · Kedalaman: {{ well.depth_m || '—' }} m</p>
                </div>
                <span class="text-xs font-bold text-[#5C9A11]">{{ well.temperature_c ? well.temperature_c + '°C' : '—' }}</span>
              </div>
            </div>
            <p v-else class="text-xs text-[#8A998E] italic">Belum ada sumur yang terasosiasi.</p>
          </div>
        </div>

        <div class="space-y-6">
          <GNCard compact>
            <template #header>
              <h4 class="text-xs font-bold text-[#111C10] uppercase tracking-wider">Spesifikasi Lokasi</h4>
            </template>
            <div class="space-y-2 text-2xs font-mono">
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Latitude:</span>
                <span class="font-semibold text-[#111C10]">{{ field.latitude || '—' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Longitude:</span>
                <span class="font-semibold text-[#111C10]">{{ field.longitude || '—' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Luas Wilayah:</span>
                <span class="font-semibold text-[#111C10]">{{ field.area_km2 ? field.area_km2 + ' km²' : '—' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Status Operasional:</span>
                <span class="font-semibold text-[#3F6B0B]">{{ field.status }}</span>
              </div>
            </div>
          </GNCard>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

