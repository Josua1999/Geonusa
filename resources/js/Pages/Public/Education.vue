<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'

const props = defineProps<{
  academyModules: any[]
  wkpsWithLearning: any[]
  selectedWkp: any
}>()

const activeLevel = ref(1)
const levelModules = computed(() => props.selectedWkp?.learning_modules || [])
const currentModule = computed(
  () => levelModules.value.find((m: any) => Number(m.level) === activeLevel.value) || levelModules.value[0] || null
)

const switchWkp = (slug: string) => {
  router.get('/edukasi', { wkp: slug }, { preserveScroll: true })
}

const technologies = [
  {
    name: 'Dry Steam',
    temp: '> 235°C (Uap Kering)',
    desc: 'Uap kering dari sumur produksi dialirkan langsung memutar turbin setelah pemisahan partikel mekanis (contoh: WKP Kamojang–Darajat).',
  },
  {
    name: 'Single & Double Flash',
    temp: '180°C – 320°C (Dominasi Air)',
    desc: 'Campuran fluida dua fasa dipisahkan di separator tekanan tinggi/menengah menjadi uap penggerak turbin dan brine yang diinjeksikan kembali (contoh: PLTP Lahendong–Tompaso).',
  },
  {
    name: 'Binary Cycle (ORC)',
    temp: '100°C – 180°C (Entalpi Rendah–Sedang)',
    desc: 'Panas fluida brine ditransfer lewat heat exchanger ke fluida kerja organik bertitik didih rendah dalam siklus tertutup (contoh: Binary Pilot 0,5 MW Lahendong).',
  },
]

const regulations = [
  {
    code: 'UU No. 21 Tahun 2014',
    title: 'Undang-Undang tentang Panas Bumi',
    summary: 'Mengatur klasifikasi pemanfaatan langsung vs tidak langsung, izin panas bumi (IPB), serta pemisahan pengusahaan panas bumi dari kegiatan pertambangan di kawasan hutan.',
  },
  {
    code: 'PP No. 28 Tahun 2016',
    title: 'Besaran dan Tata Cara Pemberian Bonus Produksi Panas Bumi',
    summary: 'Mengatur kewajiban pemegang IUP/IPB/Kuasa Pengusahaan untuk menyalurkan Bonus Produksi sebesar persentase pendapatan uap dan listrik kepada pemerintah daerah penghasil.',
  },
  {
    code: 'SNI 6009:2017',
    title: 'Klasifikasi Potensi Energi Panas Bumi di Indonesia',
    summary: 'Standar nasional pemisahan tingkat keyakinan geologi atas sumber daya (spekulatif, hipotetis) dan cadangan (mungkin, terduga, terbukti).',
  },
]
</script>

<template>
  <Head title="Edukasi Panas Bumi &amp; Regulasi — GEONUSA Institute" />

  <PublicLayout>
    <div class="bg-[#F9FBF6] pt-28 pb-20 px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto space-y-14">
        <header class="space-y-4 max-w-3xl">
          <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-xs font-bold uppercase tracking-wider">
            Pusat Pengetahuan GEONUSA
          </span>
          <h1 class="font-display text-3xl sm:text-5xl font-bold text-[#111C10] tracking-tight">
            Edukasi Teknologi, Geosains &amp; <span class="text-[#5C9A11]">Regulasi Panas Bumi</span>
          </h1>
          <p class="text-sm sm:text-base text-[#5A6B58] leading-relaxed">
            Halaman terpusat untuk mempelajari dasar teknologi pembangkitan PLTP, modul belajar 4 level berbasis studi kasus WKP nyata, dan kerangka regulasi panas bumi Indonesia.
          </p>
        </header>

        <section class="space-y-5">
          <h2 class="font-display text-2xl font-bold text-[#111C10]">Teknologi Pembangkitan Panas Bumi</h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div v-for="tech in technologies" :key="tech.name" class="bg-white rounded-[24px] p-6 shadow-[0_10px_28px_rgba(20,38,8,0.045)] space-y-3">
              <span class="text-xs font-mono font-semibold text-[#4D7C0F] bg-[#F4FCE3] px-2.5 py-1 rounded-full inline-block">
                {{ tech.temp }}
              </span>
              <h3 class="font-display text-lg font-bold text-[#111C10]">{{ tech.name }}</h3>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">{{ tech.desc }}</p>
            </div>
          </div>
        </section>

        <section v-if="selectedWkp && levelModules.length > 0" class="space-y-6">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
              <h2 class="font-display text-2xl font-bold text-[#111C10]">Modul Pembelajaran Empat Level</h2>
              <p class="text-xs sm:text-sm text-[#5A6B58] mt-1">Pilih wilayah kerja studi kasus untuk menelusuri penjelasan bertahap.</p>
            </div>
            <select
              :value="selectedWkp.slug"
              @change="switchWkp(($event.target as HTMLSelectElement).value)"
              class="rounded-xl border border-[#EFF3EA] bg-white px-4 py-2.5 text-xs sm:text-sm font-medium text-[#111C10]"
            >
              <option v-for="item in wkpsWithLearning" :key="item.id" :value="item.slug">
                {{ item.name }} ({{ item.province }})
              </option>
            </select>
          </div>

          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <button
              v-for="mod in levelModules"
              :key="mod.id"
              type="button"
              @click="activeLevel = Number(mod.level)"
              class="p-4 rounded-[22px] text-left transition-colors cursor-pointer"
              :class="activeLevel === Number(mod.level) ? 'bg-[#C9F330] text-[#142608] shadow-xs' : 'bg-white text-[#111C10] shadow-[0_6px_18px_rgba(20,38,8,0.04)] hover:bg-[#F4FCE3]'"
            >
              <span class="text-[11px] font-mono font-bold block opacity-80">LEVEL 0{{ mod.level }}</span>
              <span class="text-sm font-bold mt-1 block line-clamp-2">{{ mod.title }}</span>
            </button>
          </div>

          <div v-if="currentModule" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <h3 class="font-display text-xl sm:text-2xl font-bold text-[#111C10]">{{ currentModule.title }}</h3>
              <Link :href="`/wkp/${selectedWkp.slug}`" class="text-xs font-semibold text-[#5C9A11] hover:underline">
                Lihat Profil Intelijen {{ selectedWkp.name }} &rarr;
              </Link>
            </div>
            <p class="text-sm text-[#111C10] leading-relaxed">{{ currentModule.simple_explanation }}</p>
            <div v-if="currentModule.deep_explanation" class="pt-4 border-t border-[#EFF3EA]">
              <span class="text-xs font-bold uppercase text-[#5C9A11] block mb-1">Pendalaman Saintifik</span>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">{{ currentModule.deep_explanation }}</p>
            </div>
            <div v-if="currentModule.territory_context" class="p-4 rounded-2xl bg-[#F4FCE3] text-xs text-[#4D7C0F]">
              <strong>Konteks Lapangan:</strong> {{ currentModule.territory_context }}
            </div>
          </div>
        </section>

        <section class="space-y-5">
          <h2 class="font-display text-2xl font-bold text-[#111C10]">Repositori Regulasi Umum Panas Bumi RI</h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div v-for="reg in regulations" :key="reg.code" class="bg-white rounded-[24px] p-6 shadow-[0_10px_28px_rgba(20,38,8,0.045)] space-y-2.5">
              <span class="font-mono text-xs font-bold text-[#5C9A11]">{{ reg.code }}</span>
              <h3 class="font-display text-base font-bold text-[#111C10]">{{ reg.title }}</h3>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">{{ reg.summary }}</p>
            </div>
          </div>
        </section>

        <section v-if="academyModules.length > 0" class="space-y-5">
          <h2 class="font-display text-2xl font-bold text-[#111C10]">Silabus Akademi GEONUSA</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div v-for="mod in academyModules" :key="mod.id" class="bg-white rounded-[24px] p-6 shadow-[0_10px_28px_rgba(20,38,8,0.045)] space-y-2">
              <span class="text-[11px] font-mono uppercase text-[#5C9A11]">{{ mod.level }} &middot; {{ mod.estimated_minutes }} menit</span>
              <h3 class="font-display text-base font-bold text-[#111C10]">{{ mod.title }}</h3>
              <p class="text-xs text-[#5A6B58] leading-relaxed">{{ mod.summary }}</p>
            </div>
          </div>
        </section>
      </div>
    </div>
  </PublicLayout>
</template>
