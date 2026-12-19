<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'
import type { CommissionStatus } from '@/types/api'

defineProps<{ status: CommissionStatus }>()
const { t } = useI18n()

// Cores por fase: negociação (neutro), produção (roxo), fim (verde), cancelada (vermelho)
const classes: Record<CommissionStatus, string> = {
  inquiry: 'bg-secondary text-secondary-foreground',
  quotation: 'bg-secondary text-secondary-foreground',
  awaiting_payment: 'bg-warning/15 text-warning',
  accepted: 'bg-primary/15 text-primary-text',
  in_progress: 'bg-primary/15 text-primary-text',
  review: 'bg-warning/15 text-warning',
  completed: 'bg-success/15 text-success',
  delivered: 'bg-success/15 text-success',
  cancelled: 'bg-destructive/15 text-destructive',
}
</script>

<template>
  <Badge :class="classes[status]" :data-status="status">
    {{ t(`commissionStatus.${status}`) }}
  </Badge>
</template>
