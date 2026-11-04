<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  researchers: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  stats: {
    total_researchers: number
    institutions_count: number
  }
  filters: {
    search?: string
    institution?: string
  }
}>()

const search = ref(props.filters.search || '')

const applyFilters = () => {
  router.get(
    '/researchers',
    { search: search.value || undefined },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})
</script>

<template>
  <Head title="Peneliti Panas Bumi Indonesia — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Direktori Pakar & Ilmuwan
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          Peneliti Panas Bumi Indonesia
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Profil para pakar dan ilmuwan yang berkontribusi dalam penelitian, eksplorasi, dan pengembangan
          energi panas bumi Indonesia — dari geologi, geofisika, hingga teknik reservoir.
        </p>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 gap-4 mb-8">
        <GNStatCard label="Total Peneliti" :value="stats.total_researchers" unit="profil" />
        <GNStatCard label="Institusi" :value="stats.institutions_count" unit="institusi" />
      </div>

      <!-- Search -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8 text-xs">
        <div class="relative">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama peneliti, institusi, keahlian..."
            class="w-full rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Researcher Cards -->
      <div v-if="researchers.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <GNCard v-for="r in researchers.data" :key="r.id" hoverable>
          <div class="flex flex-col h-full justify-between">
            <div>
              <div class="flex items-start gap-3 mb-3">
                <div class="w-12 h-12 rounded-full bg-gn-deep-forest text-white flex items-center justify-center text-lg font-bold shrink-0">
                  {{ r.name.charAt(0) }}
                </div>
                <div>
                  <h3 class="text-sm font-bold text-gn-text leading-snug">
                    <Link :href="'/researchers/' + r.slug" class="hover:text-gn-deep-forest transition-colors">
                      {{ r.name }}
                    </Link>
                  </h3>
                  <p class="text-2xs text-gn-deep-forest font-medium mt-0.5">{{ r.title }}</p>
                  <p class="text-2xs text-gn-text-secondary">{{ r.institution }}</p>
                </div>
              </div>

              <p class="text-xs text-gn-text-secondary leading-relaxed line-clamp-3 mb-3">
                {{ r.bio }}
              </p>

              <!-- Expertise -->
              <div v-if="r.expertise_areas" class="flex flex-wrap gap-1.5">
                <span
                  v-for="area in (r.expertise_areas || []).slice(0, 4)"
                  :key="area"
                  class="text-2xs px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border"
                >
                  {{ area }}
                </span>
              </div>
            </div>

            <div class="flex items-center justify-between mt-4 pt-3 border-t border-gn-border">
              <div class="flex items-center gap-2">
                <a
                  v-if="r.orcid_id"
                  :href="`https://orcid.org/${r.orcid_id}`"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-2xs px-1.5 py-0.5 rounded bg-green-50 text-green-700 font-mono hover:underline"
                  title="ORCID"
                >
                  ORCID
                </a>
                <a
                  v-if="r.scopus_id"
                  :href="`https://www.scopus.com/authid/detail.uri?authorId=${r.scopus_id}`"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-2xs px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 font-mono hover:underline"
                  title="Scopus"
                >
                  Scopus
                </a>
              </div>

              <Link :href="'/researchers/' + r.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                Profil →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Belum Ada Data Peneliti"
        description="Profil peneliti panas bumi Indonesia sedang dalam proses verifikasi dan kurasi."
      />
    </div>
  </PublicLayout>
</template>

