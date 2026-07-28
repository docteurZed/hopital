<script setup lang="ts">
import type { PropType } from 'vue'
import { getRoleBadgeClass, getRoleLabel } from '@/composables/admin/useRoles'
import type { Role } from '@/types'

const props = defineProps({
  role: {
    type: String as PropType<Role | string>,
    required: true,
  },
})

const label = getRoleLabel(props.role)
const badgeClass = getRoleBadgeClass(props.role)
</script>

<template>
  <span
    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border border-border/50"
    :class="badgeClass"
  >
    {{ label }}
  </span>
</template>
