<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  articles: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  featured: any[]
  categories: Record<string, number>
  filters: {
    search?: string
    category?: string
  }
}>()

const search = ref(props.filters.search || '')
const category = ref(props.filters.category || '')

const categoryLabels: Record<string, string> = {
  regulatory: 'Regulasi & Kebijakan',
  exploration: 'Eksplorasi & Pengembangan',
  event: 'Acara & Kegiatan',
  research: 'Riset & Inovasi',
  institute: 'Berita GEONUSA',
}

const categoryColors: Record<string, string> = {
  regulatory: 'bg-indigo-50 text-indigo-700',
  exploration: 'bg-amber-50 text-amber-700',
  event: 'bg-purple-50 text-purple-700',
  research: 'bg-blue-50 text-blue-700',
  institute: 'bg-gn-soft text-gn-deep-forest',
}

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}

const applyFilters = () => {
  router.get(
    '/news',
    {
      search: search.value || undefined,
      category: category.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch(category, applyFilters)
</script>

<template>
  <Head title="Berita & Perkembangan — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Informasi & Perkembangan Terkini
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          Berita Panas Bumi Indonesia
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Perkembangan regulasi, progres proyek pengembangan, inovasi teknologi, dan aktivitas
          GEONUSA Institute dalam membangun ekosistem panas bumi nasional.
        </p>
      </div>

      <!-- Featured Articles -->
      <div v-if="featured && featured.length > 0 && !filters.search && !filters.category" class="mb-10">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-4">Artikel Pilihan</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <GNCard v-for="feat in featured" :key="feat.id" hoverable>
            <div class="space-y-3">
              <div class="flex items-center gap-2">
                <span :class="['text-2xs font-semibold uppercase px-2 py-0.5 rounded', categoryColors[feat.category] || 'bg-gray-50 text-gray-600']">
                  {{ categoryLabels[feat.category] || feat.category }}
                </span>
                <span class="text-2xs text-gn-text-secondary">{{ formatDate(feat.published_at) }}</span>
              </div>
              <h3 class="text-lg font-bold text-gn-text leading-snug">
                <Link :href="'/news/' + feat.slug" class="hover:text-gn-deep-forest transition-colors">
                  {{ feat.title }}
                </Link>
              </h3>
              <p class="text-sm text-gn-text-secondary leading-relaxed line-clamp-3">
                {{ feat.summary }}
              </p>
              <Link :href="'/news/' + feat.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline inline-block">
                Baca Selengkapnya →
              </Link>
            </div>
          </GNCard>
        </div>
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari berita, topik, kata kunci..."
            class="w-full rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="category" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua Kategori</option>
          <option v-for="(count, cat) in categories" :key="cat" :value="cat">
            {{ categoryLabels[cat] || cat }} ({{ count }})
          </option>
        </select>
      </div>

      <!-- Articles List -->
      <div v-if="articles.data.length > 0" class="space-y-4">
        <GNCard v-for="article in articles.data" :key="article.id" hoverable>
          <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div class="flex-1 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span :class="['text-2xs font-semibold uppercase px-2 py-0.5 rounded', categoryColors[article.category] || 'bg-gray-50 text-gray-600']">
                  {{ categoryLabels[article.category] || article.category }}
                </span>
                <span class="text-2xs text-gn-text-secondary">{{ formatDate(article.published_at) }}</span>
                <span v-if="article.is_featured" class="text-2xs px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">
                  ★ Pilihan
                </span>
              </div>

              <h3 class="text-base font-bold text-gn-text leading-snug">
                <Link :href="'/news/' + article.slug" class="hover:text-gn-deep-forest transition-colors">
                  {{ article.title }}
                </Link>
              </h3>

              <p class="text-sm text-gn-text-secondary leading-relaxed line-clamp-2">
                {{ article.summary }}
              </p>

              <p v-if="article.author" class="text-2xs text-gn-text-secondary">
                Oleh: <strong>{{ article.author }}</strong>
              </p>
            </div>

            <div class="flex flex-col items-end justify-end shrink-0">
              <Link :href="'/news/' + article.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                Baca →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Belum Ada Berita"
        description="Belum ada artikel berita yang sesuai dengan kriteria pencarian Anda."
      />
    </div>
  </PublicLayout>
</template>

