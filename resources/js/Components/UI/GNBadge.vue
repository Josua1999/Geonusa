<script setup lang="ts">
import { computed } from 'vue'
import type { DevelopmentStatus, VerificationStatus, AccessLevel } from '@/Types'

const props = withDefaults(
  defineProps<{
    status?: DevelopmentStatus | VerificationStatus | AccessLevel | string
    type?: 'status' | 'verification' | 'access' | 'custom'
    variant?: 'default' | 'outline'
  }>(),
  {
    type: 'status',
    variant: 'default',
  }
)

const labelMap: Record<string, string> = {
  // Development Status
  identification: 'Identification',
  preliminary_survey: 'Preliminary Survey',
  exploration: 'Exploration',
  feasibility_study: 'Feasibility Study',
  development: 'Development',
  construction: 'Construction',
  operation: 'Operation',
  inactive: 'Inactive',
  unverified: 'Unverified',
  // Verification Status
  official: 'Official Source',
  verified: 'GEONUSA Verified',
  reviewed: 'Under Review',
  estimated: 'Estimated Data',
  conceptual: 'Conceptual Data',
  restricted: 'Restricted Access',
  // Access Level
  public: 'Public',
  registered: 'Registered Only',
  researcher: 'Researcher',
  partner: 'Partner',
}

const colorConfig = computed(() => {
  const s = props.status?.toLowerCase() || ''

  if (s === 'operation' || s === 'official') {
    return {
      bg: 'bg-[#EFFAD2] text-[#2F4F09]',
      dot: 'bg-[#7AB818]',
    }
  }
  if (s === 'construction' || s === 'verified' || s === 'development') {
    return {
      bg: 'bg-[#F4FCE3] text-[#4D7C0F]',
      dot: 'bg-[#9BD334]',
    }
  }
  if (s === 'exploration' || s === 'feasibility_study' || s === 'reviewed') {
    return {
      bg: 'bg-[#F4F6F1] text-[#3E4C3B]',
      dot: 'bg-[#8FA38A]',
    }
  }
  if (s === 'preliminary_survey' || s === 'identification') {
    return {
      bg: 'bg-[#F7F8F5] text-[#566353]',
      dot: 'bg-[#B3C2AF]',
    }
  }
  if (s === 'estimated' || s === 'unverified') {
    return {
      bg: 'bg-amber-50 text-amber-800',
      dot: 'bg-amber-400',
    }
  }
  if (s === 'restricted' || s === 'inactive') {
    return {
      bg: 'bg-[#F2F4F0] text-[#667363]',
      dot: 'bg-[#9CA899]',
    }
  }

  return {
    bg: 'bg-[#F4F6F1] text-[#566353]',
    dot: 'bg-[#9CA899]',
  }
})

const displayLabel = computed(() => {
  if (!props.status) return '—'
  return labelMap[props.status] || props.status.replace(/_/g, ' ')
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium tracking-tight"
    :class="colorConfig.bg"
  >
    <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="colorConfig.dot"></span>
    <slot>{{ displayLabel }}</slot>
  </span>
</template>

