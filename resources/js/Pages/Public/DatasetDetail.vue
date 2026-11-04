<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

defineProps<{
  dataset: any
  relatedDatasets: any[]
  canDownload: boolean
}>()
</script>

<template>
  <Head :title="`${dataset.name} — Metadata Dataset Geotermal`" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
        <Link href="/" class="hover:text-gn-text">Beranda</Link>
        <span>/</span>
        <Link href="/data" class="hover:text-gn-text">Data Explorer</Link>
        <span>/</span>
        <span class="text-gn-text font-semibold truncate">{{ dataset.slug }}</span>
      </nav>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-deep-forest text-white font-bold">
              {{ dataset.format }}
            </span>
            <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold">
              {{ dataset.type }}
            </span>
            <span class="text-2xs font-mono px-2 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-800">
              {{ dataset.access_level?.toUpperCase() }} ACCESS
            </span>
          </div>

          <h1 class="text-3xl font-extrabold text-gn-text">{{ dataset.name }}</h1>
          <p class="text-xs text-gn-text-secondary mt-1" v-if="dataset.wkp">
            Entitas Terkait: <Link :href="'/wkp/' + dataset.wkp.slug" class="text-gn-deep-forest font-bold hover:underline">{{ dataset.wkp.name }}</Link> ({{ dataset.wkp.province }})
          </p>
        </div>

        <div>
          <a
            v-if="canDownload"
            :href="'/data/' + dataset.id + '/download'"
            class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold rounded-lg bg-gn-deep-forest text-white hover:bg-gn-forest shadow-xs"
          >
            <svg class="w-4 h-4 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Unduh Dataset Resmi
          </a>
          <span v-else class="text-xs px-4 py-2 rounded-lg bg-gray-100 text-gray-500 font-medium">
            Akses Dibatasi (Perlu Autentikasi Peneliti)
          </span>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
          <GNCard>
            <template #header>
              <h3 class="text-sm font-bold text-gn-text">Deskripsi & Ruang Lingkup Data</h3>
            </template>
            <p class="text-xs text-gn-text leading-relaxed">{{ dataset.description }}</p>
          </GNCard>

          <!-- JSON Metadata Inspector -->
          <div class="bg-white border border-gn-border rounded-xl p-5 shadow-xs">
            <h3 class="text-sm font-bold text-gn-text mb-3 flex items-center justify-between">
              <span>Struktur Metadata Teknis</span>
              <span class="text-2xs font-mono text-gn-text-secondary">JSON Schema v1.0</span>
            </h3>

            <pre class="p-4 rounded-lg bg-gn-forest text-emerald-400 font-mono text-2xs overflow-x-auto leading-relaxed">{{ JSON.stringify(dataset.metadata, null, 2) }}</pre>
          </div>
        </div>

        <div class="space-y-6">
          <GNCard compact>
            <template #header>
              <h4 class="text-xs font-bold text-gn-text uppercase tracking-wider">Atribut Provenance</h4>
            </template>
            <div class="space-y-2 text-2xs font-mono">
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Versi Data:</span>
                <span class="font-bold text-gn-text">{{ dataset.version || 'v1.0' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Format File:</span>
                <span class="uppercase font-bold">{{ dataset.format }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Ukuran:</span>
                <span>{{ dataset.file_size_bytes }} bytes</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Sumber Otoritas:</span>
                <span class="text-gn-deep-forest font-semibold">{{ dataset.data_source?.name || 'Ditjen EBTKE' }}</span>
              </div>
            </div>
          </GNCard>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

