<script setup lang="ts">
import { CalendarClock } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import PriorityBadge from '@/components/shared/PriorityBadge.vue'
import type { Commission } from '@/types/api'
import { formatDay, formatMoney } from '@/utils/format'
import StatusBadge from './StatusBadge.vue'

// Linha compacta de comissão (detalhe do cliente, painel)
defineProps<{ commission: Commission; hideClient?: boolean }>()
const { t } = useI18n()
</script>

<template>
  <RouterLink
    :to="{ name: 'commission-detail', params: { id: commission.id } }"
    class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg border border-border p-3 transition-colors hover:bg-secondary/50"
  >
    <div class="min-w-0 basis-full sm:flex-1 sm:basis-0">
      <p class="truncate text-sm font-medium">{{ commission.title }}</p>
      <p v-if="!hideClient && commission.client" class="truncate text-xs text-muted-foreground">
        {{ commission.client.name }}
        <template v-if="commission.assignee">· {{ commission.assignee.name }}</template>
      </p>
      <p v-else-if="commission.assignee" class="truncate text-xs text-muted-foreground">
        {{ commission.assignee.name }}
      </p>
    </div>
    <span
      v-if="commission.due_date"
      class="inline-flex items-center gap-1 text-xs"
      :class="commission.is_overdue ? 'text-destructive' : 'text-muted-foreground'"
    >
      <CalendarClock class="size-3.5" />
      {{ formatDay(commission.due_date) }}
      <template v-if="commission.is_overdue">· {{ t('commissions.overdue') }}</template>
    </span>
    <span class="text-sm tabular-nums">
      {{ formatMoney(commission.price.amount, commission.price.currency) }}
    </span>
    <PriorityBadge :priority="commission.priority" hide-normal />
    <StatusBadge :status="commission.status" />
  </RouterLink>
</template>
