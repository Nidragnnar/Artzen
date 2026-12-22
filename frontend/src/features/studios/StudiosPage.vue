<script setup lang="ts">
import { AlertTriangle, CalendarClock, ClipboardList, ListTodo, Wallet } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { useSessionStore } from '@/stores/session'
import type { StudioDeadline } from '@/types/api'
import { formatMoney, formatShortDay } from '@/utils/format'
import { useStudiosOverviewQuery } from './api'

// Visão consolidada: todos os estúdios de que a pessoa participa (ADR 0016)
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()

const mine = ref(false)
const { data, isPending, isError, refetch } = useStudiosOverviewQuery(mine)

const kpis = computed(() => {
  const d = data.value
  if (!d) return []
  return [
    {
      key: 'active',
      label: t('studios.activeCommissions'),
      value: d.totals.active_commissions,
      icon: ClipboardList,
    },
    {
      key: 'overdue',
      label: t('studios.overdueCommissions'),
      value: d.totals.overdue_commissions,
      icon: AlertTriangle,
      danger: d.totals.overdue_commissions > 0,
    },
    { key: 'tasks', label: t('studios.openTasks'), value: d.totals.open_tasks, icon: ListTodo },
    { key: 'mine', label: t('studios.myTasks'), value: d.totals.my_tasks, icon: ListTodo },
  ]
})

// Dinheiro só aparece se a pessoa vê o financeiro de pelo menos um estúdio
const showMoney = computed(() => !!data.value?.studios.some((s) => s.received_month !== null))
const moneyEntries = (m: Record<string, number>) => Object.entries(m)

function open(id: string) {
  session.selectWorkspace(id)
  router.push({ name: 'overview' })
}

// Links com ?ws= trocam para o estúdio certo antes de abrir (guarda do roteador)
function linkFor(d: StudioDeadline) {
  return d.type === 'commission'
    ? { name: 'commission-detail', params: { id: d.id }, query: { ws: d.workspace.id } }
    : { name: 'work-queue', query: { task: d.id, ws: d.workspace.id } }
}
</script>

<template>
  <div class="mx-auto grid max-w-6xl gap-6">
    <PageHeader :title="t('studios.title')" :description="t('studios.subtitle')" />

    <QueryError v-if="isError" @retry="refetch()" />

    <div v-else-if="isPending" class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-busy="true">
      <Skeleton v-for="n in 4" :key="n" class="h-24 w-full" />
    </div>

    <template v-else-if="data">
      <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <Card
          v-for="k in kpis"
          :key="k.key"
          class="gap-2 py-4"
          :data-testid="`studios-kpi-${k.key}`"
        >
          <CardHeader class="flex flex-row items-center justify-between px-4">
            <CardDescription>{{ k.label }}</CardDescription>
            <component :is="k.icon" class="size-4 text-muted-foreground" />
          </CardHeader>
          <CardContent class="px-4">
            <p
              class="text-2xl font-semibold tabular-nums"
              :class="{ 'text-destructive': k.danger }"
              data-testid="kpi-value"
            >
              {{ k.value }}
            </p>
          </CardContent>
        </Card>
      </div>

      <Card v-if="showMoney" class="gap-2 py-4" data-testid="studios-received">
        <CardHeader class="flex flex-row items-center justify-between px-4">
          <CardDescription>{{ t('studios.receivedMonth') }}</CardDescription>
          <Wallet class="size-4 text-muted-foreground" />
        </CardHeader>
        <CardContent class="grid gap-0.5 px-4">
          <p
            v-for="[c, v] in moneyEntries(data.totals.received_month)"
            :key="c"
            class="text-2xl font-semibold tabular-nums"
          >
            {{ formatMoney(v, c) }}
          </p>
          <p v-if="!moneyEntries(data.totals.received_month).length" class="text-2xl font-semibold">
            —
          </p>
          <p class="text-xs text-muted-foreground">{{ t('studios.receivedHint') }}</p>
        </CardContent>
      </Card>

      <!-- Um cartão por estúdio -->
      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <Card
          v-for="s in data.studios"
          :key="s.id"
          class="gap-3"
          :data-testid="`studio-${s.name}`"
          data-studio
        >
          <CardHeader class="gap-1">
            <div class="flex min-w-0 items-center gap-2">
              <CardTitle class="truncate">{{ s.name }}</CardTitle>
              <Badge
                v-if="s.id === session.currentWorkspace?.id"
                variant="secondary"
                class="shrink-0"
              >
                {{ t('studios.current') }}
              </Badge>
            </div>
            <CardDescription>
              {{ t(`team.role.${s.role}`) }} ·
              {{ t('layout.plan', { plan: s.plan.charAt(0).toUpperCase() + s.plan.slice(1) }) }} ·
              {{ t('studios.people', s.members) }}
            </CardDescription>
          </CardHeader>
          <CardContent class="grid gap-3">
            <dl class="grid grid-cols-2 gap-3 text-sm">
              <div>
                <dt class="text-muted-foreground">{{ t('studios.activeCommissions') }}</dt>
                <dd class="font-medium tabular-nums">
                  {{ s.active_commissions }}
                  <span v-if="s.overdue_commissions" class="text-xs text-destructive">
                    · {{ t('studios.overdueN', s.overdue_commissions) }}
                  </span>
                </dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('studios.openTasks') }}</dt>
                <dd class="font-medium tabular-nums">
                  {{ s.open_tasks }}
                  <span v-if="s.overdue_tasks" class="text-xs text-destructive">
                    · {{ t('studios.overdueN', s.overdue_tasks) }}
                  </span>
                </dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('studios.withMe') }}</dt>
                <dd class="font-medium" data-testid="studio-mine">
                  <span class="block">{{
                    t('studios.mineCommissions', { n: s.my_commissions })
                  }}</span>
                  <span class="block">{{ t('studios.mineTasks', { n: s.my_tasks }) }}</span>
                </dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('studios.receivedMonth') }}</dt>
                <dd class="font-medium tabular-nums">
                  <template v-if="s.received_month === null">
                    <span class="font-normal text-muted-foreground">{{
                      t('studios.noFinance')
                    }}</span>
                  </template>
                  <template v-else-if="moneyEntries(s.received_month).length">
                    <span v-for="[c, v] in moneyEntries(s.received_month)" :key="c" class="block">
                      {{ formatMoney(v, c) }}
                    </span>
                  </template>
                  <template v-else>—</template>
                </dd>
              </div>
            </dl>
            <Button
              v-if="s.id !== session.currentWorkspace?.id"
              variant="outline"
              size="sm"
              class="justify-self-start"
              @click="open(s.id)"
            >
              {{ t('studios.open') }}
            </Button>
          </CardContent>
        </Card>
      </div>

      <!-- Prazos de todos os estúdios juntos -->
      <Card>
        <CardHeader class="flex flex-row flex-wrap items-center justify-between gap-2">
          <div class="grid gap-1">
            <CardTitle>{{ t('studios.deadlines') }}</CardTitle>
            <CardDescription>{{
              t('studios.deadlinesHint', { days: data.days_ahead })
            }}</CardDescription>
          </div>
          <div class="flex items-center gap-2">
            <Checkbox id="studios-mine" v-model="mine" />
            <Label for="studios-mine" class="font-normal">{{ t('studios.onlyMine') }}</Label>
          </div>
        </CardHeader>
        <CardContent>
          <p v-if="!data.deadlines.length" class="text-sm text-muted-foreground">
            {{ t('studios.deadlinesEmpty') }}
          </p>
          <ul v-else class="grid gap-2" data-testid="studios-deadlines">
            <li v-for="d in data.deadlines" :key="`${d.type}-${d.id}`">
              <RouterLink
                :to="linkFor(d)"
                class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-border p-3 transition-colors hover:bg-secondary/50"
                data-testid="studios-deadline"
              >
                <component
                  :is="d.type === 'commission' ? ClipboardList : ListTodo"
                  class="size-4 shrink-0 text-muted-foreground"
                  :aria-label="t(`studios.type.${d.type}`)"
                />
                <div class="min-w-0 flex-1 basis-40">
                  <p class="truncate text-sm font-medium">{{ d.title }}</p>
                  <p class="truncate text-xs text-muted-foreground">
                    {{ d.workspace.name }}
                    <template v-if="d.client_name">· {{ d.client_name }}</template>
                    <template v-if="d.assignee">· {{ d.assignee.name }}</template>
                  </p>
                </div>
                <span
                  class="inline-flex items-center gap-1 text-xs"
                  :class="d.is_overdue ? 'text-destructive' : 'text-muted-foreground'"
                >
                  <CalendarClock class="size-3.5" />
                  {{ formatShortDay(d.due_date) }}
                  <template v-if="d.is_overdue">· {{ t('commissions.overdue') }}</template>
                </span>
              </RouterLink>
            </li>
          </ul>
        </CardContent>
      </Card>
    </template>
  </div>
</template>
