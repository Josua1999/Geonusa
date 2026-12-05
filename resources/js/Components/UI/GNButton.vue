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
      return 'bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] active:bg-[#ACE014] focus-visible:ring-[#82B82E] shadow-[0_2px_10px_rgba(163,217,34,0.22)] font-semibold'
    case 'accent':
      return 'bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] active:bg-[#ACE014] focus-visible:ring-[#82B82E] shadow-[0_2px_10px_rgba(163,217,34,0.22)] font-semibold'
    case 'secondary':
      return 'bg-[#F4FCE3] text-[#3F6212] hover:bg-[#E9F8CB] focus-visible:ring-[#82B82E]'
    case 'outline':
      return 'bg-white text-[#111C10] shadow-[0_2px_10px_rgba(20,38,8,0.06)] hover:bg-[#F7FAF2] focus-visible:ring-[#82B82E]'
    case 'ghost':
      return 'text-[#5A6B58] hover:text-[#111C10] hover:bg-[#F4FCE3]/70 focus-visible:ring-[#82B82E]'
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

