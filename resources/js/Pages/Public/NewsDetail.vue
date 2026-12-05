<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  article: {
    id: number
    title: string
    slug: string
    category: string
    summary: string
    content: string
    author: string
    published_at: string
    source_url?: string
    is_featured: boolean
    data_source?: { name: string; url: string }
  }
  recentArticles: {
    id: number
    title: string
    slug: string
    category: string
    published_at: string
  }[]
}>()

const categoryLabels: Record<string, string> = {
  regulatory: 'Regulasi & Kebijakan',
  exploration: 'Eksplorasi & Pengembangan',
  event: 'Acara & Kegiatan',
  research: 'Riset & Inovasi',
  institute: 'Berita GEONUSA',
}

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>

<template>
  <Head :title="`${article.title} — Warta GEONUSA Institute`" />

  <PublicLayout>
    <div class="py-12 sm:py-16 bg-[#F9FBF6]">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-[#8A998E] mb-8 font-sans">
          <Link href="/news" class="hover:text-[#5C9A11] transition-colors font-medium">Warta</Link>
          <span>/</span>
          <span class="text-[#111C10] font-medium line-clamp-1">{{ article.title }}</span>
        </nav>

        <!-- Article Header -->
        <div class="mb-8">
          <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="text-[11px] font-semibold px-3 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B]">
              {{ categoryLabels[article.category] || article.category }}
            </span>
            <span v-if="article.is_featured" class="text-[11px] px-3 py-0.5 rounded-full bg-[#FEF6E0] text-[#855A04] font-semibold">
              ★ Warta Pilihan
            </span>
          </div>

          <h1 class="text-2xl sm:text-4xl font-semibold tracking-tight text-[#111C10] leading-[1.2]">
            {{ article.title }}
          </h1>

          <div class="flex flex-wrap items-center gap-4 mt-5 text-xs text-[#8A998E] font-mono">
            <span class="flex items-center gap-1.5">
              <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              {{ formatDate(article.published_at) }}
            </span>
            <span v-if="article.author" class="flex items-center gap-1.5">
              <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
              </svg>
              {{ article.author }}
            </span>
          </div>
        </div>

        <!-- Summary Editorial Lead -->
        <div class="rounded-[24px] bg-[#F4FCE3] p-5 sm:p-6 shadow-[0_6px_24px_rgba(20,38,8,0.03)] mb-8">
          <p class="text-sm sm:text-base text-[#111C10] font-medium leading-relaxed">
            {{ article.summary }}
          </p>
        </div>

        <!-- Content Card -->
        <div class="rounded-[28px] bg-white p-6 sm:p-8 shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8">
          <div class="text-sm sm:text-base text-[#5A6B58] leading-relaxed whitespace-pre-line font-sans">
            {{ article.content }}
          </div>
        </div>

        <!-- Source & Provenance -->
        <div v-if="article.source_url || article.data_source" class="mb-10">
          <div class="rounded-[24px] bg-white p-5 shadow-[0_4px_20px_rgba(20,38,8,0.03)]">
            <h3 class="text-xs font-mono font-bold text-[#8A998E] uppercase tracking-wider mb-2">Rujukan Sumber Informasi</h3>
            <div class="space-y-1 text-xs text-[#5A6B58]">
              <p v-if="article.data_source" class="font-medium text-[#111C10]">
                {{ article.data_source.name }}
              </p>
              <a
                v-if="article.source_url"
                :href="article.source_url"
                target="_blank"
                rel="noopener noreferrer"
                class="text-[#5C9A11] hover:text-[#3F6B0B] inline-flex items-center gap-1 font-medium transition-colors"
              >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                <span>{{ article.source_url }}</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Recent Articles -->
        <div v-if="recentArticles && recentArticles.length > 0" class="mb-10">
          <h2 class="text-xs font-mono font-bold text-[#8A998E] uppercase tracking-wider mb-4">Warta Terkait Lainnya</h2>
          <div class="space-y-3">
            <div
              v-for="recent in recentArticles"
              :key="recent.id"
              class="p-4 sm:p-5 rounded-[24px] bg-white shadow-[0_4px_20px_rgba(20,38,8,0.03)] hover:shadow-[0_10px_28px_rgba(130,184,46,0.1)] transition-all flex items-center justify-between group"
            >
              <div>
                <span class="text-[11px] font-mono uppercase text-[#5C9A11] font-semibold">
                  {{ categoryLabels[recent.category] || recent.category }}
                </span>
                <h3 class="text-sm sm:text-base font-bold text-[#111C10] mt-0.5 group-hover:text-[#5C9A11] transition-colors">
                  <Link :href="'/news/' + recent.slug">
                    {{ recent.title }}
                  </Link>
                </h3>
                <p class="text-xs text-[#8A998E] mt-1 font-mono">{{ formatDate(recent.published_at) }}</p>
              </div>
              <Link :href="'/news/' + recent.slug" class="px-4 py-2 rounded-full bg-[#F4FCE3] hover:bg-[#C9F330] text-[#142608] text-xs font-semibold transition-all shrink-0 ml-4">
                Baca &rarr;
              </Link>
            </div>
          </div>
        </div>

        <!-- Back Link -->
        <div class="pt-6 border-t border-[#EFF3EA]">
          <Link href="/news" class="text-xs sm:text-sm font-semibold text-[#5C9A11] hover:text-[#3F6B0B] inline-flex items-center gap-1.5 transition-colors">
            <span>&larr;</span>
            <span>Kembali ke Indeks Warta</span>
          </Link>
        </div>

      </div>
    </div>
  </PublicLayout>
</template>

