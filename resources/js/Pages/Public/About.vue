<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'

const principles = [
  {
    title: 'Integritas Data Ilmiah',
    desc: 'Kami menolak data fiktif dan estimasi tanpa sumber. Setiap angka potensi, luas polygon, dan kapasitas daya wajib mencantumkan sumber dan metodologi pengumpulan.',
  },
  {
    title: 'Geospatial Intelligence',
    desc: 'Bukan sekadar peta visualisasi, melainkan representasi spasial akurat berskala nasional hingga tapak sumur yang mematuhi standar CRS EPSG:4326.',
  },
  {
    title: 'Transisi Energi Berkelanjutan',
    desc: 'Mendukung percepatan target bauran energi baru terbarukan Indonesia melalui transparansi informasi dan kolaborasi riset lintas institusi.',
  },
]
</script>

<template>
  <Head title="About GEONUSA Institute" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
      <div class="text-center mb-16">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gn-soft border border-gn-emerald/30 text-gn-deep-forest text-xs font-semibold mb-4">
          TENTANG KAMI
        </div>
        <h1 class="text-4xl font-extrabold text-gn-text tracking-tight mb-4">
          Geothermal Energy Nusantara Institute
        </h1>
        <p class="text-base text-gn-text-secondary max-w-2xl mx-auto leading-relaxed">
          GEONUSA adalah institusi independen yang berdedikasi membangun ekosistem data, pemetaan geospasial, riset, dan analisis cerdas panas bumi Indonesia.
        </p>
      </div>

      <div class="prose max-w-none mb-16 text-sm text-gn-text leading-relaxed space-y-4">
        <p>
          Indonesia dianugerahi salah satu potensi panas bumi terbesar di dunia yang tersebar di sepanjang jalur vulkanik dari Sumatra, Jawa, Bali, Nusa Tenggara, Maluku, hingga Sulawesi. Namun, pemanfaatan energi bersih ini menghadapi tantangan besar dalam ketersediaan data eksplorasi yang terbuka, terintegrasi, dan terpercaya.
        </p>
        <p>
          <strong>GEONUSA Geothermal Intelligence Platform</strong> dibangun dari nol untuk mengatasi kesenjangan informasi tersebut. Platform ini bukan website perusahaan komersial biasa dan bukan sekadar portal edukasi, melainkan infrastruktur data geospasial berskala nasional yang menghubungkan para pemangku kepentingan: pemerintah, akademisi, pengembang, investor, dan masyarakat luas.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
        <div
          v-for="p in principles"
          :key="p.title"
          class="p-6 rounded-xl bg-white border border-gn-border shadow-xs"
        >
          <div class="w-8 h-8 rounded-lg bg-gn-soft text-gn-deep-forest flex items-center justify-center font-bold text-sm mb-3">
            ✓
          </div>
          <h3 class="text-sm font-bold text-gn-text mb-2">{{ p.title }}</h3>
          <p class="text-xs text-gn-text-secondary leading-relaxed">{{ p.desc }}</p>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

