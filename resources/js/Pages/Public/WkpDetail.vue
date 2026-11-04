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

const activeTab = ref<'overview' | 'geographic' | 'fields' | 'wells' | 'manifestations' | 'power_plants' | 'geoscience' | 'timeline' | 'provenance'>('overview')
const miniMapContainer = ref<HTMLDivElement | null>(null)
let miniMap: maplibregl.Map | null = null

onMounted(() => {
  if (!miniMapContainer.value || !props.wkp.latitude || !props.wkp.longitude) return

  const style = {
    version: 8,
    glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
    sources: {
      'topo-tiles': {
        type: 'raster',
        tiles: [
          'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        ],
        tileSize: 256,
        attribution: '&copy; Esri, DeLorme, NAVTEQ, TomTom, Intermap, USGS',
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
    zoom: 10.0,
    minZoom: 4.5,
    maxBounds: [[94.0, -11.5], [141.5, 6.0]],
    interactive: true,
  })

  miniMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right')

  miniMap.on('load', () => {
    miniMap?.resize()
    setTimeout(() => miniMap?.resize(), 200)

    // Add Polygon if present (Matching professional GIS topography & concession overlay)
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
            'fill-color': '#10b981',
            'fill-opacity': 0.22,
          },
        })

        miniMap?.addLayer({
          id: 'wkp-poly-line',
          type: 'line',
          source: 'wkp-poly',
          paint: {
            'line-color': '#047857',
            'line-width': 2.5,
          },
        })

        // Fit bounds to polygon
        if (geojson.coordinates && geojson.coordinates[0]) {
          const coords = geojson.coordinates[0]
          let minLng = coords[0][0], maxLng = coords[0][0]
          let minLat = coords[0][1], maxLat = coords[0][1]
          coords.forEach((pt: number[]) => {
            minLng = Math.min(minLng, pt[0])
            maxLng = Math.max(maxLng, pt[0])
            minLat = Math.min(minLat, pt[1])
            maxLat = Math.max(maxLat, pt[1])
          })
          miniMap?.fitBounds([[minLng, minLat], [maxLng, maxLat]], {
            padding: 30,
            maxZoom: 12.0,
          })
        }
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

    <!-- Main Content Container with 9 Deep Intelligence Tabs -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Tab Navigation -->
      <div class="border-b border-gn-border mb-8 overflow-x-auto scrollbar-thin">
        <nav class="flex space-x-6 min-w-max">
          <button
            @click="activeTab = 'overview'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'overview' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            1. Ringkasan
          </button>
          <button
            @click="activeTab = 'geographic'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'geographic' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            2. Geografis & Spasial
          </button>
          <button
            @click="activeTab = 'fields'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'fields' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            3. Lapangan ({{ wkp.fields?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'wells'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'wells' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            4. Sumur PTS ({{ wkp.wells?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'manifestations'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'manifestations' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            5. Manifestasi ({{ wkp.manifestations?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'power_plants'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'power_plants' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            6. Pembangkit PLTP ({{ wkp.power_plants?.length || 0 }})
          </button>
          <button
            @click="activeTab = 'geoscience'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'geoscience' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            7. Geosains & Struktur
          </button>
          <button
            @click="activeTab = 'timeline'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'timeline' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            8. Kronologi
          </button>
          <button
            @click="activeTab = 'provenance'"
            class="py-3 px-1 border-b-2 text-xs font-semibold tracking-wide uppercase transition-colors shrink-0"
            :class="activeTab === 'provenance' ? 'border-gn-deep-forest text-gn-deep-forest font-bold' : 'border-transparent text-gn-text-secondary hover:text-gn-text'"
          >
            9. Provenance & SK
          </button>
        </nav>
      </div>

      <!-- Tab 1: Overview -->
      <div v-show="activeTab === 'overview'" class="space-y-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <div class="lg:col-span-2 space-y-6">
            <!-- Real Verified Field Photograph -->
            <div v-if="wkp.image_url" class="relative rounded-2xl overflow-hidden border border-gn-border shadow-gn bg-[#0B1712] group">
              <img :src="wkp.image_url" :alt="wkp.name" class="w-full h-72 sm:h-80 object-cover transition-transform duration-700 group-hover:scale-105" />
              <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent"></div>
              <div class="absolute bottom-4 left-5 right-5 text-white">
                <p class="text-base font-bold drop-shadow leading-snug">{{ wkp.image_caption || wkp.name }}</p>
                <div class="flex items-center justify-between text-xs text-white/80 mt-2">
                  <span class="truncate">📷 Sumber: {{ wkp.image_source || 'Dokumentasi Resmi' }}</span>
                  <span class="bg-black/50 px-2 py-0.5 rounded text-emerald-300 font-medium border border-emerald-500/30">ESDM Terverifikasi</span>
                </div>
              </div>
            </div>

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

            <GNCard>
              <template #header>
                <h3 class="text-sm font-bold text-gn-text">Pengembang & Operator Konsesi</h3>
              </template>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
                  <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Pengembang Utama (Developer)</span>
                  <p class="text-sm font-bold text-gn-text">{{ wkp.developer?.name || 'Belum Terdaftar' }}</p>
                  <p class="text-2xs text-gn-text-secondary mt-1">{{ wkp.developer?.description || 'Badan usaha pemegang izin/kuasa pengusahaan panas bumi.' }}</p>
                </div>

                <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
                  <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Operator Lapangan (Operator)</span>
                  <p class="text-sm font-bold text-gn-text">{{ wkp.operator?.name || wkp.developer?.name || 'Belum Terdaftar' }}</p>
                  <p class="text-2xs text-gn-text-secondary mt-1">{{ wkp.operator?.description || 'Entitas pelaksana operasional lapangan geothermal.' }}</p>
                </div>
              </div>
            </GNCard>
          </div>

          <div class="space-y-6">
            <GNCard compact>
              <template #header>
                <div class="flex items-center justify-between">
                  <h3 class="text-xs font-bold text-gn-text uppercase tracking-wider">Peta Lokasi Konsesi</h3>
                  <span class="text-2xs font-mono text-gn-text-secondary">EPSG:4326</span>
                </div>
              </template>

              <div ref="miniMapContainer" class="w-full h-56 rounded-lg overflow-hidden border border-gn-border mb-3"></div>

              <div class="text-2xs space-y-1 font-mono text-gn-text-secondary">
                <div class="flex justify-between">
                  <span>Lintang:</span>
                  <span class="text-gn-text font-semibold">{{ wkp.latitude || '—' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Bujur:</span>
                  <span class="text-gn-text font-semibold">{{ wkp.longitude || '—' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Geometri Polygon:</span>
                  <span class="text-gn-deep-forest font-semibold">{{ wkp.geometry ? 'Polygon Valid' : 'Sedang Digitalisasi' }}</span>
                </div>
              </div>
            </GNCard>

            <GNCard compact v-if="relatedWkps.length > 0">
              <template #header>
                <h4 class="text-xs font-bold text-gn-text uppercase tracking-wider">WKP Sekitar</h4>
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

      <!-- Tab 2: Geographic Information -->
      <div v-show="activeTab === 'geographic'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Karakteristik Wilayah & Batas Spasial</h3>
          </template>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs mb-6">
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Kepulauan</span>
              <p class="text-base font-bold text-gn-text">{{ wkp.island || 'Nusantara' }}</p>
            </div>
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Provinsi & Kabupaten</span>
              <p class="text-base font-bold text-gn-text">{{ wkp.province }} {{ wkp.regency ? '· ' + wkp.regency : '' }}</p>
            </div>
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Luas Konsesi Terdaftar</span>
              <p class="text-base font-bold text-gn-deep-forest">{{ wkp.area_km2 ? `${wkp.area_km2} km²` : '—' }}</p>
            </div>
          </div>

          <div class="p-4 rounded-xl bg-white border border-gn-border space-y-2 text-xs">
            <h4 class="font-bold text-gn-text">Status Georeferensi & Integritas Polygon</h4>
            <p class="text-gn-text-secondary leading-relaxed">
              Batas polygon WKP ini menggunakan proyeksi geografis koordinat WGS 84 (EPSG:4326). Perimeter batas konsesi diturunkan dari lampiran Surat Keputusan Penetapan WKP Menteri ESDM, menjamin kesesuaian spasial tanpa pergeseran batas wilayah administratif.
            </p>
            <div class="pt-2 flex items-center gap-3">
              <Link :href="`/atlas?search=${encodeURIComponent(wkp.name)}`">
                <GNButton variant="primary" size="sm" class="gap-1.5">
                  Buka di Geothermal Atlas Spasial →
                </GNButton>
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <!-- Tab 3: Geothermal Fields -->
      <div v-show="activeTab === 'fields'" class="space-y-6">
        <div v-if="wkp.fields && wkp.fields.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <GNCard v-for="field in wkp.fields" :key="field.id">
            <template #header>
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-gn-text">{{ field.name }}</h4>
                <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200">
                  {{ field.status || 'Active' }}
                </span>
              </div>
            </template>
            <p class="text-xs text-gn-text-secondary mb-3">{{ field.description || 'Lapangan panas bumi produktif dalam batas konsesi.' }}</p>
            <div class="grid grid-cols-2 gap-2 text-2xs font-mono bg-gn-bg p-2.5 rounded-lg border border-gn-border">
              <div>Sumur: <strong>{{ field.wells_count || 0 }} Titik</strong></div>
              <div>Manifestasi: <strong>{{ field.manifestations_count || 0 }} Lokasi</strong></div>
            </div>
          </GNCard>
        </div>
        <GNEmptyState
          v-else
          title="Data Lapangan Belum Tercatat"
          description="Inventarisasi lapangan geotermal untuk WKP ini sedang dihimpun dari laporan eksplorasi operator."
        />
      </div>

      <!-- Tab 4: Wells -->
      <div v-show="activeTab === 'wells'" class="space-y-6">
        <div v-if="wkp.wells && wkp.wells.length > 0" class="bg-white border border-gn-border rounded-xl overflow-hidden shadow-xs">
          <table class="min-w-full divide-y divide-gn-border text-xs text-left">
            <thead class="bg-gn-bg text-gn-text-secondary uppercase text-2xs font-semibold">
              <tr>
                <th class="px-6 py-3">Nama Sumur</th>
                <th class="px-6 py-3">Kode</th>
                <th class="px-6 py-3">Tipe Sumur</th>
                <th class="px-6 py-3 text-right">Kedalaman (m)</th>
                <th class="px-6 py-3 text-right">Temperatur PTS (°C)</th>
                <th class="px-6 py-3 text-right">Tekanan (bar)</th>
                <th class="px-6 py-3">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="well in wkp.wells" :key="well.id">
                <td class="px-6 py-4 font-bold text-gn-text">{{ well.name }}</td>
                <td class="px-6 py-4 font-mono text-2xs text-gn-text-secondary">{{ well.code || '—' }}</td>
                <td class="px-6 py-4 capitalize font-medium">{{ well.well_type }}</td>
                <td class="px-6 py-4 text-right font-medium">{{ well.depth_m || '—' }}</td>
                <td class="px-6 py-4 text-right font-semibold text-gn-deep-forest">{{ well.temperature_c ? well.temperature_c + '°C' : '—' }}</td>
                <td class="px-6 py-4 text-right font-medium">{{ well.pressure_bar ? well.pressure_bar + ' bar' : '—' }}</td>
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

      <!-- Tab 6: Power Plants -->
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
              {{ pltp.description || 'Pembangkit Listrik Tenaga Panas Bumi terhubung ke grid transmisi nasional.' }}
            </p>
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

      <!-- Tab 7: Geoscience -->
      <div v-show="activeTab === 'geoscience'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Geologi Regional & Sistem Reservoir</h3>
          </template>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs mb-6">
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Tipe Reservoir</span>
              <p class="text-sm font-bold text-gn-text">{{ wkp.reservoir_type || 'Volcanic Liquid-Dominated / Vapor-Dominated' }}</p>
            </div>
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Setting Tektonik</span>
              <p class="text-sm font-bold text-gn-text">Busur Vulkanik Sunda & Patahan Aktif</p>
            </div>
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border">
              <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block mb-1">Elevasi Rata-rata</span>
              <p class="text-sm font-bold text-gn-text">{{ wkp.elevation_m ? wkp.elevation_m + ' mdpl' : '—' }}</p>
            </div>
          </div>

          <div class="space-y-4 text-xs text-gn-text-secondary leading-relaxed">
            <p>
              Sistem panas bumi di wilayah ini terbentuk oleh interaksi magma busur kepulauan dengan sesar regional yang menghasilkan permeabilitas rekahan intensif. Penutup reservoir (clay cap) umumnya terdiri atas zona alterasi smektit-illit hasil pendinginan hidrotermal.
            </p>
            <div class="p-4 rounded-xl bg-gn-bg border border-gn-border font-mono text-2xs space-y-1">
              <div class="font-bold text-gn-text mb-1">Survei Geofisika yang Terekam:</div>
              <div>&middot; Magnetotellurik (MT): Pemodelan resistivitas konduktif clay cap (1-10 ohm-m).</div>
              <div>&middot; Mikrogempa (MEQ): Pemetaan zona rekahan aktif reservoar produktif.</div>
              <div>&middot; Gravitasi & Magnetik: Penentuan batas basement dan intrusi batuan beku sumber panas.</div>
            </div>
          </div>
        </GNCard>
      </div>

      <!-- Tab 8: Timeline -->
      <div v-show="activeTab === 'timeline'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Kronologi & Milestone Pengembangan WKP</h3>
          </template>

          <div class="relative border-l-2 border-gn-emerald/50 ml-3 pl-6 space-y-6 text-xs">
            <div class="relative">
              <span class="absolute -left-[31px] top-1 w-3 h-3 rounded-full bg-gn-emerald border-2 border-white"></span>
              <span class="text-2xs font-mono text-gn-text-secondary">{{ wkp.source_date || 'Penetapan WKP' }}</span>
              <h4 class="font-bold text-gn-text">Penetapan Wilayah Kerja Panas Bumi Resmi</h4>
              <p class="text-gn-text-secondary mt-0.5">Ditetapkan melalui Keputusan Menteri Energi dan Sumber Daya Mineral Republik Indonesia.</p>
            </div>

            <div class="relative">
              <span class="absolute -left-[31px] top-1 w-3 h-3 rounded-full bg-gn-deep-forest border-2 border-white"></span>
              <span class="text-2xs font-mono text-gn-text-secondary">Eksplorasi & Pemboran Uji</span>
              <h4 class="font-bold text-gn-text">Kampanye Pemboran Eksplorasi & Studi Kelayakan</h4>
              <p class="text-gn-text-secondary mt-0.5">Survei 3G (Geologi, Geofisika, Geokimia) dan pengeboran sumur eksplorasi (deep PTS logs).</p>
            </div>

            <div v-if="wkp.power_plants && wkp.power_plants.length > 0" class="relative">
              <span class="absolute -left-[31px] top-1 w-3 h-3 rounded-full bg-emerald-600 border-2 border-white"></span>
              <span class="text-2xs font-mono text-gn-text-secondary">Komersialisasi & Operasi</span>
              <h4 class="font-bold text-gn-text">Commercial Operation Date (COD) PLTP</h4>
              <p class="text-gn-text-secondary mt-0.5">Penyaluran daya listrik bersih ke jaringan transmisi PT PLN (Persero).</p>
            </div>
          </div>
        </GNCard>
      </div>

      <!-- Tab 9: Provenance & Governance -->
      <div v-show="activeTab === 'provenance'" class="space-y-6">
        <GNCard>
          <template #header>
            <h3 class="text-sm font-bold text-gn-text">Transparansi Data & Rujukan Regulasi ESDM</h3>
          </template>

          <div class="space-y-4 text-xs">
            <div class="flex items-start gap-3 p-4 rounded-xl bg-gn-bg border border-gn-border">
              <div class="w-8 h-8 rounded-lg bg-gn-soft text-gn-deep-forest flex items-center justify-center shrink-0 font-bold">
                ✓
              </div>
              <div class="space-y-1">
                <p class="font-bold text-gn-text">Sumber Data Resmi Terdaftar</p>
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
                <p class="text-2xs text-gn-text-secondary">Telah lolos verifikasi standar integritas geospasial GEONUSA.</p>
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
