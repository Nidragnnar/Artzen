<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'
import type { Priority } from '@/types/api'

// Prioridade com cor: só alta e urgente chamam atenção
const props = defineProps<{ priority: Priority; hideNormal?: boolean }>()
const { t } = useI18n()

const classes: Record<Priority, string> = {
  low: 'bg-secondary text-muted-foreground',
  normal: 'bg-secondary text-secondary-foreground',
  high: 'bg-warning/15 text-warning',
  urgent: 'bg-destructive/15 text-destructive',
}
</script>

<template>
  <Badge v-if="!(props.hideNormal && priority === 'normal')" :class="classes[priority]">
    {{ t(`priorities.${priority}`) }}
  </Badge>
</template>
