<script setup lang="ts">
import { Inbox, Settings } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { useCurrentWorkspaceQuery } from '@/features/workspace/api'
import { useSessionStore } from '@/stores/session'
import { formatDate } from '@/utils/format'

const { t } = useI18n()
const session = useSessionStore()
const { data: workspace, isPending, isError, refetch } = useCurrentWorkspaceQuery()

const firstName = computed(() => session.user?.name.split(' ')[0] ?? '')

const details = computed(() => {
  const w = workspace.value
  if (!w) return []
  return [
    { label: t('overview.currency'), value: t(`currencies.${w.default_currency}`) },
    { label: t('overview.timezone'), value: w.timezone },
    { label: t('overview.role'), value: w.role ? t(`roles.${w.role}`) : '—' },
    { label: t('overview.members'), value: String(w.members_count ?? '—') },
    { label: t('overview.createdAt'), value: formatDate(w.created_at, w.timezone) },
  ]
})
</script>

<template>
  <div class="mx-auto grid max-w-5xl gap-6">
    <div>
      <h2 class="text-2xl font-semibold tracking-tight">
        {{ t('overview.greeting', { name: firstName }) }}
      </h2>
      <p class="mt-1 text-sm text-muted-foreground">{{ t('overview.subtitle') }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[2fr_3fr]">
      <!-- Workspace ativo (dados reais da API) -->
      <Card>
        <CardHeader>
          <CardDescription>{{ t('overview.workspaceCard') }}</CardDescription>
          <CardTitle v-if="workspace" class="flex items-center gap-2 text-lg">
            <span class="truncate" data-testid="overview-workspace-name">{{ workspace.name }}</span>
            <Badge variant="secondary">{{ workspace.plan.name }}</Badge>
          </CardTitle>
          <Skeleton v-else-if="isPending" class="h-6 w-40" />
        </CardHeader>
        <CardContent>
          <div v-if="isPending" class="grid gap-3" aria-busy="true">
            <Skeleton v-for="n in 5" :key="n" class="h-4 w-full" />
          </div>

          <div v-else-if="isError" role="alert" class="grid gap-3">
            <p class="text-sm text-destructive">{{ t('overview.loadError') }}</p>
            <Button variant="outline" size="sm" class="w-fit" @click="refetch()">
              {{ t('common.retry') }}
            </Button>
          </div>

          <dl v-else class="grid gap-3 text-sm">
            <div v-for="item in details" :key="item.label" class="flex justify-between gap-4">
              <dt class="shrink-0 text-muted-foreground">{{ item.label }}</dt>
              <dd class="truncate text-right font-medium">{{ item.value }}</dd>
            </div>
          </dl>
        </CardContent>
      </Card>

      <!-- Sem módulos de operação ainda: estado vazio honesto, sem números fictícios -->
      <Card class="flex flex-col items-center justify-center gap-3 p-8 text-center">
        <div class="flex size-12 items-center justify-center rounded-full bg-secondary">
          <Inbox class="size-5 text-muted-foreground" />
        </div>
        <h3 class="font-medium">{{ t('overview.emptyTitle') }}</h3>
        <p class="max-w-sm text-sm text-muted-foreground">{{ t('overview.emptyText') }}</p>
        <Button variant="outline" size="sm" as-child>
          <RouterLink :to="{ name: 'settings' }">
            <Settings />
            {{ t('overview.editSettings') }}
          </RouterLink>
        </Button>
      </Card>
    </div>
  </div>
</template>
