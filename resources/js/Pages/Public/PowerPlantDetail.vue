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
          <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
            {{ powerPlant.type?.replace(/_/g, ' ') || 'Geothermal Power Plant' }}
          </span>
          <h1 class="text-3xl font-extrabold text-gn-text mt-2">{{ powerPlant.name }}</h1>
          <p class="text-xs text-gn-text-secondary mt-1">
            Wilayah Kerja <Link :href="'/wkp/' + powerPlant.wkp?.slug" class="text-gn-deep-forest font-bold hover:underline">{{ powerPlant.wkp?.name }}</Link> ({{ powerPlant.wkp?.province }})
          </p>
        </div>

        <div class="text-right">
          <span class="text-3xl font-extrabold text-gn-deep-forest block leading-none">{{ powerPlant.installed_capacity_mw }} MW</span>
          <span class="text-2xs text-gn-text-secondary uppercase tracking-wider font-semibold">Total Kapasitas Terpasang</span>
        </div>
      </div>

      <!-- Generator Units Detail Table -->
      <div class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Unit Turbin & Generator Terpasang ({{ powerPlant.units?.length || 0 }} Unit)</h3>
          </template>

          <div v-if="powerPlant.units && powerPlant.units.length > 0" class="border border-gn-border rounded-xl overflow-hidden text-xs">
            <table class="min-w-full divide-y divide-gn-border text-left">
              <thead class="bg-gn-bg text-gn-text-secondary uppercase text-2xs font-semibold">
                <tr>
                  <th class="px-6 py-3.5">Nama Unit Generator</th>
                  <th class="px-6 py-3.5">Nomor Unit</th>
                  <th class="px-6 py-3.5 text-right">Kapasitas (MW)</th>
                  <th class="px-6 py-3.5">Teknologi</th>
                  <th class="px-6 py-3.5">Tanggal Operasi (COD)</th>
                  <th class="px-6 py-3.5">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gn-border">
                <tr v-for="unit in powerPlant.units" :key="unit.id" class="hover:bg-gn-bg/50">
                  <td class="px-6 py-4 font-bold text-gn-text">{{ unit.name }}</td>
                  <td class="px-6 py-4 font-mono">Unit #{{ unit.unit_number }}</td>
                  <td class="px-6 py-4 text-right font-bold text-gn-deep-forest">{{ unit.capacity_mw }} MW</td>
                  <td class="px-6 py-4 capitalize">{{ unit.type?.replace(/_/g, ' ') || 'Flash' }}</td>
                  <td class="px-6 py-4 font-mono text-gn-text-secondary">{{ unit.commercial_operation_date || '—' }}</td>
                  <td class="px-6 py-4">
                    <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-emerald-50 text-emerald-800">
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

