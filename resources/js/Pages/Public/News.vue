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
  regulatory: 'bg-[#EFF3EA] text-[#4A5E56]',
  exploration: 'bg-[#F4FCE3] text-[#3F6B0B]',
  event: 'bg-[#FAFDF7] text-[#5A6B58]',
  research: 'bg-[#EFFAD2] text-[#4D7C0F]',
  institute: 'bg-[#C9F330]/40 text-[#142608]',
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
  <Head title="Berita & Perkembangan — GEONUSA Institute" />

  <PublicLayout>
    <div class="py-12 sm:py-16 bg-[#F9FBF6]">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-10 sm:mb-12">
          <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-xs font-semibold mb-3 font-mono uppercase tracking-wider">
            <span class="w-2 h-2 rounded-full bg-[#82B82E] animate-pulse"></span>
            Informasi &amp; Perkembangan Terkini
          </div>
          <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight text-[#111C10] leading-tight">
            Warta Panas Bumi Indonesia
          </h1>
          <p class="text-sm sm:text-base text-[#5A6B58] mt-2 max-w-2xl leading-relaxed">
            Perkembangan regulasi nasional, progres lapangan eksplorasi, inovasi teknologi pembangkitan, dan kajian independen GEONUSA Institute.
          </p>
        </div>

        <!-- Filters (Rounded Pills) -->
        <div class="p-3.5 sm:p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-10 flex flex-wrap items-center gap-3 text-xs">
          <div class="relative flex-1 min-w-[220px]">
            <input
              v-model="search"
              type="text"
              placeholder="Cari warta, topik, kata kunci..."
              class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
            />
            <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <select v-model="category" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Kategori</option>
            <option v-for="(count, cat) in categories" :key="cat" :value="cat">
              {{ categoryLabels[cat] || cat }} ({{ count }})
            </option>
          </select>
        </div>

        <!-- Featured Articles Grid -->
        <div v-if="featured && featured.length > 0 && !filters.search && !filters.category" class="mb-12">
          <h2 class="text-xs font-mono font-bold text-[#8A998E] uppercase tracking-wider mb-4">Artikel Pilihan Redaksi</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div
              v-for="feat in featured"
              :key="feat.id"
              class="rounded-[28px] bg-white p-6 shadow-[0_6px_28px_rgba(20,38,8,0.04)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] transition-all duration-300 flex flex-col justify-between group"
            >
              <div class="space-y-3">
                <div class="flex items-center gap-2 flex-wrap">
                  <span :class="['text-[11px] font-semibold px-3 py-0.5 rounded-full', categoryColors[feat.category] || 'bg-[#EFF3EA] text-[#5A6B58]']">
                    {{ categoryLabels[feat.category] || feat.category }}
                  </span>
                  <span class="text-xs text-[#8A998E] font-mono">{{ formatDate(feat.published_at) }}</span>
                </div>
                <h3 class="text-lg sm:text-xl font-bold text-[#111C10] leading-snug group-hover:text-[#5C9A11] transition-colors">
                  <Link :href="'/news/' + feat.slug">
                    {{ feat.title }}
                  </Link>
                </h3>
                <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed line-clamp-3">
                  {{ feat.summary }}
                </p>
              </div>

              <div class="pt-5 mt-4 border-t border-[#EFF3EA] flex items-center justify-between">
                <span class="text-xs font-medium text-[#5A6B58]">{{ feat.author || 'Tim Redaksi GEONUSA' }}</span>
                <Link :href="'/news/' + feat.slug" class="text-xs font-semibold text-[#5C9A11] hover:text-[#3F6B0B] inline-flex items-center gap-1 group-hover:translate-x-0.5 transition-transform">
                  <span>Baca Selengkapnya</span>
                  <span>&rarr;</span>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Articles List -->
        <div v-if="articles.data.length > 0" class="space-y-4">
          <div
            v-for="article in articles.data"
            :key="article.id"
            class="rounded-[24px] bg-white p-5 sm:p-6 shadow-[0_6px_28px_rgba(20,38,8,0.04)] hover:shadow-[0_12px_32px_rgba(130,184,46,0.1)] transition-all duration-300 flex flex-col md:flex-row md:items-start justify-between gap-4 group"
          >
            <div class="flex-1 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span :class="['text-[11px] font-semibold px-3 py-0.5 rounded-full', categoryColors[article.category] || 'bg-[#EFF3EA] text-[#5A6B58]']">
                  {{ categoryLabels[article.category] || article.category }}
                </span>
                <span class="text-xs text-[#8A998E] font-mono">{{ formatDate(article.published_at) }}</span>
                <span v-if="article.is_featured" class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#FEF6E0] text-[#855A04] font-semibold">
                  ★ Pilihan
                </span>
              </div>

              <h3 class="text-base sm:text-lg font-bold text-[#111C10] leading-snug group-hover:text-[#5C9A11] transition-colors">
                <Link :href="'/news/' + article.slug">
                  {{ article.title }}
                </Link>
              </h3>

              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed line-clamp-2">
                {{ article.summary }}
              </p>

              <p v-if="article.author" class="text-xs text-[#8A998E]">
                Oleh: <strong class="text-[#5A6B58] font-medium">{{ article.author }}</strong>
              </p>
            </div>

            <div class="flex flex-col items-end justify-end shrink-0 pt-2 md:pt-0">
              <Link :href="'/news/' + article.slug" class="px-4 py-2 rounded-full bg-[#F4FCE3] hover:bg-[#C9F330] text-[#142608] text-xs font-semibold transition-all">
                Baca Warta &rarr;
              </Link>
            </div>
          </div>
        </div>

        <GNEmptyState
          v-else
          title="Belum Ada Berita"
          description="Belum ada artikel warta yang sesuai dengan kriteria pencarian Anda."
        />

      </div>
    </div>
  </PublicLayout>
</template>

