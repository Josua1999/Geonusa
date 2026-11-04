<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  expedition: {
    id: number
    title: string
    slug: string
    theme: string
    start_date: string
    end_date: string
    province: string
    island: string
    latitude: number
    longitude: number
    summary: string
    field_notes: string
    scientific_findings: string
    participants: string[]
    status: string
    wkp?: { id: number; name: string; slug: string }
    stops: {
      id: number
      name: string
      order_num: number
      latitude: number
      longitude: number
      observation_date: string
      manifestation_type: string
      temperature_c: number
      ph: number
      observation_notes: string
    }[]
  }
}>()

const statusLabels: Record<string, string> = {
  completed: 'Selesai',
  ongoing: 'Sedang Berlangsung',
  planned: 'Direncanakan',
}

const manifestationLabels: Record<string, string> = {
  fumarole: 'Fumarola',
  hot_spring: 'Mata Air Panas',
  mud_pool: 'Kolam Lumpur',
  steam_vent: 'Ventilasi Uap',
  exploration_well: 'Sumur Eksplorasi',
  altered_ground: 'Tanah Teralterasi',
}

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>

<template>
  <Head :title="`${expedition.title} — Ekspedisi GEONUSA`" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-6">
        <Link href="/expedition" class="hover:text-gn-deep-forest">Ekspedisi</Link>
        <span>/</span>
        <span class="text-gn-text font-medium line-clamp-1">{{ expedition.title }}</span>
      </nav>

      <!-- Header -->
      <div class="mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-3">
          <span class="text-2xs font-semibold uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest">
            {{ statusLabels[expedition.status] || expedition.status }}
          </span>
          <span class="text-2xs text-gn-text-secondary font-mono">
            {{ expedition.province }}, {{ expedition.island }}
          </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-gn-text leading-tight">
          {{ expedition.title }}
        </h1>

        <p class="text-base italic text-gn-deep-forest font-medium mt-2">
          "{{ expedition.theme }}"
        </p>

        <div class="flex flex-wrap items-center gap-4 mt-4 text-xs text-gn-text-secondary">
          <span class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            {{ formatDate(expedition.start_date) }} — {{ formatDate(expedition.end_date) }}
          </span>
          <span class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            </svg>
            {{ expedition.latitude.toFixed(5) }}°, {{ expedition.longitude.toFixed(5) }}°
          </span>
          <span v-if="expedition.wkp" class="flex items-center gap-1">
            <svg class="w-4 h-4 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
            <Link :href="'/wkp/' + expedition.wkp.slug" class="font-semibold text-gn-deep-forest hover:underline">
              {{ expedition.wkp.name }}
            </Link>
          </span>
        </div>
      </div>

      <!-- Summary -->
      <GNCard class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">Ringkasan Ekspedisi</h2>
        <p class="text-sm text-gn-text-secondary leading-relaxed">{{ expedition.summary }}</p>
      </GNCard>

      <!-- Field Notes -->
      <GNCard class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">
          <span class="flex items-center gap-2">
            <svg class="w-4 h-4 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            Catatan Lapangan
          </span>
        </h2>
        <p class="text-sm text-gn-text leading-relaxed whitespace-pre-line">{{ expedition.field_notes }}</p>
      </GNCard>

      <!-- Scientific Findings -->
      <GNCard class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">
          <span class="flex items-center gap-2">
            <svg class="w-4 h-4 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
            </svg>
            Temuan Ilmiah
          </span>
        </h2>
        <div class="text-sm text-gn-text leading-relaxed whitespace-pre-line">{{ expedition.scientific_findings }}</div>
      </GNCard>

      <!-- Expedition Stops (Timeline) -->
      <div v-if="expedition.stops && expedition.stops.length > 0" class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-4">
          Titik Observasi Lapangan ({{ expedition.stops.length }} lokasi)
        </h2>

        <div class="relative">
          <!-- Timeline line -->
          <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gn-border" aria-hidden="true"></div>

          <div class="space-y-6">
            <div v-for="stop in expedition.stops" :key="stop.id" class="relative flex gap-4">
              <!-- Dot -->
              <div class="relative z-10 flex items-center justify-center w-8 h-8 rounded-full bg-gn-deep-forest text-white text-2xs font-bold shrink-0">
                {{ stop.order_num }}
              </div>

              <!-- Content -->
              <GNCard class="flex-1">
                <div class="space-y-2">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-gn-text">{{ stop.name }}</h3>
                    <span class="text-2xs text-gn-text-secondary">{{ formatDate(stop.observation_date) }}</span>
                  </div>

                  <div class="flex flex-wrap items-center gap-3 text-2xs text-gn-text-secondary">
                    <span class="px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold uppercase">
                      {{ manifestationLabels[stop.manifestation_type] || stop.manifestation_type }}
                    </span>
                    <span class="font-mono">{{ stop.latitude }}°, {{ stop.longitude }}°</span>
                  </div>

                  <div class="flex items-center gap-4 text-xs text-gn-text">
                    <span v-if="stop.temperature_c" class="flex items-center gap-1">
                      <svg class="w-3.5 h-3.5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                      </svg>
                      <strong>{{ stop.temperature_c }}°C</strong>
                    </span>
                    <span v-if="stop.ph" class="flex items-center gap-1">
                      pH: <strong>{{ stop.ph }}</strong>
                    </span>
                  </div>

                  <p class="text-xs text-gn-text-secondary leading-relaxed">
                    {{ stop.observation_notes }}
                  </p>
                </div>
              </GNCard>
            </div>
          </div>
        </div>
      </div>

      <!-- Participants -->
      <GNCard v-if="expedition.participants && expedition.participants.length > 0" class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">Tim Ekspedisi</h2>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="person in expedition.participants"
            :key="person"
            class="text-xs px-3 py-1.5 rounded-lg bg-gn-bg border border-gn-border text-gn-text"
          >
            {{ person }}
          </span>
        </div>
      </GNCard>

      <!-- Back Link -->
      <div class="pt-4 border-t border-gn-border">
        <Link href="/expedition" class="text-sm font-semibold text-gn-deep-forest hover:underline">
          ← Kembali ke Daftar Ekspedisi
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

