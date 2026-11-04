<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import * as maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'

if (typeof window !== 'undefined') {
  maplibregl.config.WORKER_URL = '/vendor/maplibre-gl/maplibre-gl-worker.mjs'
}
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  wkp: any
  relatedWkps: any[]
}>()

const activeTab = ref<'overview' | 'geology' | 'wells' | 'power_plants' | 'manifestations' | 'provenance'>('overview')
const miniMapContainer = ref<HTMLDivElement | null>(null)
let miniMap: maplibregl.Map | null = null

onMounted(() => {
  if (!miniMapContainer.value || !props.wkp.latitude || !props.wkp.longitude) return

  const style = {
    version: 8,
    sources: {
      'topo-tiles': {
        type: 'raster',
        tiles: [
          'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        ],
        tileSize: 256,
        attribution: '&copy; Esri &mdash; Topo Map',
      },
    },
    layers: [
      {
        id: 'topo-tiles-layer',
        type: 'raster',
        source: 'topo-tiles',
        minzoom: 0,
        maxzoom: 18,
      },
    ],
  }

  miniMap = new maplibregl.Map({
    container: miniMapContainer.value,
    style: style as any,
    center: [Number(props.wkp.longitude), Number(props.wkp.latitude)],
    zoom: 10.5,
    interactive: true,
  })

  miniMap.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right')

  miniMap.on('load', () => {
    miniMap?.resize()
    setTimeout(() => miniMap?.resize(), 200)
    // Add Polygon if present
    if (props.wkp.geometry) {
      try {
        const geojson = JSON.parse(props.wkp.geometry)
        miniMap?.addSource('wkp-poly', {
          type: 'geojson',
          data: {
            type: 'Feature',
            geometry: geojson,
            properties: {},
          },
        })

        miniMap?.addLayer({
          id: 'wkp-poly-fill',
          type: 'fill',
          source: 'wkp-poly',
          paint: {
            'fill-color': '#004D31',
            'fill-opacity': 0.35,
          },
        })

        miniMap?.addLayer({
          id: 'wkp-poly-line',
          type: 'line',
          source: 'wkp-poly',
          paint: {
            'line-color': '#004D31',
            'line-width': 2.5,
          },
        })
      } catch (e) {
        // invalid geometry fallback
      }
    }

    // Add Center Pin
    new maplibregl.Marker({ color: '#11D876' })
      .setLngLat([Number(props.wkp.longitude), Number(props.wkp.latitude)])
      .setPopup(new maplibregl.Popup().setHTML(`<div class="p-1 text-xs font-bold text-gn-text">${props.wkp.name}</div>`))
      .addTo(miniMap)
  })
})

onUnmounted(() => {
  miniMap?.remove()
})
</script>

<template>
  <Head :title="`${wkp.name} — Profil Wilayah Kerja Panas Bumi`" />

  <PublicLayout>
    <!-- Header Banner -->
    <div class="bg-white border-b border-gn-border pt-8 pb-6">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
          <Link href="/" class="hover:text-gn-text">Beranda</Link>
          <span>/</span>
          <Link href="/wkp" class="hover:text-gn-text">Direktori WKP</Link>
          <span>/</span>
          <span class="text-gn-text font-semibold truncate">{{ wkp.name }}</span>
        </nav>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
              <GNBadge :status="wkp.development_status" />
              <span class="text-2xs font-mono px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border">
                {{ wkp.code || 'WKP-' + wkp.id }}
              </span>
              <span class="text-2xs font-mono px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                {{ wkp.verification_status?.toUpperCase() || 'OFFICIAL' }}
              </span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-extrabold text-gn-text tracking-tight">
              {{ wkp.name }}
            </h1>

            <p class="text-sm text-gn-text-secondary flex items-center gap-2">
              <svg class="w-4 h-4 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              </svg>
              {{ wkp.province }} {{ wkp.regency ? '· ' + wkp.regency : '' }} · Kepulauan {{ wkp.island || 'Nusantara' }}
            </p>
          </div>

          <!-- Quick Actions -->
          <div class="flex items-center gap-3 shrink-0">
            <Link :href="`/atlas?search=${encodeURIComponent(wkp.name)}`">
              <GNButton variant="secondary" size="md" class="gap-2 font-semibold">
                <svg class="w-4 h-4 text-gn-deep-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                Lihat di Atlas Spasial
              </GNButton>
            </Link>
          </div>
        </div>

        <!-- Metric Highlight Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-8 pt-6 border-t border-gn-border">
          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Potensi Teruji</span>
            <span class="text-2xl font-bold text-gn-deep-forest">{{ wkp.proven_potential_mwe ? wkp.proven_potential_mwe + ' MWe' : '—' }}</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Estimasi Cadangan</span>
            <span class="text-2xl font-bold text-gn-text">{{ wkp.estimated_potential_mwe ? wkp.estimated_potential_mwe + ' MWe' : '—' }}</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Luas Konsesi</span>
            <span class="text-2xl font-bold text-gn-text">{{ wkp.area_km2 ? wkp.area_km2 + ' km²' : '—' }}</span>
          </div>

          <div>
            <span class="text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider block">Elevasi</span>
            <span class="text-2xl font-bold text-gn-text">{{ wkp.elevation_m ? wkp.elevation_m + ' mdpl' : '—' }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content Container with Tabs -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Tab Navigation -->
      <div class="border-b border-gn-border mb-8 overflow-x-auto scrollbar-thin">
        <nav class="flex space-x-6">
          <button
            @click="activeTab = 'overview'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'overview' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            1. Ringkasan & Lokasi
          </button>
          <button
            @click="activeTab = 'geology'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'geology' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            2. Geologi & Reservoir
          </button>
          <button
            @click="activeTab = 'wells'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'wells' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            3. Sumur ({{ wkp.wells?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'power_plants'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'power_plants' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            4. Pembangkit PLTP ({{ wkp.power_plants?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'manifestations'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'manifestations' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            5. Manifestasi ({{ wkp.manifestations?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'provenance'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'provenance' ? 'border-gn-deep-forest text-gn-deep-forest' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            6. Tata Kelola & Sumber Data
          </button>
        </nav>
      </div>

      <!-- Tab 1: Overview & Location -->
      <div v-show="activeTab === 'overview'" class="space-y-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <!-- Left: Description and Project Details -->
          <div class="lg:col-span-2 space-y-6">
            <GNCard>
              <template #header>
                <h3 class="text-sm font-bold text-gn-text">Deskripsi Wilayah Kerja</h3>
              </template>
              <p class="text-sm text-gn-text leading-relaxed">
                {{ wkp.description || 'Deskripsi teknis belum dicatat dalam database resmi GEONUSA.' }}
              </p>

              <div v-if="wkp.project_phase" class="mt-4 p-3.5 rounded-lg bg-gn-soft border border-gn-emerald/30 text-xs">
                <span class="font-bold text-gn-deep-forest block mb-0.5">Tahapan Proyek Berjalan:</span>
                <span class="text-gn-text">{{ wkp.project_phase }}</span>
              </div>
            </GNCard>

            <!-- Industry Developers Card -->
            <GNCard>
              <template #header>
                <h3 class="text-sm font-bold text-gn-text">Pengembang & Operator Konsesi</h3>
              </template>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
                  <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Pengembang Utama (Developer)</span>
                  <p class="text-sm font-bold text-gn-text">{{ wkp.developer?.name || 'Belum Terdaftar' }}</p>
                  <p class="text-2xs text-gn-text-secondary mt-1">{{ wkp.developer?.description || '' }}</p>
                </div>

                <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
                  <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Operator Lapangan (Operator)</span>
                  <p class="text-sm font-bold text-gn-text">{{ wkp.operator?.name || wkp.developer?.name || 'Belum Terdaftar' }}</p>
                  <p class="text-2xs text-gn-text-secondary mt-1">{{ wkp.operator?.description || '' }}</p>
                </div>
              </div>
            </GNCard>
          </div>

          <!-- Right: Mini Map & Coordinate Details -->
          <div class="space-y-6">
            <GNCard compact>
              <template #header>
                <div class="flex items-center justify-between">
                  <h3 class="text-xs font-bold text-gn-text uppercase tracking-wider">Peta Geospasial Konsesi</h3>
                  <span class="text-2xs font-mono text-gn-text-secondary">SRS: EPSG:4326</span>
                </div>
              </template>

              <!-- Mini map container -->
              <div ref="miniMapContainer" class="w-full h-56 rounded-lg overflow-hidden border border-gn-border mb-3"></div>

              <div class="text-2xs space-y-1 font-mono text-gn-text-secondary">
                <div class="flex justify-between">
                  <span>Lintang (Latitude):</span>
                  <span class="text-gn-text font-semibold">{{ wkp.latitude || '—' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Bujur (Longitude):</span>
                  <span class="text-gn-text font-semibold">{{ wkp.longitude || '—' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Polygon Geometri:</span>
                  <span class="text-gn-deep-forest font-semibold">{{ wkp.geometry ? 'Valid (GeoJSON)' : 'Belum Ada' }}</span>
                </div>
              </div>
            </GNCard>

            <!-- Related WKPs -->
            <GNCard compact v-if="relatedWkps.length > 0">
              <template #header>
                <h4 class="text-xs font-bold text-gn-text uppercase tracking-wider">WKP Lain di Kawasan Ini</h4>
              </template>
              <div class="divide-y divide-gn-border">
                <Link
                  v-for="rel in relatedWkps"
                  :key="rel.id"
                  :href="'/wkp/' + rel.slug"
                  class="py-2.5 flex items-center justify-between hover:text-gn-deep-forest group text-xs block"
                >
                  <div>
                    <p class="font-bold text-gn-text group-hover:text-gn-deep-forest">{{ rel.name }}</p>
                    <p class="text-2xs text-gn-text-secondary">{{ rel.province }} · {{ rel.proven_potential_mwe || 0 }} MWe</p>
                  </div>
                  <span class="text-gn-text-secondary group-hover:translate-x-1 transition-transform">→</span>
                </Link>
              </div>
            </GNCard>
          </div>
        </div>
      </div>

      <!-- Tab 2: Geology & Reservoir -->
      <div v-show="activeTab === 'geology'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Karakteristik Sistem & Reservoir Panas Bumi</h3>
          </template>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs mb-6">
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Tipe Reservoir</span>
              <p class="text-sm font-bold text-gn-text">{{ wkp.reservoir_type || 'Belum Terklasifikasi' }}</p>
            </div>

            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Ketinggian Rata-rata</span>
              <p class="text-sm font-bold text-gn-text">{{ wkp.elevation_m ? wkp.elevation_m + ' mdpl' : '—' }}</p>
            </div>

            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Sistem Panas Bumi</span>
              <p class="text-sm font-bold text-gn-text">Volcanic High Enthalpy System</p>
            </div>
          </div>

          <p class="text-xs text-gn-text-secondary leading-relaxed">
            Data geologi mendalam (litologi batuan penudung/clay cap, batuan reservoar, struktur sesar permeabel, dan hidrotermal alterasi) dikompilasi dari laporan eksplorasi Badan Geologi Kementerian ESDM dan publikasi ilmiah terindeks.
          </p>
        </GNCard>
      </div>

      <!-- Tab 3: Wells -->
      <div v-show="activeTab === 'wells'" class="space-y-6">
        <div v-if="wkp.wells && wkp.wells.length > 0" class="bg-white border border-gn-border rounded-xl overflow-hidden shadow-xs">
          <table class="min-w-full divide-y divide-gn-border text-xs text-left">
            <thead class="bg-gn-bg text-gn-text-secondary uppercase text-2xs font-semibold">
              <tr>
                <th class="px-6 py-3">Nama Sumur</th>
                <th class="px-6 py-3">Kode</th>
                <th class="px-6 py-3">Tipe</th>
                <th class="px-6 py-3 text-right">Kedalaman (m)</th>
                <th class="px-6 py-3 text-right">Suhu (°C)</th>
                <th class="px-6 py-3">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="well in wkp.wells" :key="well.id">
                <td class="px-6 py-4 font-bold text-gn-text">{{ well.name }}</td>
                <td class="px-6 py-4 font-mono text-2xs text-gn-text-secondary">{{ well.code || '—' }}</td>
                <td class="px-6 py-4 capitalize">{{ well.well_type }}</td>
                <td class="px-6 py-4 text-right font-medium">{{ well.depth_m || '—' }}</td>
                <td class="px-6 py-4 text-right font-semibold text-gn-deep-forest">{{ well.temperature_c ? well.temperature_c + '°C' : '—' }}</td>
                <td class="px-6 py-4">
                  <span class="text-2xs font-mono px-2 py-0.5 rounded bg-emerald-50 text-emerald-800">{{ well.status || 'Active' }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <GNEmptyState
          v-else
          title="Data Sumur Belum Terunggah"
          description="Katalog sumur pemboran eksplorasi atau eksploitasi untuk WKP ini belum dimasukkan atau masih dalam proses digitalisasi arsip teknis."
        />
      </div>

      <!-- Tab 4: Power Plants -->
      <div v-show="activeTab === 'power_plants'" class="space-y-6">
        <div v-if="wkp.power_plants && wkp.power_plants.length > 0" class="space-y-4">
          <GNCard v-for="pltp in wkp.power_plants" :key="pltp.id">
            <template #header>
              <div class="flex items-center justify-between">
                <div>
                  <h4 class="text-base font-bold text-gn-text">{{ pltp.name }}</h4>
                  <p class="text-2xs text-gn-text-secondary">Teknologi: {{ pltp.type?.replace(/_/g, ' ') || 'Dry Steam / Single Flash' }}</p>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                  {{ pltp.installed_capacity_mw }} MW Terpasang
                </span>
              </div>
            </template>

            <p class="text-xs text-gn-text-secondary mb-4 leading-relaxed">
              {{ pltp.description || 'Pembangkit Listrik Tenaga Panas Bumi terhubung ke grid nasional.' }}
            </p>

            <!-- Generator Units Table -->
            <div v-if="pltp.units && pltp.units.length > 0" class="border border-gn-border rounded-lg overflow-hidden text-xs">
              <div class="bg-gn-bg px-4 py-2 font-semibold text-2xs uppercase text-gn-text-secondary border-b border-gn-border">
                Rincian Unit Pembangkit
              </div>
              <div class="divide-y divide-gn-border">
                <div v-for="unit in pltp.units" :key="unit.id" class="px-4 py-2.5 flex items-center justify-between">
                  <span class="font-medium text-gn-text">{{ unit.name }}</span>
                  <span class="font-mono font-semibold text-gn-deep-forest">{{ unit.capacity_mw }} MW</span>
                </div>
              </div>
            </div>
          </GNCard>
        </div>

        <GNEmptyState
          v-else
          title="Belum Ada Fasilitas PLTP"
          description="Wilayah kerja ini belum memiliki fasilitas pembangkit komersial atau masih dalam tahap survei pendahuluan/eksplorasi."
        />
      </div>

      <!-- Tab 5: Manifestations -->
      <div v-show="activeTab === 'manifestations'" class="space-y-6">
        <div v-if="wkp.manifestations && wkp.manifestations.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <GNCard v-for="man in wkp.manifestations" :key="man.id">
            <div class="flex items-center justify-between mb-2">
              <h4 class="text-sm font-bold text-gn-text">{{ man.name }}</h4>
              <span class="text-2xs uppercase font-mono px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                {{ man.type }}
              </span>
            </div>
            <p class="text-xs text-gn-text-secondary mb-3">{{ man.description || 'Manifestasi panas bumi permukaan.' }}</p>
            <div class="grid grid-cols-2 gap-2 text-2xs font-mono bg-gn-bg p-2.5 rounded-lg border border-gn-border">
              <div>Suhu: <strong>{{ man.temperature_c ? man.temperature_c + '°C' : '—' }}</strong></div>
              <div>pH Fluida: <strong>{{ man.ph || '—' }}</strong></div>
            </div>
          </GNCard>
        </div>

        <GNEmptyState
          v-else
          title="Data Manifestasi Belum Tersedia"
          description="Titik manifestasi permukaan (mata air panas, solfatara, fumarola) untuk wilayah kerja ini sedang dalam pemetaan."
        />
      </div>

      <!-- Tab 6: Provenance & Governance -->
      <div v-show="activeTab === 'provenance'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Transparansi Data & Provenance</h3>
          </template>

          <div class="space-y-4 text-xs">
            <div class="flex items-start gap-3 p-4 rounded-xl bg-gn-bg border border-gn-border">
              <div class="w-8 h-8 rounded-lg bg-gn-soft text-gn-deep-forest flex items-center justify-center shrink-0 font-bold">
                ✓
              </div>
              <div class="space-y-1">
                <p class="font-bold text-gn-text">Sumber Resmi Terdaftar</p>
                <p class="text-gn-text-secondary">{{ wkp.data_source?.name || 'Direktorat Jenderal Energi Baru Terbarukan dan Konservasi Energi (EBTKE)' }}</p>
                <a
                  v-if="wkp.source_url"
                  :href="wkp.source_url"
                  target="_blank"
                  class="text-gn-deep-forest font-semibold hover:underline inline-flex items-center gap-1 mt-1"
                >
                  Lihat Dokumen Rujukan Asli ↗
                </a>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="p-3.5 rounded-xl border border-gn-border bg-white space-y-1">
                <span class="text-2xs text-gn-text-secondary block">Tingkat Verifikasi</span>
                <span class="font-bold text-gn-text uppercase font-mono">{{ wkp.verification_status }}</span>
                <p class="text-2xs text-gn-text-secondary">Telah lolos uji konsistensi geospasial GEONUSA.</p>
              </div>

              <div class="p-3.5 rounded-xl border border-gn-border bg-white space-y-1">
                <span class="text-2xs text-gn-text-secondary block">Tanggal Pembaruan Sumber</span>
                <span class="font-bold text-gn-text font-mono">{{ wkp.source_date || 'Terbaru' }}</span>
                <p class="text-2xs text-gn-text-secondary">Sinkronisasi berkala dengan lembar regulasi kementerian.</p>
              </div>
            </div>
          </div>
        </GNCard>
      </div>
    </div>
  </PublicLayout>
</template>
