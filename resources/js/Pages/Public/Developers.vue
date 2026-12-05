<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const activeTab = ref('atlas')

const endpoints = [
  {
    id: 'atlas',
    method: 'GET',
    path: '/api/v1/atlas/wkp',
    title: 'GeoJSON FeatureCollection — WKP Boundaries',
    description: 'Mengembalikan seluruh batas polygon konsesi Wilayah Kerja Panas Bumi resmi dalam format GeoJSON standar RFC 7946 lengkap dengan properti kapasitas dan status pengembang.',
    curl: 'curl -X GET "https://geonusa.org/api/v1/atlas/wkp" \\\n  -H "Accept: application/json"',
    js: 'const res = await fetch("/api/v1/atlas/wkp");\nconst geojson = await res.json();\nconsole.log(geojson.features);',
    response: '{\n  "type": "FeatureCollection",\n  "features": [\n    {\n      "type": "Feature",\n      "geometry": { "type": "Polygon", "coordinates": [...] },\n      "properties": {\n        "id": 1,\n        "name": "WKP Kamojang - Darajat",\n        "slug": "wkp-kamojang-darajat",\n        "island": "Jawa",\n        "development_status": "operation",\n        "estimated_capacity_mwe": 300,\n        "installed_capacity_mw": 235\n      }\n    }\n  ]\n}',
  },
  {
    id: 'wkp-list',
    method: 'GET',
    path: '/api/v1/wkp',
    title: 'WKP Directory & Filters',
    description: 'Mengambil daftar Wilayah Kerja Panas Bumi dengan pagination dan filter parameter multi-segi (island, status, province, search).',
    curl: 'curl -X GET "https://geonusa.org/api/v1/wkp?island=Jawa&status=operation&per_page=10" \\\n  -H "Accept: application/json"',
    js: 'const res = await fetch("/api/v1/wkp?island=Jawa&status=operation");\nconst data = await res.json();\nconsole.log(data.data.data);',
    response: '{\n  "status": "success",\n  "data": {\n    "current_page": 1,\n    "data": [\n      {\n        "id": 1,\n        "name": "WKP Kamojang - Darajat",\n        "code": "WKP-KMJ-001",\n        "island": "Jawa",\n        "development_status": "operation",\n        "fields_count": 1,\n        "wells_count": 1,\n        "power_plants_count": 1\n      }\n    ],\n    "total": 10\n  }\n}',
  },
  {
    id: 'wkp-detail',
    method: 'GET',
    path: '/api/v1/wkp/{slug}',
    title: 'WKP Technical Specification',
    description: 'Mengambil data teknis lengkap satu WKP: relasi pengembang, operator, lapangan, sumur PTS, pembangkit listrik, dan publikasi riset terkait.',
    curl: 'curl -X GET "https://geonusa.org/api/v1/wkp/wkp-dieng" \\\n  -H "Accept: application/json"',
    js: 'const res = await fetch("/api/v1/wkp/wkp-dieng");\nconst data = await res.json();\nconsole.log(data.data.wells);',
    response: '{\n  "status": "success",\n  "data": {\n    "id": 2,\n    "name": "WKP Dieng",\n    "slug": "wkp-dieng",\n    "estimated_capacity_mwe": 400,\n    "fields": [...],\n    "wells": [...],\n    "power_plants": [...],\n    "manifestations": [...]\n  }\n}',
  },
  {
    id: 'spatial-nearby',
    method: 'GET',
    path: '/api/v1/spatial/nearby',
    title: 'Spatial Radius Proximity Search',
    description: 'Mencari entitas panas bumi (WKP, lapangan, sumur, PLTP, manifestasi) dalam radius kilometer tertentu dari titik koordinat GPS.',
    curl: 'curl -X GET "https://geonusa.org/api/v1/spatial/nearby?latitude=-7.2185&longitude=109.9082&radius_km=30" \\\n  -H "Accept: application/json"',
    js: 'const params = new URLSearchParams({ latitude: -7.2185, longitude: 109.9082, radius_km: 30 });\nconst res = await fetch(`/api/v1/spatial/nearby?${params}`);\nconst data = await res.json();\nconsole.log(data.data.wells);',
    response: '{\n  "status": "success",\n  "data": {\n    "query": { "center": { "latitude": -7.2185, "longitude": 109.9082 }, "radius_km": 30 },\n    "wkps": [{ "name": "WKP Dieng", "distance_km": 0.0 }],\n    "wells": [{ "code": "HCE-9A", "distance_km": 0.82 }],\n    "manifestations": [{ "name": "Kawah Sileri", "distance_km": 1.45 }]\n  }\n}',
  },
  {
    id: 'analytics-national',
    method: 'GET',
    path: '/api/v1/analytics/national',
    title: 'National Analytics & Aggregates',
    description: 'Agregat nasional rasio potensi vs terpasang, pemecahan per pulau, distribusi status, dan timeline COD seluruh pembangkit Indonesia.',
    curl: 'curl -X GET "https://geonusa.org/api/v1/analytics/national" \\\n  -H "Accept: application/json"',
    js: 'const res = await fetch("/api/v1/analytics/national");\nconst stats = await res.json();\nconsole.log(stats.data.national_totals);',
    response: '{\n  "status": "success",\n  "data": {\n    "national_totals": {\n      "potential_mwe": 2985,\n      "installed_mw": 1402,\n      "national_utilization_percent": 46.97\n    },\n    "islands": [...],\n    "status_distribution": [...],\n    "cod_timeline": [...]\n  }\n}',
  },
]
</script>

<template>
  <Head title="Developer API Ecosystem — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-10">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Open Geospatial Data API
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          GEONUSA Developer API Ecosystem
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl leading-relaxed">
          Akses terprogram ke repositori data panas bumi Indonesia melalui RESTful API berstandar terbuka.
          Mendukung integrasi GIS, model reservoir numerik, aplikasi pihak ketiga, dan analitik energi terbarukan.
        </p>
      </div>

      <!-- Quick Info Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-10 text-xs">
        <GNCard>
          <div class="font-bold text-gn-text uppercase tracking-wider mb-1">Base Endpoint</div>
          <code class="text-gn-deep-forest font-mono text-sm block">https://geonusa.org/api/v1</code>
          <p class="text-2xs text-gn-text-secondary mt-1">Semua request menghasilkan format data JSON standar.</p>
        </GNCard>

        <GNCard>
          <div class="font-bold text-gn-text uppercase tracking-wider mb-1">Standar Geospasial</div>
          <code class="text-gn-deep-forest font-mono text-sm block">EPSG:4326 (WGS 84)</code>
          <p class="text-2xs text-gn-text-secondary mt-1">GeoJSON RFC 7946 dengan koordinat [longitude, latitude].</p>
        </GNCard>

        <GNCard>
          <div class="font-bold text-gn-text uppercase tracking-wider mb-1">Lisensi Data</div>
          <code class="text-gn-deep-forest font-mono text-sm block">CC BY 4.0 / Public Record</code>
          <p class="text-2xs text-gn-text-secondary mt-1">Wajib mencantumkan atribusi GEONUSA & sumber resmi pengembang/konsesi.</p>
        </GNCard>
      </div>

      <!-- Endpoints Directory -->
      <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        <!-- Sidebar Navigation -->
        <div class="space-y-1.5">
          <button
            v-for="ep in endpoints"
            :key="ep.id"
            @click="activeTab = ep.id"
            :class="[
              'w-full text-left px-4 py-3 rounded-2xl text-xs font-semibold transition-all flex items-center justify-between',
              activeTab === ep.id
                ? 'bg-[#C9F330] text-[#142608] shadow-[0_6px_20px_rgba(130,184,46,0.18)]'
                : 'bg-white text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10] shadow-[0_4px_18px_rgba(20,38,8,0.03)]'
            ]"
          >
            <span class="truncate">{{ ep.title }}</span>
            <span class="text-2xs font-mono uppercase opacity-80 shrink-0 ml-2">{{ ep.method }}</span>
          </button>
        </div>

        <!-- Documentation Body -->
        <div class="lg:col-span-3">
          <div v-for="ep in endpoints" :key="ep.id">
            <GNCard v-if="activeTab === ep.id">
              <div class="space-y-5">
                <!-- Endpoint Header -->
                <div class="border-b border-[#EFF3EA] pb-4">
                  <div class="flex items-center gap-2.5 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-2xs font-bold font-mono uppercase bg-[#F4FCE3] text-[#3F6B0B]">
                      {{ ep.method }}
                    </span>
                    <span class="font-mono text-sm font-bold text-[#111C10]">{{ ep.path }}</span>
                  </div>
                  <h2 class="text-lg font-bold text-[#111C10]">{{ ep.title }}</h2>
                  <p class="text-xs text-[#5A6B58] mt-1 leading-relaxed">{{ ep.description }}</p>
                </div>

                <!-- Code Example: cURL -->
                <div>
                  <h3 class="text-2xs font-bold text-[#111C10] uppercase tracking-wider mb-2">Contoh Request (cURL)</h3>
                  <pre class="p-4 rounded-2xl bg-[#142211] text-[#EDF5E3] text-xs font-mono overflow-x-auto leading-relaxed">{{ ep.curl }}</pre>
                </div>

                <!-- Code Example: JavaScript -->
                <div>
                  <h3 class="text-2xs font-bold text-[#111C10] uppercase tracking-wider mb-2">Contoh Request (JavaScript)</h3>
                  <pre class="p-4 rounded-2xl bg-[#142211] text-[#EDF5E3] text-xs font-mono overflow-x-auto leading-relaxed">{{ ep.js }}</pre>
                </div>

                <!-- Example Response -->
                <div>
                  <h3 class="text-2xs font-bold text-[#111C10] uppercase tracking-wider mb-2">Contoh Respon (200 OK)</h3>
                  <pre class="p-4 rounded-2xl bg-[#0D160B] text-[#C9F330] text-xs font-mono overflow-x-auto max-h-60 leading-relaxed">{{ ep.response }}</pre>
                </div>
              </div>
            </GNCard>
          </div>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

