<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  publications: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search: string
    type: string
    wkp: string
  }
  types: string[]
  wkps: { id: number; name: string }[]
  totalCount: number
  totalCitations: number
}>()

const search = ref(props.filters.search)
const type = ref(props.filters.type)
const wkp = ref(props.filters.wkp)

const applyFilters = () => {
  router.get(
    '/research',
    {
      search: search.value || undefined,
      type: type.value || undefined,
      wkp: wkp.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([type, wkp], applyFilters)
</script>

<template>
  <Head title="Research & Publications — Repositori Riset Panas Bumi Nusantara" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Koleksi Ilmiah & Publikasi Terindeks
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Scientific Research & Publications
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Pusat riset terbuka GEONUSA Institute. Menghimpun artikel jurnal internasional (Geothermics, JVGR), prosiding World Geothermal Congress (WGC), dan laporan eksplorasi teknis ber-DOI.
        </p>
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari judul paper, penulis, DOI, topik..."
            class="w-full rounded-2xl bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
          />
          <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="type" class="rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] capitalize focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow">
          <option value="">Semua Jenis Publikasi</option>
          <option v-for="t in types" :key="t" :value="t">{{ t?.replace(/_/g, ' ') }}</option>
        </select>

        <select v-model="wkp" class="rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow">
          <option value="">Semua Wilayah Kerja</option>
          <option v-for="w in wkps" :key="w.id" :value="w.id">{{ w.name }}</option>
        </select>
      </div>

      <!-- Publications List -->
      <div v-if="publications.data.length > 0" class="space-y-4">
        <GNCard v-for="pub in publications.data" :key="pub.id" hoverable>
          <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div class="space-y-2 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-semibold">
                  {{ pub.type?.replace(/_/g, ' ') }}
                </span>
                <span class="text-2xs font-mono text-[#8A998E]" v-if="pub.doi">
                  DOI: {{ pub.doi }}
                </span>
                <span class="text-2xs text-[#8A998E]" v-if="pub.publication_date">
                  · {{ pub.publication_date }}
                </span>
              </div>

              <h3 class="text-base font-bold text-[#111C10] leading-snug">
                <Link :href="'/research/' + pub.slug" class="hover:text-[#5C9A11] transition-colors">
                  {{ pub.title }}
                </Link>
              </h3>

              <!-- Authors -->
              <p class="text-xs text-gn-text-secondary">
                <span class="font-semibold text-gn-text">Penulis:</span>
                {{ Array.isArray(pub.authors) ? pub.authors.join(', ') : pub.authors }}
              </p>

              <!-- Journal / Source -->
              <p class="text-xs text-gn-text-secondary italic">
                {{ pub.journal }} <span v-if="pub.publisher">({{ pub.publisher }})</span>
              </p>

              <p class="text-xs text-gn-text leading-relaxed line-clamp-2 pt-1">
                {{ pub.abstract }}
              </p>

              <!-- Keywords -->
              <div v-if="pub.keywords" class="flex flex-wrap gap-1.5 pt-2">
                <span
                  v-for="kw in (Array.isArray(pub.keywords) ? pub.keywords : [])"
                  :key="kw"
                  class="text-2xs px-2.5 py-0.5 rounded-full bg-[#F9FBF6] text-[#5A6B58] font-medium"
                >
                  #{{ kw }}
                </span>
              </div>
            </div>

            <!-- Citation count badge & Action -->
            <div class="flex flex-col items-end justify-between shrink-0 self-stretch">
              <div class="text-right">
                <span class="text-sm font-bold text-[#111C10] block leading-none">{{ pub.citation_count || 0 }}</span>
                <span class="text-2xs text-[#8A998E] uppercase">Sitasi</span>
              </div>

              <Link :href="'/research/' + pub.slug" class="text-xs font-semibold text-[#5C9A11] hover:text-[#3F6B0B] transition-colors">
                Buka Artikel & Sitasi →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada Publikasi Ditemukan"
        description="Belum ada karya ilmiah yang sesuai dengan kata kunci pencarian Anda."
      />
    </div>
  </PublicLayout>
</template>
