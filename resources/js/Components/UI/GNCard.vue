<script setup lang="ts">
withDefaults(
  defineProps<{
    hoverable?: boolean
    compact?: boolean
  }>(),
  {
    hoverable: false,
    compact: false,
  }
)
</script>

<template>
  <div
    class="bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] transition-all duration-300"
    :class="[
      hoverable ? 'hover:shadow-[0_14px_36px_rgba(130,184,46,0.12),0_2px_8px_rgba(20,38,8,0.03)] hover:-translate-y-0.5 cursor-pointer' : '',
      compact ? 'p-4 sm:p-5' : 'p-6 sm:p-7'
    ]"
  >
    <div v-if="$slots.header" class="border-b border-[#EFF3EA] pb-4 mb-4">
      <slot name="header" />
    </div>

    <slot />

    <div v-if="$slots.footer" class="border-t border-[#EFF3EA] pt-4 mt-4">
      <slot name="footer" />
    </div>
  </div>
</template>

