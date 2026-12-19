<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Skeleton } from '@/components/ui/skeleton'
import type { ActivityLog } from '@/types/api'
import { formatDateTime } from '@/utils/format'

// Linha do tempo do histórico (eventos registrados pelo backend)
defineProps<{ items?: ActivityLog[]; loading?: boolean; timeZone?: string }>()
const { t, te } = useI18n()

const statusKeys: Record<string, string> = {
  commission: 'commissionStatus',
  task: 'columns',
}

function describe(log: ActivityLog): string {
  const key = `activity.events.${log.event}`
  if (!te(key)) return log.event
  const props = log.properties as { from?: string; to?: string; title?: string }
  const group = statusKeys[log.subject_type]
  const label = (value?: string) => (value && group ? t(`${group}.${value}`) : (value ?? ''))
  return t(key, { from: label(props.from), to: label(props.to) })
}

function title(log: ActivityLog): string | null {
  const props = log.properties as { title?: string; name?: string }
  return props.title ?? props.name ?? null
}
</script>

<template>
  <div v-if="loading" class="grid gap-3" aria-busy="true">
    <Skeleton v-for="n in 3" :key="n" class="h-10 w-full" />
  </div>
  <p v-else-if="!items?.length" class="text-sm text-muted-foreground">{{ t('activity.empty') }}</p>
  <ol v-else class="relative grid gap-4 border-l border-border pl-4">
    <li v-for="log in items" :key="log.id" class="relative">
      <span class="absolute top-1.5 -left-[21px] size-2 rounded-full bg-brand" aria-hidden="true" />
      <p class="text-sm">
        {{ describe(log) }}
        <span v-if="title(log)" class="text-muted-foreground">· {{ title(log) }}</span>
      </p>
      <p class="text-xs text-muted-foreground">
        {{ formatDateTime(log.created_at, timeZone) }}
        <template v-if="log.actor">· {{ t('activity.by', { name: log.actor.name }) }}</template>
      </p>
    </li>
  </ol>
</template>
