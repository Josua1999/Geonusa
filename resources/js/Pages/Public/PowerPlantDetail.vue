<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

defineProps<{
  powerPlant: any
}>()
</script>

<template>
  <Head :title="`${powerPlant.name} — Profil PLTP Geotermal`" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
        <Link href="/" class="hover:text-gn-text">Beranda</Link>
        <span>/</span>
        <Link href="/power-plants" class="hover:text-gn-text">Power Plant Explorer</Link>
        <span>/</span>
        <span class="text-gn-text font-semibold truncate">{{ powerPlant.name }}</span>
      </nav>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
          <span class="text-2xs font-mono uppercase px-3 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
            {{ powerPlant.type?.replace(/_/g, ' ') || 'Geothermal Power Plant' }}
          </span>
          <h1 class="text-3xl font-semibold text-[#111C10] mt-2">{{ powerPlant.name }}</h1>
          <p class="text-xs text-[#5A6B58] mt-1">
            Wilayah Kerja <Link :href="'/wkp/' + powerPlant.wkp?.slug" class="text-[#5C9A11] font-bold hover:underline">{{ powerPlant.wkp?.name }}</Link> ({{ powerPlant.wkp?.province }})
          </p>
        </div>

        <div class="text-right">
          <span class="font-display text-3xl font-semibold tabular-nums text-[#5C9A11] block leading-none">{{ powerPlant.installed_capacity_mw }} MW</span>
          <span class="text-2xs text-[#8A998E] uppercase tracking-wider font-semibold">Total Kapasitas Terpasang</span>
        </div>
      </div>

      <!-- Centralized Facility Photo -->
      <div v-if="powerPlant.image_url" class="mb-8 rounded-[24px] overflow-hidden border border-[#E6EDE0] bg-[#0B1E14] shadow-[0_10px_30px_rgba(20,38,8,0.06)]">
        <div class="aspect-[16/7] w-full relative">
          <img
            :src="powerPlant.image_url"
            :alt="powerPlant.image_caption || powerPlant.name"
            class="w-full h-full object-cover object-center"
          />
          <div v-if="powerPlant.image_caption || powerPlant.image_source" class="px-5 py-2.5 bg-[#07160E]/80 backdrop-blur-md text-white flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="truncate">{{ powerPlant.image_caption || powerPlant.name }}</span>
            <span v-if="powerPlant.image_source" class="text-white/70 text-[11px]">{{ powerPlant.image_source }}</span>
          </div>
        </div>
      </div>

      <!-- Generator Units Detail Table -->
      <div class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-[#111C10]">Unit Turbin & Generator Terpasang ({{ powerPlant.units?.length || 0 }} Unit)</h3>
          </template>

          <div v-if="powerPlant.units && powerPlant.units.length > 0" class="rounded-2xl overflow-hidden text-xs">
            <table class="min-w-full divide-y divide-[#EFF3EA] text-left">
              <thead class="bg-[#F9FBF6] text-[#8A998E] uppercase text-2xs font-semibold">
                <tr>
                  <th class="px-6 py-3.5">Nama Unit Generator</th>
                  <th class="px-6 py-3.5">Nomor Unit</th>
                  <th class="px-6 py-3.5 text-right">Kapasitas (MW)</th>
                  <th class="px-6 py-3.5">Teknologi</th>
                  <th class="px-6 py-3.5">Tanggal Operasi (COD)</th>
                  <th class="px-6 py-3.5">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#EFF3EA]">
                <tr v-for="unit in powerPlant.units" :key="unit.id" class="hover:bg-[#FAFDF7]">
                  <td class="px-6 py-4 font-bold text-[#111C10]">{{ unit.name }}</td>
                  <td class="px-6 py-4 font-mono text-[#5A6B58]">Unit #{{ unit.unit_number }}</td>
                  <td class="px-6 py-4 text-right font-bold text-[#5C9A11]">{{ unit.capacity_mw }} MW</td>
                  <td class="px-6 py-4 capitalize text-[#5A6B58]">{{ unit.type?.replace(/_/g, ' ') || 'Flash' }}</td>
                  <td class="px-6 py-4 font-mono text-[#8A998E]">{{ unit.commercial_operation_date || '—' }}</td>
                  <td class="px-6 py-4">
                    <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
                      {{ unit.status || 'Operational' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </GNCard>

        <!-- Technical Description -->
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Deskripsi & Profil Fasilitas</h3>
          </template>
          <p class="text-xs text-gn-text leading-relaxed">
            {{ powerPlant.description || 'Pembangkit Listrik Tenaga Panas Bumi ramah lingkungan yang mematuhi standar keandalan pasokan listrik interkoneksi PLN.' }}
          </p>
        </GNCard>
      </div>
    </div>
  </PublicLayout>
</template>

