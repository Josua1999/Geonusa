<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import GNButton from '@/Components/UI/GNButton.vue'

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const submit = () => {
  form.post('/register', {
    onFinish: () => {
      form.reset('password', 'password_confirmation')
    },
  })
}
</script>

<template>
  <Head title="Registrasi Akun — GEONUSA" />

  <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gn-bg">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <Link href="/" class="flex items-center justify-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gn-deep-forest flex items-center justify-center text-white shadow-xs">
          <svg class="w-6 h-6 text-gn-emerald" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M12 2L2 22h20L12 2z" />
          </svg>
        </div>
        <div class="flex flex-col">
          <span class="text-lg font-bold tracking-tight text-gn-text">GEONUSA</span>
          <span class="text-2xs text-gn-text-secondary uppercase font-semibold">Intelligence Platform</span>
        </div>
      </Link>

      <h2 class="mt-6 text-center text-2xl font-bold tracking-tight text-gn-text">
        Buat Akun GEONUSA
      </h2>
      <p class="mt-1 text-center text-xs text-gn-text-secondary">
        Daftar untuk mengakses dataset ilmiah dan repositori teknis
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
      <div class="bg-white py-8 px-6 shadow-gn border border-gn-border sm:rounded-2xl sm:px-10">
        <form @submit.prevent="submit" class="space-y-5">
          <div>
            <label for="name" class="block text-xs font-semibold text-gn-text uppercase tracking-wider">
              Nama Lengkap
            </label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              required
              autofocus
              class="mt-1.5 block w-full rounded-lg border border-gn-border px-3.5 py-2.5 text-sm text-gn-text placeholder-gray-400 focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
              placeholder="Dr. Geologist / Peneliti"
            />
            <p v-if="form.errors.name" class="mt-1.5 text-xs text-red-600">
              {{ form.errors.name }}
            </p>
          </div>

          <div>
            <label for="email" class="block text-xs font-semibold text-gn-text uppercase tracking-wider">
              Alamat Email Institusi
            </label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              class="mt-1.5 block w-full rounded-lg border border-gn-border px-3.5 py-2.5 text-sm text-gn-text placeholder-gray-400 focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
              placeholder="peneliti@universitas.ac.id"
            />
            <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-600">
              {{ form.errors.email }}
            </p>
          </div>

          <div>
            <label for="password" class="block text-xs font-semibold text-gn-text uppercase tracking-wider">
              Password
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              required
              class="mt-1.5 block w-full rounded-lg border border-gn-border px-3.5 py-2.5 text-sm text-gn-text placeholder-gray-400 focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            />
            <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-600">
              {{ form.errors.password }}
            </p>
          </div>

          <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-gn-text uppercase tracking-wider">
              Konfirmasi Password
            </label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              required
              class="mt-1.5 block w-full rounded-lg border border-gn-border px-3.5 py-2.5 text-sm text-gn-text placeholder-gray-400 focus:border-gn-deep-forest focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
            />
          </div>

          <div>
            <GNButton
              type="submit"
              variant="primary"
              size="lg"
              class="w-full font-semibold"
              :loading="form.processing"
            >
              Daftar Akun
            </GNButton>
          </div>
        </form>

        <div class="mt-6 pt-6 border-t border-gn-border text-center text-xs text-gn-text-secondary">
          Sudah memiliki akun?
          <Link href="/login" class="font-semibold text-gn-deep-forest hover:underline ml-1">
            Sign In di sini
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>

