<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'

const activeGeonusaCardIdx = ref(0)
const hoveredGeonusaCardIdx = ref<number | null>(null)
const displayGeonusaCardIdx = computed(() => hoveredGeonusaCardIdx.value ?? activeGeonusaCardIdx.value)

const geonusaCards = [
  {
    title: 'Education',
    desc: 'Meningkatkan literasi panas bumi serta mengembangkan kapasitas dan kompetensi sumber daya manusia melalui edukasi dan program pembelajaran.',
    image: '/images/tentang/pilar-pendidikan-portrait.jpg',
  },
  {
    title: 'Knowledge',
    desc: 'Mengembangkan pusat informasi dan pengetahuan panas bumi melalui Geothermal Atlas, pemetaan potensi, serta basis data Wilayah Kerja Panas Bumi (WKP).',
    image: '/images/tentang/pilar-dokumentasi-portrait.jpg',
  },
  {
    title: 'Advocacy',
    desc: 'Mendorong tata kelola panas bumi yang berkelanjutan melalui kajian strategis, rekomendasi kebijakan, dan advokasi untuk memperkuat kedaulatan serta keadilan energi nasional.',
    image: '/images/tentang/pilar-advokasi-portrait.jpg',
  },
  {
    title: 'Multi-Stakeholder Collaboration',
    desc: 'Membangun sinergi dan kemitraan strategis antara berbagai pemangku kepentingan untuk mempercepat pengembangan panas bumi dan memperluas manfaatnya bagi masyarakat.',
    image: '/images/tentang/pilar-kolaborasi-portrait.jpg',
  },
] as const

const corePillars = [
  {
    num: '01',
    title: 'Harmonisasi Regulasi & Kebijakan',
    subtitle: 'Peta Jalan & Kepastian Investasi',
    desc: 'Menyusun naskah akademis dan rekomendasi kebijakan untuk menyederhanakan perizinan lintas kementerian, skema tarif berkeadilan, serta mitigasi risiko eksplorasi awal guna mendorong kepastian investasi hijau.',
    image: '/images/tentang/geonusa-kebijakan-portrait.jpg',
  },
  {
    num: '02',
    title: 'Komputasi Hijau & Pemanfaatan Termal',
    subtitle: 'Hilirisasi Energi & Dekarbonisasi',
    desc: 'Mendorong pemanfaatan energi panas bumi di luar listrik konvensional—mulai dari sentra data center berdaya termal bersih, pendinginan industri ramah iklim, hingga aplikasi langsung untuk pengeringan komoditas pertanian lokal.',
    image: '/images/tentang/geonusa-digital-portrait.jpg',
  },
  {
    num: '03',
    title: 'Kemitraan Tapak & Kelestarian Ekologis',
    subtitle: 'Pemberdayaan Masyarakat Sekitar',
    desc: 'Membangun jembatan komunikasi partisipatif bersama warga lingkar geothermal, memastikan pelestarian zona resapan mata air pegunungan, serta pendampingan ekonomi desa berbasis nilai tambah geotermal.',
    image: '/images/tentang/geonusa-masyarakat-portrait.jpg',
  },
  {
    num: '04',
    title: 'Kaderisasi Geosains & Riset Terapan',
    subtitle: 'Regenerasi Ahli Kebumian Nusantara',
    desc: 'Menyelenggarakan lokakarya reservoar vulkanik, ekspedisi singkapan batuan lapangan untuk peneliti muda, serta fasilitasi riset universitas guna melahirkan generasi pakar geosains energi terbarukan Indonesia.',
    image: '/images/tentang/pilar-eksplorasi-portrait.jpg',
  },
]

const activePillarIdx = ref(0)
const activePillar = computed(() => corePillars[activePillarIdx.value] || corePillars[0])

const governancePrinciples = [
  {
    num: '01',
    badge: 'Rujukan Otoritatif',
    title: 'Verifikasi Sumber Primer',
    desc: 'Setiap informasi geologis, wilayah konsesi, dan kajian analitis wajib divalidasi silang terhadap dokumen primer yang sah, publikasi ilmiah terkaji (peer-reviewed), serta data resmi instansi berwenang tanpa rekaan spekulatif.',
  },
  {
    num: '02',
    badge: 'Bebas Intervensi',
    title: 'Objektivitas & Bebas Konflik Kepentingan',
    desc: 'Menjaga kemurnian telaah dari tekanan komersial vendor maupun kepentingan politis sesaat, memastikan seluruh analisis teknis, dampak lingkungan, dan rekomendasi publik disajikan secara jujur dan berimbang.',
  },
  {
    num: '03',
    badge: 'Akses Sains Terbuka',
    title: 'Transparansi Metodologi Publik',
    desc: 'Seluruh alur pemrosesan data, parameter pemodelan, dan batasan analitis dipaparkan secara terbuka agar dapat ditelaah, direplikasi, dan dikembangkan lebih lanjut oleh komunitas periset energi nusantara.',
  },
]

const selectedTeamMember = ref<typeof teamMembers[number] | null>(null)
const teamScrollRef = ref<HTMLElement | null>(null)

const activeTeamIndex = computed(() => {
  if (!selectedTeamMember.value) return -1
  return teamMembers.findIndex((m) => m.id === selectedTeamMember.value?.id)
})

const selectAdjacentTeamMember = (step: -1 | 1) => {
  if (activeTeamIndex.value === -1) return
  const nextIndex = (activeTeamIndex.value + step + teamMembers.length) % teamMembers.length
  selectedTeamMember.value = teamMembers[nextIndex]
}

const handleModalKeydown = (event: KeyboardEvent) => {
  if (!selectedTeamMember.value) return
  if (event.key === 'Escape') {
    selectedTeamMember.value = null
  } else if (event.key === 'ArrowLeft') {
    selectAdjacentTeamMember(-1)
  } else if (event.key === 'ArrowRight') {
    selectAdjacentTeamMember(1)
  }
}

watch(selectedTeamMember, (val) => {
  if (typeof document !== 'undefined') {
    document.body.style.overflow = val ? 'hidden' : ''
  }
})

onMounted(() => {
  window.addEventListener('keydown', handleModalKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleModalKeydown)
  if (typeof document !== 'undefined') {
    document.body.style.overflow = ''
  }
})

const scrollTeam = (direction: 'left' | 'right') => {
  if (!teamScrollRef.value) return
  const scrollAmount = 300
  teamScrollRef.value.scrollBy({
    left: direction === 'left' ? -scrollAmount : scrollAmount,
    behavior: 'smooth',
  })
}

const teamMembers = [
  {
    id: 1,
    shortName: 'Josua Sondakh',
    fullName: 'Josua Sondakh',
    role: 'Ketua Umum Geonusa',
    institution: 'Latar Belakang · Geosains & Kepemimpinan Ekosistem',
    image: '/images/tentang/team-josua-sondakh.jpg',
    bio: [
      'Berlatar belakang pendidikan dan keterlibatan aktif di bidang geosains serta kajian transisi energi bersih, dengan perhatian mendalam terhadap potensi panas bumi sebagai pilar ketahanan energi Indonesia.',
      'Memiliki rekam jejak membangun ruang inisiatif kolektif lintas disiplin—menjembatani akademisi kebumian, penggerak ekosistem muda, dan pemangku kepentingan agar diskursus energi bersih berpijak pada sains yang terverifikasi.',
    ],
    expertise: ['Geosains & Energi', 'Kepemimpinan Organisasi', 'Ekosistem Kolaborasi'],
  },
  {
    id: 2,
    shortName: 'Erwin Damanik',
    fullName: 'Erwin Damanik',
    role: 'Direktur Eksekutif',
    institution: 'Latar Belakang · Manajemen & Tata Kelola Institusi',
    image: '/images/tentang/team-erwin-damanik.jpg',
    bio: [
      'Berpengalaman dalam tata kelola kelembagaan, perencanaan strategis, serta penguatan sistem organisasi lintas unit di sektor pengelolaan sumber daya dan pembangunan berkelanjutan.',
      'Rekam jejaknya terbentuk melalui pengelolaan inisiatif multi-pemangku kepentingan yang menekankan akuntabilitas, kesiapan struktur kelembagaan, dan kesinambungan organisasi dalam menjawab agenda jangka panjang sektor energi bersih.',
    ],
    expertise: ['Tata Kelola Organisasi', 'Manajemen Strategis', 'Pengembangan Institusi'],
  },
  {
    id: 3,
    shortName: 'Dede Indraswara',
    fullName: 'Dede Indraswara',
    role: 'Direktur Komunikasi dan Publikasi',
    institution: 'Latar Belakang · Komunikasi & Media Publikasi',
    image: '/images/tentang/team-dede-indraswara.jpg',
    bio: [
      'Memiliki latar belakang di bidang ilmu komunikasi, penulisan editorial, dan pengembangan media publikasi edukatif yang berfokus pada isu lingkungan, sains kebumian, dan transisi energi.',
      'Sepanjang rekam jejaknya, ia menekuni komunikasi sains dan perumusan narasi publik—mengolah konsep teknis panas bumi yang kompleks menjadi karya informasi yang jernih, visual, dan mudah dipahami masyarakat luas.',
    ],
    expertise: ['Ilmu Komunikasi', 'Komunikasi Sains', 'Media & Editorial'],
  },
  {
    id: 4,
    shortName: 'Tubagus Rafli',
    fullName: 'Tubagus Rafli',
    role: 'Direktur Program dan Kemitraan',
    institution: 'Latar Belakang · Relasi Komunitas & Kemitraan',
    image: '/images/tentang/team-tubagus-rafli.jpg',
    bio: [
      'Berlatar belakang aktivitas organisasi kemasyarakatan, koordinasi inisiatif lapangan, serta pembangunan jejaring relasi antara lingkungan kampus, komunitas daerah, dan mitra sektor energi.',
      'Pengalamannya berakar pada pendekatan dialog partisipatif bersama masyarakat di tingkat tapak, dengan perhatian kuat terhadap pemerataan manfaat sosial serta keterbukaan ruang kolaborasi di wilayah pengembangan energi bersih.',
    ],
    expertise: ['Pengembangan Komunitas', 'Relasi Multipihak', 'Inisiatif Lapangan'],
  },
  {
    id: 5,
    shortName: 'Daffa Izaohar',
    fullName: 'Daffa Indraprawira Izaohar',
    role: 'Direktur Riset dan Kebijakan',
    institution: 'Latar Belakang · Kebijakan Energi & Regulasi',
    image: '/images/tentang/team-daffa-izaohar.jpg',
    bio: [
      'Menekuni latar belakang keilmuan di bidang kebijakan publik, regulasi sumber daya energi, serta tata kelola sektor kelistrikan nasional dalam konteks agenda dekarbonisasi.',
      'Terbiasa bekerja dengan metodologi riset berbasis data, telaah literatur regulasi, dan analisis kebijakan lintas sektor untuk menyusun argumen yang objektif dan terukur bagi penguatan arah transisi energi nasional.',
    ],
    expertise: ['Kebijakan Energi', 'Analisis Regulasi', 'Metodologi Riset'],
  },
]
</script>

<template>
  <PublicLayout>
    <Head title="Tentang GEONUSA Institute — Mendekatkan Potensi pada Pemiliknya." />

    <!-- =======================================================================
         SECTION 1: HERO SECTION (Full 100dvh Geothermal Caldera Panorama)
         ======================================================================= -->
    <section class="relative h-[100dvh] w-full flex flex-col justify-between overflow-hidden bg-[#0A261E] text-white select-none">
      <!-- Layer 0: Panoramic Indonesian Geothermal Caldera Landscape Background -->
      <div class="absolute inset-0 z-0">
        <img
          src="/images/about-hero-geothermal.jpg"
          alt="Lanskap Kaldera dan Lembah Panas Bumi Nusantara"
          class="w-full h-full object-cover object-bottom"
        />
      </div>

      <!-- Top Spacer / Floating Navbar Clearance -->
      <div class="pt-24 sm:pt-28"></div>

      <!-- Layer 1: Massive White Wordmark (Interactive Lime Hover on Each Letter) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-center my-auto py-2 -translate-y-1 sm:-translate-y-2 md:-translate-y-3 pointer-events-none">
        <h1 class="font-hero-wordmark text-[20vw] sm:text-[19vw] lg:text-[18vw] xl:text-[260px] font-bold text-white tracking-[-0.05em] leading-[0.88] select-none text-center drop-shadow-[0_4px_30px_rgba(0,0,0,0.22)]">
          <span
            v-for="(char, idx) in 'Geonusa'.split('')"
            :key="idx"
            class="inline-block pointer-events-auto transition-colors duration-200 ease-out cursor-pointer hover:text-[#C9F330]"
          >{{ char }}</span>
        </h1>
      </div>

      <!-- Bottom Spacer -->
      <div class="relative z-10 pb-12 sm:pb-16 pointer-events-none"></div>

      <!-- Layer 2: Foreground Landscape Depth Cutout (Organic Ridge Silhouette Layered OVER Wordmark) -->
      <div class="absolute inset-0 z-[15] pointer-events-none">
        <img
          src="/images/about-hero-foreground.png"
          alt=""
          aria-hidden="true"
          class="w-full h-full object-cover object-bottom"
        />
      </div>

      <!-- Subtle Feathered Transition to Pure White Section 2 -->
      <div class="absolute inset-x-0 bottom-0 z-20 pointer-events-none overflow-hidden h-14 sm:h-16 md:h-20">
        <div
          class="absolute inset-0"
          style="backdrop-filter: blur(8px) saturate(130%); -webkit-backdrop-filter: blur(8px) saturate(130%); mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%);"
        ></div>
        <div
          class="absolute inset-0"
          style="background: linear-gradient(to bottom, transparent 0%, transparent 45%, rgba(255,255,255,0.45) 75%, #FFFFFF 100%);"
        ></div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 2: EDITORIAL STATEMENT + 4 PILAR UTAMA (Unified Clean Canvas)
         ======================================================================= -->
    <section class="py-20 sm:py-24 lg:py-28 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
          <!-- Left Minimal Geonusa Eyebrow + Editorial Motto -->
          <div class="lg:col-span-4 pt-2 space-y-5">
            <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#5C9A11] uppercase tracking-wider">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              <span>Tentang GEONUSA Institute</span>
            </div>

            <p class="font-display text-sm sm:text-[15px] italic font-medium text-[#142608] leading-snug border-l-2 border-[#82B82E] pl-3.5 max-w-[250px]">
              &ldquo;Mendekatkan Potensi pada Pemiliknya.&rdquo;
            </p>
          </div>

          <!-- Right Editorial Statement + Clean Sub-Narrative -->
          <div class="lg:col-span-8">
            <h2 class="font-display text-[26px] sm:text-[34px] lg:text-[40px] font-medium text-[#111C10] tracking-[-0.025em] leading-[1.24]">
              Geonusa Institute adalah lembaga independen yang berfokus pada pengembangan ekosistem panas bumi Indonesia
              <span class="text-[#5C9A11]">melalui pendidikan, pengelolaan pengetahuan, dan advokasi kebijakan multipihak.</span>
            </h2>

            <p class="mt-6 sm:mt-8 text-xs sm:text-[15px] text-[#5A6B58] leading-[1.75] max-w-2xl">
              Menghubungkan masyarakat, pengetahuan, dan masa depan energi bersih Nusantara&mdash;mempertemukan riset geosains, keterbukaan informasi, akademisi, serta pemangku kepentingan agar kekayaan panas bumi Indonesia dipahami utuh dan memberi manfaat nyata bagi negara serta generasi mendatang.
            </p>
          </div>
        </div>

        <!-- 4 Full-Bleed Portrait Pillar Cards (Exact Beranda Design · Hover Reveals Description) -->
        <div
          class="mt-14 sm:mt-16 lg:mt-20 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch"
          @mouseleave="hoveredGeonusaCardIdx = null"
        >
          <button
            v-for="(card, idx) in geonusaCards"
            :key="card.title"
            type="button"
            :aria-expanded="displayGeonusaCardIdx === idx"
            class="group relative overflow-hidden rounded-[28px] bg-[#142608] min-h-[380px] sm:min-h-[410px] lg:h-[430px] p-6 flex flex-col justify-end text-left transition-all duration-500 ease-out cursor-pointer"
            :class="displayGeonusaCardIdx === idx
              ? 'shadow-[0_22px_52px_rgba(20,38,8,0.18),0_4px_14px_rgba(20,38,8,0.06)]'
              : 'shadow-[0_12px_34px_rgba(20,38,8,0.10),0_2px_8px_rgba(20,38,8,0.04)] hover:shadow-[0_20px_46px_rgba(20,38,8,0.15)]'"
            @mouseenter="hoveredGeonusaCardIdx = idx"
            @focus="activeGeonusaCardIdx = idx"
            @click="activeGeonusaCardIdx = idx"
          >
            <img
              :src="card.image"
              :alt="card.title"
              class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-700 ease-out group-hover:scale-105"
            />

            <div
              class="pointer-events-none absolute inset-x-0 bottom-0 h-44 bg-gradient-to-t from-[#0A1408]/88 via-[#0A1408]/45 to-transparent transition-opacity duration-500"
              :class="displayGeonusaCardIdx === idx ? 'opacity-0' : 'opacity-0 lg:opacity-100'"
            ></div>

            <div
              class="pointer-events-none absolute inset-x-0 bottom-0 h-[85%] bg-gradient-to-t from-[#0A1408]/95 via-[#0A1408]/76 to-transparent transition-opacity duration-500"
              :class="displayGeonusaCardIdx === idx ? 'opacity-100' : 'opacity-100 lg:opacity-0'"
            ></div>

            <div class="relative z-10 w-full mt-auto pt-6">
              <h3 class="font-display text-[20px] sm:text-[21px] font-medium text-white tracking-tight leading-[1.2] drop-shadow-[0_1px_6px_rgba(0,0,0,0.28)]">
                {{ card.title }}
              </h3>

              <div
                class="grid transition-[grid-template-rows] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                :class="displayGeonusaCardIdx === idx
                  ? 'grid-rows-[1fr]'
                  : 'grid-rows-[1fr] lg:grid-rows-[0fr]'"
              >
                <div class="overflow-hidden">
                  <div class="my-3 h-px w-full bg-white/25"></div>
                  <p
                    class="text-[13.5px] leading-[1.6] text-white/90 transition-opacity duration-200"
                    :class="displayGeonusaCardIdx === idx ? 'opacity-100' : 'opacity-100 lg:opacity-0'"
                  >
                    {{ card.desc }}
                  </p>
                </div>
              </div>
            </div>
          </button>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 3: MANDAT AKSI & KAJIAN LAPANGAN (Interactive Editorial Showcase)
         ======================================================================= -->
    <section class="py-20 sm:py-24 lg:py-28 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
          <!-- Left: Header + Interactive Selector List -->
          <div class="lg:col-span-6 space-y-8">
            <div class="space-y-3">
              <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#5C9A11] uppercase tracking-wider">
                <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                <span>Inisiatif Strategis &amp; Lapangan</span>
              </div>
              <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
                Arah Gerakan &amp;
                <span class="text-[#5C9A11]">Aksi Nyata.</span>
              </h2>
              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-lg">
                Empat domain aksi nyata GEONUSA Institute dalam meretas hambatan regulasi, percepatan hilirisasi energi bersih, dan perlindungan ekologis berbasis tapak.
              </p>
            </div>

            <div class="space-y-3">
              <button
                v-for="(pillar, idx) in corePillars"
                :key="pillar.num"
                type="button"
                class="w-full text-left rounded-[22px] p-5 sm:p-6 transition-all duration-300 cursor-pointer"
                :class="activePillarIdx === idx
                  ? 'bg-white shadow-[0_14px_36px_rgba(20,38,8,0.08)]'
                  : 'bg-transparent hover:bg-white/60'"
                @mouseenter="activePillarIdx = idx"
                @focus="activePillarIdx = idx"
                @click="activePillarIdx = idx"
              >
                <div class="flex items-start justify-between gap-4">
                  <div class="flex items-baseline gap-4">
                    <span
                      class="font-mono text-xs font-bold transition-colors"
                      :class="activePillarIdx === idx ? 'text-[#5C9A11]' : 'text-[#8A998E]'"
                    >
                      {{ pillar.num }}
                    </span>
                    <div>
                      <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                        <h3 class="font-display text-lg sm:text-xl font-semibold text-[#111C10] tracking-tight">
                          {{ pillar.title }}
                        </h3>
                        <span
                          class="text-xs font-medium transition-colors"
                          :class="activePillarIdx === idx ? 'text-[#5C9A11]' : 'text-[#7A8C77]'"
                        >
                          &middot; {{ pillar.subtitle }}
                        </span>
                      </div>

                      <div
                        class="grid transition-[grid-template-rows] duration-300 ease-out"
                        :class="activePillarIdx === idx ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                      >
                        <div class="overflow-hidden">
                          <p class="pt-2.5 text-xs sm:text-[13.5px] text-[#5A6B58] leading-relaxed">
                            {{ pillar.desc }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <span
                    class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 transition-all duration-300"
                    :class="activePillarIdx === idx
                      ? 'bg-[#C9F330] text-[#142608] rotate-0'
                      : 'bg-[#EFF5E9] text-[#5A6B58]'"
                  >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <path d="M5 3l6 5-6 5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </span>
                </div>
              </button>
            </div>
          </div>

          <!-- Right: Live Crossfading Portrait Showcase (Matched 3:4 Portrait Asset Ratio) -->
          <div class="lg:col-span-6 flex justify-center lg:justify-end">
            <div class="relative w-full max-w-[500px] aspect-[4/5] rounded-[30px] overflow-hidden bg-[#142608] shadow-[0_24px_60px_rgba(20,38,8,0.14)]">
              <Transition
                mode="out-in"
                enter-active-class="transition-opacity duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
              >
                <img
                  :key="activePillar.image"
                  :src="activePillar.image"
                  :alt="activePillar.title + ' — ' + activePillar.subtitle"
                  class="w-full h-full object-cover object-center"
                />
              </Transition>

              <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0A1408]/90 via-transparent to-transparent"></div>

              <div class="absolute bottom-5 left-5 right-5 sm:bottom-6 sm:left-6 sm:right-6 rounded-2xl bg-white/12 backdrop-blur-md border border-white/20 p-4 sm:p-5 text-white">
                <div class="flex items-center justify-between gap-2 mb-1">
                  <span class="text-[11px] font-semibold text-[#C9F330] uppercase tracking-wider">
                    Fokus {{ activePillar.num }} &middot; {{ activePillar.title }}
                  </span>
                  <span class="text-[11px] text-white/75 font-mono">
                    {{ activePillarIdx + 1 }} / {{ corePillars.length }}
                  </span>
                </div>
                <p class="font-display text-sm sm:text-base font-medium leading-snug text-white">
                  {{ activePillar.subtitle }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 4: TATA KELOLA & STANDAR DATA (Swiss Architectural Rows)
         ======================================================================= -->
    <section class="py-20 sm:py-24 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
          <!-- Sticky Left Editorial Header -->
          <div class="lg:col-span-4 space-y-3 lg:sticky lg:top-28">
            <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#5C9A11] uppercase tracking-wider">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              <span>Kode Etik &amp; Kredibilitas</span>
            </div>
            <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
              Prinsip Integritas
              <span class="text-[#5C9A11]">Informasi GEONUSA.</span>
            </h2>
            <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">
              Protokol tata kelola riset dan kurasi data yang menjamin kejernihan, netralitas, serta keterpercayaan setiap kajian institusi.
            </p>
          </div>

          <!-- Right Clean Architectural Rows -->
          <div class="lg:col-span-8 divide-y divide-[#E8EFE4] border-t border-b border-[#E8EFE4]">
            <div
              v-for="p in governancePrinciples"
              :key="p.num"
              class="py-7 sm:py-8 grid grid-cols-1 sm:grid-cols-12 gap-4 sm:gap-6 items-start"
            >
              <div class="sm:col-span-2">
                <span class="font-display text-3xl sm:text-4xl font-semibold text-[#82B82E] tracking-tight">
                  {{ p.num }}
                </span>
              </div>

              <div class="sm:col-span-7 space-y-2">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-[#111C10] tracking-tight">
                  {{ p.title }}
                </h3>
                <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">
                  {{ p.desc }}
                </p>
              </div>

              <div class="sm:col-span-3 flex sm:justify-end">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#F4FCE3] text-[11px] font-semibold text-[#4D7C0F] shrink-0">
                  {{ p.badge }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =======================================================================
         SECTION 5: TIM GEONUSA (5 Full-Bleed Portrait Cards · Direct Visible)
         ======================================================================= -->
    <section class="py-20 sm:py-24 lg:py-28 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8 overflow-hidden">
      <div class="max-w-7xl mx-auto">
        <!-- Header Row: Consistent GEONUSA Editorial Split -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 sm:mb-12">
          <div class="space-y-3 max-w-xl">
            <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#5C9A11] uppercase tracking-wider">
              <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
              <span>Tim Inti GEONUSA</span>
            </div>

            <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
              Sosok Penggerak
              <span class="text-[#5C9A11]">GEONUSA.</span>
            </h2>
          </div>

          <div class="flex flex-col sm:flex-row lg:flex-col items-start justify-between gap-4 lg:max-w-sm">
            <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed">
              Jajaran pengurus yang menggerakkan kolaborasi, komunikasi publik, riset, serta program strategis GEONUSA.
            </p>

            <!-- Carousel Nav Buttons (Mobile / Tablet swipe helper only; desktop shows all 5 cards directly) -->
            <div class="flex lg:hidden items-center gap-2 shrink-0">
              <button
                type="button"
                class="w-9 h-9 rounded-full bg-white border border-[#E3ECE0] text-[#111C10] hover:bg-[#F4FCE3] hover:text-[#5C9A11] hover:border-[#C9F330] flex items-center justify-center transition-all duration-200 shadow-sm cursor-pointer"
                aria-label="Geser tim ke kiri"
                @click="scrollTeam('left')"
              >
                <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M10 13L5 8l5-5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </button>
              <button
                type="button"
                class="w-9 h-9 rounded-full bg-white border border-[#E3ECE0] text-[#111C10] hover:bg-[#F4FCE3] hover:text-[#5C9A11] hover:border-[#C9F330] flex items-center justify-center transition-all duration-200 shadow-sm cursor-pointer"
                aria-label="Geser tim ke kanan"
                @click="scrollTeam('right')"
              >
                <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M6 3l5 5-5 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </button>
            </div>
          </div>
        </div>

        <!-- 5 Team Cards Grid (Directly 5 visible on desktop lg:grid-cols-5, smooth swipe on mobile) -->
        <div
          ref="teamScrollRef"
          class="flex lg:grid lg:grid-cols-5 gap-4 sm:gap-5 overflow-x-auto lg:overflow-visible pb-4 lg:pb-0 scrollbar-none snap-x snap-mandatory"
        >
          <div
            v-for="member in teamMembers"
            :key="member.id"
            class="group select-none shrink-0 w-[240px] sm:w-[260px] lg:w-auto snap-start cursor-pointer"
            @click="selectedTeamMember = member"
          >
            <!-- Clean Portrait Photo Card (4:5 Studio Framing, No Text Capsules Inside) -->
            <div class="relative rounded-[24px] sm:rounded-[28px] overflow-hidden aspect-[4/5] bg-[#142608] shadow-[0_12px_32px_rgba(20,38,8,0.10)] group-hover:shadow-[0_20px_48px_rgba(20,38,8,0.18)] transition-all duration-300 group-hover:-translate-y-1">
              <img
                :src="member.image"
                :alt="member.fullName"
                class="w-full h-full object-cover object-top transition-transform duration-700 ease-out group-hover:scale-105"
                loading="lazy"
              />

              <!-- Subtle top-right action indicator for detail modal -->
              <button
                type="button"
                class="absolute top-3.5 right-3.5 z-10 w-8 h-8 rounded-full bg-[#111C10]/30 backdrop-blur-md border border-white/25 text-white flex items-center justify-center group-hover:bg-[#C9F330] group-hover:border-[#C9F330] group-hover:text-[#142608] group-hover:rotate-45 transition-all duration-300 shadow-sm cursor-pointer"
                :aria-label="'Detail profil ' + member.fullName"
                @click.stop="selectedTeamMember = member"
              >
                <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M8 3v10M3 8h10" stroke-linecap="round" />
                </svg>
              </button>
            </div>

            <!-- Full Name & Position Directly Underneath (Clean Typography · No Capsules) -->
            <div class="mt-4 px-1 space-y-1">
              <h3 class="font-display text-[15px] sm:text-base font-semibold text-[#111C10] tracking-tight leading-snug group-hover:text-[#5C9A11] transition-colors">
                {{ member.fullName }}
              </h3>
              <p class="text-xs text-[#5A6B58] leading-snug">
                {{ member.role }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Full-Screen Editorial Team Profile Overlay -->
      <Teleport to="body">
        <Transition
          enter-active-class="transition duration-250 ease-out"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-if="selectedTeamMember"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="'team-modal-title-' + selectedTeamMember.id"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#FAFDF7] bg-gradient-to-br from-[#FAFDF7] via-white to-[#F4FCE3] text-[#111C10]"
          >
            <!-- Subtle Geothermal Concentric Rings Backdrop -->
            <svg
              class="fixed right-0 top-0 h-[520px] w-auto text-[#82B82E]/[0.07] pointer-events-none select-none"
              viewBox="0 0 360 360"
              fill="none"
              aria-hidden="true"
            >
              <circle cx="320" cy="40" r="110" stroke="currentColor" stroke-width="1.5" />
              <circle cx="320" cy="40" r="175" stroke="currentColor" stroke-width="1.5" />
              <circle cx="320" cy="40" r="240" stroke="currentColor" stroke-width="1.5" />
              <circle cx="320" cy="40" r="305" stroke="currentColor" stroke-width="1.5" />
            </svg>

            <div class="relative min-h-full flex flex-col justify-between max-w-6xl mx-auto px-5 sm:px-8 lg:px-12 py-6 sm:py-9">
              <!-- Top Editorial Header Bar -->
              <div class="flex items-center justify-between gap-4 pb-6 border-b border-[#E3ECE0]">
                <div class="flex items-center gap-3 min-w-0">
                  <span class="w-2 h-2 rounded-full bg-[#82B82E] shrink-0"></span>
                  <span class="text-[11px] font-semibold text-[#5C9A11] uppercase tracking-[0.14em] truncate">
                    GEONUSA Institute &middot; Profil Pimpinan
                  </span>
                  <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4FCE3] border border-[#DCEEC1] text-[11px] font-mono font-medium text-[#4D7C0F]">
                    0{{ activeTeamIndex + 1 }} / 0{{ teamMembers.length }}
                  </span>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <!-- Prev / Next Member Buttons -->
                  <button
                    type="button"
                    class="w-9 h-9 rounded-full bg-white border border-[#E3ECE0] text-[#111C10] hover:bg-[#F4FCE3] hover:text-[#5C9A11] hover:border-[#C9F330] flex items-center justify-center transition-all duration-200 shadow-xs cursor-pointer"
                    aria-label="Profil sebelumnya"
                    @click="selectAdjacentTeamMember(-1)"
                  >
                    <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M10 3L5 8l5 5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>
                  <button
                    type="button"
                    class="w-9 h-9 rounded-full bg-white border border-[#E3ECE0] text-[#111C10] hover:bg-[#F4FCE3] hover:text-[#5C9A11] hover:border-[#C9F330] flex items-center justify-center transition-all duration-200 shadow-xs cursor-pointer"
                    aria-label="Profil berikutnya"
                    @click="selectAdjacentTeamMember(1)"
                  >
                    <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M6 3l5 5-5 5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>

                  <!-- Refined Close Button matching GEONUSA palette -->
                  <button
                    type="button"
                    class="ml-1 inline-flex items-center gap-2 h-9 pl-3.5 pr-3 rounded-full bg-[#142608] text-white hover:bg-[#5C9A11] text-xs font-medium transition-colors duration-200 shadow-sm cursor-pointer"
                    aria-label="Tutup detail"
                    @click="selectedTeamMember = null"
                  >
                    <span class="hidden sm:inline">Tutup</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2">
                      <path d="M4 4l8 8M12 4l-8 8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Centered Two-Column Executive Profile Body -->
              <div class="my-auto py-8 sm:py-12">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
                  <!-- Left Column: Studio Portrait Frame -->
                  <div class="lg:col-span-5 flex flex-col items-center lg:items-stretch">
                    <div class="relative w-full max-w-[340px] sm:max-w-[380px] lg:max-w-none mx-auto">
                      <!-- Subtle Ambient Botanical Glow Behind Frame -->
                      <div
                        class="absolute -inset-3 rounded-[36px] bg-gradient-to-br from-[#C9F330]/25 via-[#82B82E]/10 to-transparent blur-2xl pointer-events-none"
                        aria-hidden="true"
                      ></div>

                      <div class="relative rounded-[28px] sm:rounded-[32px] overflow-hidden aspect-[4/5] bg-[#142608] ring-1 ring-[#142608]/10 shadow-[0_24px_60px_rgba(20,38,8,0.16)]">
                        <img
                          :src="selectedTeamMember.image"
                          :alt="selectedTeamMember.fullName"
                          class="w-full h-full object-cover object-top"
                        />
                      </div>
                    </div>

                    <!-- Subtle Clean Editorial Metadata Strip Below Portrait -->
                    <div class="mt-4 w-full max-w-[340px] sm:max-w-[380px] lg:max-w-none mx-auto flex items-center justify-between px-4 py-2.5 rounded-2xl bg-white/85 border border-[#E3ECE0] text-xs">
                      <span class="font-medium text-[#5A6B58]">Basis Keilmuan</span>
                      <span class="font-semibold text-[#142608] truncate ml-3">
                        {{ selectedTeamMember.institution.replace('Latar Belakang · ', '') }}
                      </span>
                    </div>
                  </div>

                  <!-- Right Column: Editorial Biography & Track Record -->
                  <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-3">
                      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F4FCE3] border border-[#D8EDB5] text-xs font-semibold text-[#4D7C0F]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#82B82E]"></span>
                        {{ selectedTeamMember.role }}
                      </span>

                      <h3
                        :id="'team-modal-title-' + selectedTeamMember.id"
                        class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]"
                      >
                        {{ selectedTeamMember.fullName }}
                      </h3>

                      <p class="text-sm font-medium text-[#5C9A11]">
                        {{ selectedTeamMember.institution }}
                      </p>

                      <!-- Refined GEONUSA Lime Accent Divider -->
                      <div class="pt-1">
                        <div class="w-14 h-1 rounded-full bg-gradient-to-r from-[#82B82E] to-[#C9F330]"></div>
                      </div>
                    </div>

                    <!-- Background Narrative Card -->
                    <div class="rounded-[24px] bg-white/95 border border-[#E3ECE0] p-6 sm:p-7 shadow-[0_10px_30px_rgba(20,38,8,0.04)] space-y-4">
                      <span class="block text-[11px] font-semibold text-[#5C9A11] uppercase tracking-[0.14em]">
                        Latar Belakang
                      </span>
                      <div class="space-y-3.5 text-sm sm:text-[15px] text-[#4A5B48] leading-[1.8]">
                        <p v-for="(paragraph, pIdx) in selectedTeamMember.bio" :key="pIdx">
                          {{ paragraph }}
                        </p>
                      </div>
                    </div>

                    <!-- Track Record & Disciplines -->
                    <div class="space-y-2.5 pt-1">
                      <span class="block text-[11px] font-semibold text-[#5C9A11] uppercase tracking-[0.14em]">
                        Rekam Jejak &amp; Disiplin
                      </span>
                      <div class="flex flex-wrap gap-2">
                        <span
                          v-for="tag in selectedTeamMember.expertise"
                          :key="tag"
                          class="px-3.5 py-1.5 rounded-full bg-[#EFF5E9] border border-[#DCE8D3] text-xs font-medium text-[#2E4A10]"
                        >
                          {{ tag }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Bottom Quick Team Switcher Strip -->
              <div class="pt-5 border-t border-[#E3ECE0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-[11px] font-medium text-[#5A6B58]">
                  Pilih pimpinan lain untuk melihat latar belakang:
                </span>
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
                  <button
                    v-for="(member, idx) in teamMembers"
                    :key="member.id"
                    type="button"
                    class="shrink-0 px-3 py-1.5 rounded-full text-xs font-medium transition-all duration-200 cursor-pointer"
                    :class="selectedTeamMember.id === member.id
                      ? 'bg-[#142608] text-[#C9F330] shadow-xs'
                      : 'bg-white border border-[#E3ECE0] text-[#4A5B48] hover:border-[#82B82E] hover:text-[#142608]'"
                    @click="selectedTeamMember = member"
                  >
                    <span class="opacity-65 mr-1">0{{ idx + 1 }}</span>{{ member.shortName }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </Transition>
      </Teleport>
    </section>

    <!-- =======================================================================
         SECTION 6: CLOSING CTA SECTION (Matched Editorial Lime Finish)
         ======================================================================= -->
    <section class="py-16 sm:py-20 bg-white px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <div class="rounded-[32px] bg-gradient-to-br from-[#F4FCE3] via-[#FAFDF4] to-white p-8 sm:p-12 lg:p-14 relative overflow-hidden shadow-[0_12px_38px_rgba(130,184,46,0.10)]">
          <svg
            class="hidden lg:block absolute right-0 top-0 h-full w-auto text-[#82B82E]/12 pointer-events-none"
            viewBox="0 0 320 320"
            fill="none"
            aria-hidden="true"
          >
            <circle cx="280" cy="160" r="90" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="140" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="190" stroke="currentColor" stroke-width="1.5" />
            <circle cx="280" cy="160" r="240" stroke="currentColor" stroke-width="1.5" />
          </svg>

          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8 relative z-10">
            <div class="max-w-2xl space-y-3">
              <div class="inline-flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                <span class="w-2 h-2 rounded-full bg-[#82B82E]"></span>
                <span class="font-bold text-[#142608]">GEONUSA Institute</span>
                <span class="hidden sm:inline text-[#C8D4C2]">&middot;</span>
                <span class="italic font-medium text-[#5C9A11]">Mendekatkan Potensi pada Pemiliknya.</span>
              </div>

              <h2 class="font-display text-2xl sm:text-3xl lg:text-[38px] font-semibold text-[#111C10] tracking-[-0.025em] leading-[1.16]">
                Mulai Menjelajahi
                <span class="text-[#5C9A11]">Potensi Panas Bumi Nusantara.</span>
              </h2>

              <p class="text-xs sm:text-sm text-[#5A6B58] leading-relaxed max-w-xl">
                Buka Geothermal Atlas untuk mengamati sebaran PLTP secara interaktif atau jelajahi direktori wilayah kerja panas bumi di seluruh Indonesia.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-3.5 shrink-0">
              <Link
                href="/atlas"
                class="inline-flex items-center gap-2.5 px-5 py-3 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] font-semibold text-xs sm:text-sm shadow-[0_6px_18px_rgba(163,217,34,0.3)] transition-all duration-200 hover:-translate-y-0.5"
              >
                <svg class="w-4 h-4 text-[#142608]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6" />
                  <line x1="8" y1="2" x2="8" y2="18" />
                  <line x1="16" y1="6" x2="16" y2="22" />
                </svg>
                <span>Buka Geothermal Atlas</span>
                <span class="font-bold text-xs">&rarr;</span>
              </Link>

              <Link
                href="/wkp"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white hover:bg-[#F4FCE3] text-[#111C10] font-semibold text-xs sm:text-sm shadow-[0_4px_14px_rgba(20,38,8,0.06)] transition-all duration-200"
              >
                <span>Jelajahi Direktori WKP</span>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>
