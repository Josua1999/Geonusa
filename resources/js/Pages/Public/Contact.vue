<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const form = ref({
  name: '',
  email: '',
  organization: '',
  category: 'collaboration',
  subject: '',
  message: '',
})

const submitted = ref(false)

const submitForm = () => {
  // Client-side simulation of feedback submission
  submitted.value = true
}
</script>

<template>
  <Head title="Hubungi Kami — GEONUSA Institute" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <!-- Header -->
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-2">
          Kemitraan, Riset, & Kontribusi Data
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Hubungi GEONUSA Institute
        </h1>
        <p class="text-sm text-gn-text-secondary mt-2 leading-relaxed">
          Pintu kolaborasi terbuka bagi akademisi, peneliti, asosiasi, pengembang industri panas bumi,
          dan instansi pemerintah untuk memajukan ekosistem data panas bumi Indonesia.
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Contact Info (Left Column) -->
        <div class="space-y-6">
          <GNCard>
            <h3 class="text-xs font-bold uppercase tracking-wider text-gn-text mb-4">Sekretariat GEONUSA</h3>
            <div class="space-y-4 text-xs text-gn-text-secondary">
              <div>
                <strong class="text-gn-text block font-semibold">Alamat Kantor:</strong>
                <span>Gedung Riset Energi Terbarukan Nusantara<br />Jl. Ganesha No. 10, Bandung, Jawa Barat 40132</span>
              </div>

              <div>
                <strong class="text-gn-text block font-semibold">Email Korespondensi:</strong>
                <a href="mailto:contact@geonusa.org" class="text-gn-deep-forest hover:underline">contact@geonusa.org</a>
              </div>

              <div>
                <strong class="text-gn-text block font-semibold">Divisi Riset & Data Geospasial:</strong>
                <a href="mailto:research@geonusa.org" class="text-gn-deep-forest hover:underline">research@geonusa.org</a>
              </div>

              <div>
                <strong class="text-gn-text block font-semibold">Waktu Operasional:</strong>
                <span>Senin – Jumat: 08:30 – 17:00 WIB</span>
              </div>
            </div>
          </GNCard>

          <GNCard>
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#111C10] mb-3">Kontribusi Data WKP & Riset</h3>
            <p class="text-xs text-[#5A6B58] leading-relaxed">
              Memiliki koreksi batas polygon WKP, catatan lapangan manifestasi baru, atau publikasi ilmiah panas bumi yang ingin diindeks ke dalam GEONUSA?
            </p>
            <p class="text-xs text-[#5C9A11] font-medium mt-2">
              Tim Data Governance kami akan memverifikasi setiap submisi sesuai standar metadata geospasial nasional.
            </p>
          </GNCard>
        </div>

        <!-- Contact Form (Right Column) -->
        <div class="lg:col-span-2">
          <GNCard>
            <div v-if="submitted" class="p-8 text-center space-y-4">
              <div class="w-12 h-12 rounded-full bg-[#F4FCE3] text-[#3F6B0B] flex items-center justify-center mx-auto text-xl font-bold">
                ✓
              </div>
              <h3 class="text-lg font-bold text-[#111C10]">Pesan Anda Telah Diterima</h3>
              <p class="text-xs text-[#5A6B58] max-w-md mx-auto leading-relaxed">
                Terima kasih atas pesan dan inisiatif kolaborasi Anda. Sekretariat GEONUSA Institute akan meninjau pesan Anda dan merespons dalam 1–2 hari kerja.
              </p>
              <button
                @click="submitted = false"
                class="inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-[#C9F330] text-[#142608] text-xs font-semibold hover:bg-[#BAE622] transition-colors"
              >
                Kirim Pesan Lain
              </button>
            </div>

            <form v-else @submit.prevent="submitForm" class="space-y-4 text-xs">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block font-semibold text-[#111C10] mb-1.5">Nama Lengkap *</label>
                  <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="Contoh: Dr. Ir. Budi Santoso"
                    class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                  />
                </div>

                <div>
                  <label class="block font-semibold text-[#111C10] mb-1.5">Alamat Email *</label>
                  <input
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="budi@instansi.ac.id"
                    class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                  />
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block font-semibold text-[#111C10] mb-1.5">Institusi / Perusahaan</label>
                  <input
                    v-model="form.organization"
                    type="text"
                    placeholder="Contoh: Universitas Gadjah Mada / PGE"
                    class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                  />
                </div>

                <div>
                  <label class="block font-semibold text-[#111C10] mb-1.5">Kategori Kolaborasi *</label>
                  <select
                    v-model="form.category"
                    class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                  >
                    <option value="collaboration">Kemitraan Riset & Institusi</option>
                    <option value="data_contribution">Kontribusi Dataset / Koreksi GIS</option>
                    <option value="academy">Geothermal Academy & Pelatihan</option>
                    <option value="press">Media & Wawancara</option>
                    <option value="other">Pertanyaan Umum</option>
                  </select>
                </div>
              </div>

              <div>
                <label class="block font-semibold text-[#111C10] mb-1.5">Subjek *</label>
                <input
                  v-model="form.subject"
                  type="text"
                  required
                  placeholder="Ringkasan maksud kontak Anda"
                  class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                />
              </div>

              <div>
                <label class="block font-semibold text-[#111C10] mb-1.5">Pesan Lengkap *</label>
                <textarea
                  v-model="form.message"
                  rows="5"
                  required
                  placeholder="Tuliskan pesan, rincian kolaborasi, atau usulan integrasi data..."
                  class="w-full rounded-2xl bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330] transition-shadow"
                ></textarea>
              </div>

              <div class="pt-2">
                <button
                  type="submit"
                  class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-full bg-[#C9F330] text-[#142608] text-xs font-semibold hover:bg-[#BAE622] transition-colors"
                >
                  Kirim Pesan
                </button>
              </div>
            </form>
          </GNCard>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

