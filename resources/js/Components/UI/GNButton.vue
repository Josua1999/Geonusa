<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'accent' | 'outline' | 'ghost' | 'danger'
    size?: 'sm' | 'md' | 'lg'
    disabled?: boolean
    loading?: boolean
    type?: 'button' | 'submit' | 'reset'
  }>(),
  {
    variant: 'primary',
    size: 'md',
    disabled: false,
    loading: false,
    type: 'button',
  }
)

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'primary':
      return 'bg-geonusa-primary text-white hover:bg-geonusa-teal active:bg-black focus-visible:ring-geonusa-accent shadow-xs'
    case 'accent':
      return 'bg-geonusa-accent text-white hover:bg-[#73a528] active:bg-[#649221] focus-visible:ring-geonusa-accent shadow-sm font-semibold'
    case 'secondary':
      return 'bg-geonusa-bg text-geonusa-primary border border-geonusa-border hover:bg-geonusa-border/50 focus-visible:ring-geonusa-accent'
    case 'outline':
      return 'border border-geonusa-border bg-white text-geonusa-text hover:bg-geonusa-bg focus-visible:ring-geonusa-accent'
    case 'ghost':
      return 'text-geonusa-muted hover:text-geonusa-text hover:bg-geonusa-border/30 focus-visible:ring-geonusa-accent'
    case 'danger':
      return 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500'
  }
})

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'px-2.5 py-1.5 text-xs rounded-md'
    case 'md':
      return 'px-4 py-2 text-sm rounded-lg'
    case 'lg':
      return 'px-5 py-2.5 text-base rounded-lg'
  }
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="inline-flex items-center justify-center font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none select-none cursor-pointer"
    :class="[variantClasses, sizeClasses]"
  >
    <svg
      v-if="loading"
      class="animate-spin -ml-1 mr-2 h-4 w-4"
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
    >
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
    </svg>
    <slot />
  </button>
</template>

