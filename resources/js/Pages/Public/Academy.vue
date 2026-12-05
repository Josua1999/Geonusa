<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  modules: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  stats: {
    total_modules: number
    total_minutes: number
    categories: Record<string, number>
    levels: Record<string, number>
  }
  filters: {
    search?: string
    category?: string
    level?: string
  }
}>()

const search = ref(props.filters.search || '')
const category = ref(props.filters.category || '')
const level = ref(props.filters.level || '')

const categoryLabels: Record<string, string> = {
  fundamentals: 'Dasar Geothermal',
  geology: 'Geologi',
  geophysics: 'Geofisika',
  geochemistry: 'Geokimia',
  drilling: 'Pengeboran',
  power_plant: 'Pembangkit Listrik',
}

const levelLabels: Record<string, string> = {
  beginner: 'Pemula',
  intermediate: 'Menengah',
  advanced: 'Lanjutan',
}

const levelColors: Record<string, string> = {
  beginner: 'bg-[#F4FCE3] text-[#3F6B0B]',
  intermediate: 'bg-[#FEF6E0] text-[#855A04]',
  advanced: 'bg-[#FEE2E2] text-[#991B1B]',
}

const applyFilters = () => {
  router.get(
    '/academy',
    {
      search: search.value || undefined,
      category: category.value || undefined,
      level: level.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([category, level], applyFilters)
</script>

<template>
  <Head title="Geothermal Academy — Kurikulum Panas Bumi Indonesia" />

  <PublicLayout>
    <div class="py-12 sm:py-16 bg-[#F9FBF6]">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-10 sm:mb-12">
          <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-xs font-semibold mb-3 font-sans uppercase tracking-wider">
            <span class="w-2 h-2 rounded-full bg-[#82B82E] animate-pulse"></span>
            Pusat Pembelajaran Panas Bumi
          </div>
          <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight text-[#111C10] leading-tight">
            Geothermal Academy
          </h1>
          <p class="text-sm sm:text-base text-[#5A6B58] mt-2 max-w-2xl leading-relaxed">
            Kurikulum terstruktur untuk memahami sistem panas bumi Indonesia — dari konsep dasar reservoir hingga teknologi pembangkit siklus biner — dengan studi kasus nyata dari lapangan WKP aktif.
          </p>
        </div>

        <!-- Stats Grid (Neue Montreal Standard) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
          <GNStatCard
            label="Total Modul"
            :value="stats.total_modules"
            unit="modul"
          />
          <GNStatCard
            label="Total Durasi"
            :value="stats.total_minutes"
            unit="menit"
            subtext="Estimasi waktu belajar"
          />
          <GNStatCard
            label="Kategori"
            :value="Object.keys(stats.categories).length"
            unit="bidang"
          />
          <GNStatCard
            label="Tingkat"
            :value="Object.keys(stats.levels).length"
            unit="level"
          />
        </div>

        <!-- Filters (Rounded Pills) -->
        <div class="p-3.5 sm:p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-10 flex flex-wrap items-center gap-3 text-xs">
          <div class="relative flex-1 min-w-[220px]">
            <input
              v-model="search"
              type="text"
              placeholder="Cari modul, topik, studi kasus..."
              class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
            />
            <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <select v-model="category" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Kategori</option>
            <option v-for="(count, cat) in stats.categories" :key="cat" :value="cat">
              {{ categoryLabels[cat] || cat }} ({{ count }})
            </option>
          </select>

          <select v-model="level" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Level</option>
            <option v-for="(count, lvl) in stats.levels" :key="lvl" :value="lvl">
              {{ levelLabels[lvl] || lvl }} ({{ count }})
            </option>
          </select>
        </div>

        <!-- Modules Grid -->
        <div v-if="modules.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div
            v-for="mod in modules.data"
            :key="mod.id"
            class="rounded-[28px] bg-white p-6 shadow-[0_6px_28px_rgba(20,38,8,0.04)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] transition-all duration-300 flex flex-col justify-between group"
          >
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-mono uppercase px-3 py-0.5 rounded-full bg-[#EFFAD2] text-[#3F6B0B] font-semibold">
                  {{ categoryLabels[mod.category] || mod.category }}
                </span>
                <span
                  :class="[
                    'text-[11px] px-3 py-0.5 rounded-full font-medium',
                    levelColors[mod.level] || 'bg-[#EFF3EA] text-[#5A6B58]'
                  ]"
                >
                  {{ levelLabels[mod.level] || mod.level }}
                </span>
              </div>

              <h3 class="text-lg font-bold text-[#111C10] leading-snug group-hover:text-[#5C9A11] transition-colors">
                <Link :href="'/academy/' + mod.slug">
                  {{ mod.title }}
                </Link>
              </h3>

              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed line-clamp-3">
                {{ mod.summary }}
              </p>

              <!-- Linked WKP Case Study -->
              <div v-if="mod.wkp" class="flex items-center gap-1.5 text-xs text-[#5A6B58]">
                <svg class="w-3.5 h-3.5 text-[#5C9A11] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Studi Kasus: <strong class="text-[#111C10] font-semibold">{{ mod.wkp.name }}</strong></span>
              </div>
            </div>

            <div class="flex items-center justify-between mt-5 pt-4 border-t border-[#EFF3EA]">
              <div class="flex items-center gap-3 text-xs text-[#8A998E] font-mono">
                <span class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  {{ mod.estimated_minutes }} mnt
                </span>
                <span class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                  #{{ mod.order_num }}
                </span>
              </div>

              <Link :href="'/academy/' + mod.slug" class="px-4 py-2 rounded-full bg-[#F4FCE3] hover:bg-[#C9F330] text-[#142608] text-xs font-semibold transition-all">
                Pelajari Modul &rarr;
              </Link>
            </div>
          </div>
        </div>

        <GNEmptyState
          v-else
          title="Belum Ada Modul Tersedia"
          description="Kurikulum Geothermal Academy sedang dalam tahap pengembangan berkala."
        />
      </div>
    </div>
  </PublicLayout>
</template>
