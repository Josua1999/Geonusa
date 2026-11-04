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
  <Head :title="`${article.title} — Berita GEONUSA`" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-6">
        <Link href="/news" class="hover:text-gn-deep-forest">Berita</Link>
        <span>/</span>
        <span class="text-gn-text font-medium line-clamp-1">{{ article.title }}</span>
      </nav>

      <!-- Article Header -->
      <div class="mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-3">
          <span class="text-2xs font-semibold uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest">
            {{ categoryLabels[article.category] || article.category }}
          </span>
          <span v-if="article.is_featured" class="text-2xs px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">
            ★ Artikel Pilihan
          </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-gn-text leading-tight">
          {{ article.title }}
        </h1>

        <div class="flex flex-wrap items-center gap-4 mt-4 text-xs text-gn-text-secondary">
          <span class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            {{ formatDate(article.published_at) }}
          </span>
          <span v-if="article.author" class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            {{ article.author }}
          </span>
        </div>
      </div>

      <!-- Summary -->
      <div class="bg-gn-soft border-l-4 border-gn-deep-forest px-4 py-3 rounded-r-lg mb-6">
        <p class="text-sm text-gn-text font-medium leading-relaxed">
          {{ article.summary }}
        </p>
      </div>

      <!-- Content -->
      <GNCard class="mb-8">
        <div class="text-sm text-gn-text leading-relaxed whitespace-pre-line">
          {{ article.content }}
        </div>
      </GNCard>

      <!-- Source & Provenance -->
      <div v-if="article.source_url || article.data_source" class="mb-8">
        <GNCard>
          <h3 class="text-2xs font-bold text-gn-text uppercase tracking-wider mb-2">Sumber Informasi</h3>
          <div class="space-y-1 text-xs text-gn-text-secondary">
            <p v-if="article.data_source">
              {{ article.data_source.name }}
            </p>
            <a
              v-if="article.source_url"
              :href="article.source_url"
              target="_blank"
              rel="noopener noreferrer"
              class="text-gn-deep-forest hover:underline inline-flex items-center gap-1"
            >
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
              </svg>
              {{ article.source_url }}
            </a>
          </div>
        </GNCard>
      </div>

      <!-- Recent Articles -->
      <div v-if="recentArticles && recentArticles.length > 0" class="mb-8">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-4">Berita Lainnya</h2>
        <div class="space-y-3">
          <GNCard v-for="recent in recentArticles" :key="recent.id" hoverable>
            <div class="flex items-center justify-between">
              <div>
                <span class="text-2xs font-mono uppercase text-gn-text-secondary">
                  {{ categoryLabels[recent.category] || recent.category }}
                </span>
                <h3 class="text-sm font-bold text-gn-text mt-0.5">
                  <Link :href="'/news/' + recent.slug" class="hover:text-gn-deep-forest">
                    {{ recent.title }}
                  </Link>
                </h3>
                <p class="text-2xs text-gn-text-secondary mt-0.5">{{ formatDate(recent.published_at) }}</p>
              </div>
              <Link :href="'/news/' + recent.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline shrink-0 ml-4">
                Baca →
              </Link>
            </div>
          </GNCard>
        </div>
      </div>

      <!-- Back Link -->
      <div class="pt-4 border-t border-gn-border">
        <Link href="/news" class="text-sm font-semibold text-gn-deep-forest hover:underline">
          ← Kembali ke Daftar Berita
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

