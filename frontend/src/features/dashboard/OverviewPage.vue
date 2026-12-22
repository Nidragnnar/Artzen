<script setup lang="ts">
import { currentLocale } from '@/i18n'
import {
  AlertTriangle,
  ClipboardList,
  HandCoins,
  Inbox,
  ListTodo,
  Plus,
  UserPlus,
  Users,
  Wallet,
} from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BarChart from '@/components/shared/BarChart.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import ActivityList from '@/features/activity/ActivityList.vue'
import ClientFormDialog from '@/features/clients/ClientFormDialog.vue'
import CommissionFormDialog from '@/features/commissions/CommissionFormDialog.vue'
import CommissionListItem from '@/features/commissions/CommissionListItem.vue'
import { STATUSES } from '@/features/commissions/constants'
import StatusBadge from '@/features/commissions/StatusBadge.vue'
import TransactionFormDialog from '@/features/finance/TransactionFormDialog.vue'
import TaskDialog from '@/features/work-queue/TaskDialog.vue'
import { useOnboardingQuery } from '@/features/billing/api'
import OnboardingCard from '@/features/onboarding/OnboardingCard.vue'
import { useCurrentWorkspaceQuery } from '@/features/workspace/api'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import type { Currency } from '@/types/api'
import { formatDate, formatMoney } from '@/utils/format'
import { useDashboardQuery } from './api'

const { t } = useI18n()
const session = useSessionStore()
const { data: workspace, isPending: workspacePending } = useCurrentWorkspaceQuery()
const { data: dash, isPending, isError, refetch } = useDashboardQuery()
// Sem a permissão de financeiro, cartões de dinheiro e o gráfico de receita não aparecem
const { canFinance } = usePermissions()

const firstName = computed(() => session.user?.name.split(' ')[0] ?? '')
const timeZone = computed(() => workspace.value?.timezone)

// Indicadores sempre do banco (GET /dashboard)
const kpis = computed(() => {
  const d = dash.value
  if (!d) return []
  return [
    {
      key: 'active',
      label: t('dashboard.activeCommissions'),
      value: d.active_commissions,
      icon: ClipboardList,
      to: { name: 'commissions' },
    },
    {
      key: 'inquiries',
      label: t('dashboard.newInquiries'),
      value: d.new_inquiries,
      icon: Inbox,
      to: { name: 'commissions' },
    },
    {
      key: 'overdue',
      label: t('dashboard.overdue'),
      value: d.overdue_commissions,
      icon: AlertTriangle,
      danger: d.overdue_commissions > 0,
      hint: d.overdue_tasks ? t('dashboard.overdueTasks', d.overdue_tasks) : undefined,
      to: { name: 'commissions' },
    },
    {
      key: 'tasks',
      label: t('dashboard.openTasks'),
      value: d.open_tasks,
      icon: ListTodo,
      to: { name: 'work-queue' },
    },
    {
      key: 'clients',
      label: t('dashboard.clients'),
      value: d.clients_count,
      icon: Users,
      to: { name: 'clients' },
    },
  ]
})

const statusMax = computed(() => Math.max(1, ...Object.values(dash.value?.status_counts ?? {})))
// Primeiros passos: some quando tudo foi feito ou quando o dono esconde
const onboarding = useOnboardingQuery()
const showOnboarding = computed(
  () =>
    !!onboarding.data.value && !onboarding.data.value.dismissed && !onboarding.data.value.completed,
)
const canManage = computed(() => ['owner', 'admin'].includes(session.currentWorkspace?.role ?? ''))

const isEmpty = computed(
  () => !!dash.value && dash.value.clients_count === 0 && dash.value.active_commissions === 0,
)

// Financeiro: moedas com movimento (BRL e USD nunca somados); sem nada, a moeda padrão
const currencies = computed<Currency[]>(() => {
  const d = dash.value
  const found = new Set<Currency>()
  for (const c of Object.keys(d?.finance_month ?? {})) found.add(c as Currency)
  for (const c of Object.keys(d?.receivable ?? {})) found.add(c as Currency)
  for (const m of d?.monthly ?? []) for (const c of Object.keys(m.income)) found.add(c as Currency)
  if (!found.size) found.add(workspace.value?.default_currency ?? 'BRL')
  return (['BRL', 'USD'] as Currency[]).filter((c) => found.has(c))
})
const monthName = computed(() =>
  dash.value
    ? new Intl.DateTimeFormat(currentLocale(), { month: 'long', timeZone: 'UTC' }).format(
        new Date(`${dash.value.today}T12:00:00Z`),
      )
    : '',
)

// Gráficos dos últimos 6 meses
const chartCurrency = ref<Currency | null>(null)
const revenueCurrency = computed(() =>
  chartCurrency.value && currencies.value.includes(chartCurrency.value)
    ? chartCurrency.value
    : (currencies.value[0] ?? 'BRL'),
)
const monthLabels = computed(() =>
  (dash.value?.monthly ?? []).map((m) =>
    new Intl.DateTimeFormat(currentLocale(), { month: 'short', timeZone: 'UTC' })
      .format(new Date(`${m.month}-15T12:00:00Z`))
      .replace('.', ''),
  ),
)
const revenueValues = computed(() =>
  (dash.value?.monthly ?? []).map((m) => m.income[revenueCurrency.value] ?? 0),
)
const hasRevenue = computed(() => revenueValues.value.some((v) => v > 0))
const workSeries = computed(() => [
  {
    key: 'commissions',
    label: t('dashboard.commissionsCreated'),
    color: 'var(--chart-1)',
    values: (dash.value?.monthly ?? []).map((m) => m.commissions_created),
  },
  {
    key: 'tasks',
    label: t('dashboard.tasksDone'),
    color: 'var(--chart-2)',
    values: (dash.value?.monthly ?? []).map((m) => m.tasks_done),
  },
])

const clientOpen = ref(false)
const commissionOpen = ref(false)
const taskOpen = ref(false)
const paymentOpen = ref(false)
</script>

<template>
  <div class="mx-auto grid max-w-6xl gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl font-semibold tracking-tight">
          {{ t('overview.greeting', { name: firstName }) }}
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          {{ t('overview.subtitle') }}
          <span v-if="workspace" class="text-foreground" data-testid="overview-workspace-name">{{
            workspace.name
          }}</span>
          <Skeleton v-else-if="workspacePending" class="inline-block h-4 w-24 align-middle" />
        </p>
      </div>
      <!-- Ações rápidas -->
      <div class="flex flex-wrap gap-2" :aria-label="t('dashboard.quickActions')">
        <Button @click="commissionOpen = true">
          <Plus />
          {{ t('commissions.new') }}
        </Button>
        <Button variant="outline" @click="clientOpen = true">
          <UserPlus />
          {{ t('clients.new') }}
        </Button>
        <Button v-if="canFinance" variant="outline" @click="paymentOpen = true">
          <HandCoins />
          {{ t('dashboard.registerPayment') }}
        </Button>
        <Button variant="outline" @click="taskOpen = true">
          <ListTodo />
          {{ t('tasks.new') }}
        </Button>
      </div>
    </div>

    <!-- Primeiros passos no topo: é o que importa para quem acabou de chegar -->
    <OnboardingCard
      v-if="showOnboarding && onboarding.data.value"
      :onboarding="onboarding.data.value"
      :can-dismiss="canManage"
    />

    <QueryError v-if="isError" @retry="refetch()" />

    <div v-else-if="isPending" class="grid grid-cols-2 gap-4 lg:grid-cols-5" aria-busy="true">
      <Skeleton v-for="n in 5" :key="n" class="h-24 w-full" />
    </div>

    <template v-else-if="dash">
      <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <RouterLink
          v-for="k in kpis"
          :key="k.key"
          :to="k.to"
          class="group"
          :data-testid="`kpi-${k.key}`"
        >
          <Card class="h-full gap-2 py-4 transition-colors group-hover:border-primary/40">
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
              <p v-if="k.hint" class="text-xs text-destructive">{{ k.hint }}</p>
            </CardContent>
          </Card>
        </RouterLink>
      </div>

      <!-- Dinheiro: receita do mês e quanto falta receber, por moeda -->
      <div
        v-if="canFinance && dash.finance_month && dash.receivable"
        class="grid gap-4 sm:grid-cols-2"
      >
        <RouterLink :to="{ name: 'finance' }" class="group" data-testid="kpi-revenue">
          <Card class="h-full gap-2 py-4 transition-colors group-hover:border-primary/40">
            <CardHeader class="flex flex-row items-center justify-between px-4">
              <CardDescription>{{ t('dashboard.revenueMonth') }}</CardDescription>
              <Wallet class="size-4 text-muted-foreground" />
            </CardHeader>
            <CardContent class="grid gap-0.5 px-4">
              <p
                v-for="c in currencies"
                :key="c"
                class="text-2xl font-semibold tabular-nums"
                data-testid="kpi-value"
              >
                {{ formatMoney(dash.finance_month[c]?.income_paid ?? 0, c) }}
              </p>
              <p class="text-xs text-muted-foreground">
                {{ t('dashboard.revenueMonthHint', { month: monthName }) }}
              </p>
            </CardContent>
          </Card>
        </RouterLink>
        <RouterLink :to="{ name: 'finance' }" class="group" data-testid="kpi-receivable">
          <Card class="h-full gap-2 py-4 transition-colors group-hover:border-primary/40">
            <CardHeader class="flex flex-row items-center justify-between px-4">
              <CardDescription>{{ t('dashboard.receivable') }}</CardDescription>
              <HandCoins class="size-4 text-muted-foreground" />
            </CardHeader>
            <CardContent class="grid gap-0.5 px-4">
              <p
                v-for="c in currencies"
                :key="c"
                class="text-2xl font-semibold tabular-nums"
                data-testid="kpi-value"
              >
                {{ formatMoney(dash.receivable[c] ?? 0, c) }}
              </p>
              <p class="text-xs text-muted-foreground">{{ t('dashboard.receivableHint') }}</p>
            </CardContent>
          </Card>
        </RouterLink>
      </div>

      <!-- Estúdio vazio sem a lista de primeiros passos: orienta o começo -->
      <Card v-if="isEmpty && !showOnboarding" class="items-center gap-3 p-8 text-center">
        <div class="flex size-12 items-center justify-center rounded-full bg-secondary">
          <Inbox class="size-5 text-muted-foreground" />
        </div>
        <h3 class="font-medium">{{ t('overview.emptyTitle') }}</h3>
        <p class="max-w-sm text-sm text-muted-foreground">{{ t('overview.emptyText') }}</p>
        <Button size="sm" @click="clientOpen = true">
          <UserPlus />
          {{ t('clients.new') }}
        </Button>
      </Card>

      <div class="grid gap-4 lg:grid-cols-3">
        <Card class="lg:col-span-2">
          <CardHeader class="flex flex-row items-center justify-between">
            <CardTitle>{{ t('dashboard.upcoming') }}</CardTitle>
            <RouterLink
              :to="{ name: 'commissions' }"
              class="text-sm text-primary-text hover:underline"
            >
              {{ t('dashboard.seeAll') }}
            </RouterLink>
          </CardHeader>
          <CardContent>
            <p v-if="!dash.upcoming_deadlines.length" class="text-sm text-muted-foreground">
              {{ t('dashboard.upcomingEmpty') }}
            </p>
            <ul v-else class="grid gap-2">
              <li v-for="c in dash.upcoming_deadlines" :key="c.id">
                <CommissionListItem :commission="c" />
              </li>
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{{ t('dashboard.statusDistribution') }}</CardTitle>
          </CardHeader>
          <CardContent>
            <ul class="grid gap-2" data-testid="status-distribution">
              <li
                v-for="s in STATUSES"
                :key="s"
                class="grid grid-cols-[minmax(0,9.5rem)_minmax(2.5rem,1fr)_2rem] items-center gap-2"
              >
                <!-- Cartão estreito: o nome encurta com "…" e a barra continua visível -->
                <StatusBadge :status="s" class="max-w-full justify-start" />
                <div class="h-2 overflow-hidden rounded-full bg-secondary">
                  <div
                    class="h-full rounded-full bg-brand transition-all"
                    :style="{ width: `${(dash.status_counts[s] / statusMax) * 100}%` }"
                  />
                </div>
                <span class="text-right text-sm tabular-nums">{{ dash.status_counts[s] }}</span>
              </li>
            </ul>
          </CardContent>
        </Card>

        <Card v-if="canFinance" class="lg:col-span-2" data-testid="revenue-chart">
          <CardHeader class="flex flex-row flex-wrap items-center justify-between gap-2">
            <CardTitle>{{ t('dashboard.revenueChart') }}</CardTitle>
            <NativeSelect
              v-if="currencies.length > 1"
              :model-value="revenueCurrency"
              size="sm"
              :aria-label="t('finance.fields.currency')"
              @update:model-value="chartCurrency = $event as Currency"
            >
              <NativeSelectOption v-for="c in currencies" :key="c" :value="c">{{
                c
              }}</NativeSelectOption>
            </NativeSelect>
          </CardHeader>
          <CardContent>
            <p v-if="!hasRevenue" class="text-sm text-muted-foreground">
              {{ t('dashboard.revenueChartEmpty') }}
            </p>
            <BarChart
              v-else
              :title="`${t('dashboard.revenueChart')} (${revenueCurrency})`"
              :labels="monthLabels"
              :series="[
                {
                  key: 'income',
                  label: t('finance.chartIncome'),
                  color: 'var(--chart-1)',
                  values: revenueValues,
                },
              ]"
              :format="(v) => formatMoney(v, revenueCurrency)"
              :height="160"
            />
          </CardContent>
        </Card>

        <Card data-testid="work-chart">
          <CardHeader>
            <CardTitle>{{ t('dashboard.workChart') }}</CardTitle>
          </CardHeader>
          <CardContent>
            <BarChart
              :title="t('dashboard.workChart')"
              :labels="monthLabels"
              :series="workSeries"
              :format="(v) => String(v)"
              integer
              :height="160"
            />
          </CardContent>
        </Card>

        <Card class="lg:col-span-2">
          <CardHeader>
            <CardTitle>{{ t('activity.title') }}</CardTitle>
          </CardHeader>
          <CardContent>
            <ActivityList :items="dash.recent_activity" :time-zone="timeZone" />
          </CardContent>
        </Card>

        <div class="grid content-start gap-4">
          <Card>
            <CardHeader>
              <CardTitle>{{ t('dashboard.recentClients') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <p v-if="!dash.recent_clients.length" class="text-sm text-muted-foreground">
                {{ t('clients.emptyTitle') }}
              </p>
              <ul v-else class="grid gap-2">
                <li
                  v-for="c in dash.recent_clients"
                  :key="c.id"
                  class="flex items-center justify-between gap-2 text-sm"
                >
                  <RouterLink
                    :to="{ name: 'client-detail', params: { id: c.id } }"
                    class="truncate hover:underline"
                  >
                    {{ c.name }}
                  </RouterLink>
                  <span class="shrink-0 text-xs text-muted-foreground">{{
                    formatDate(c.created_at, timeZone)
                  }}</span>
                </li>
              </ul>
            </CardContent>
          </Card>

          <Card v-if="workspace">
            <CardHeader>
              <CardDescription>{{ t('overview.workspaceCard') }}</CardDescription>
              <CardTitle class="flex items-center gap-2">
                <span class="truncate">{{ workspace.name }}</span>
                <Badge variant="secondary">{{ workspace.plan.name }}</Badge>
              </CardTitle>
            </CardHeader>
            <CardContent class="grid gap-2 text-sm">
              <div class="flex justify-between gap-4">
                <span class="text-muted-foreground">{{ t('overview.currency') }}</span>
                <span class="font-medium">{{ t(`currencies.${workspace.default_currency}`) }}</span>
              </div>
              <div class="flex justify-between gap-4">
                <span class="text-muted-foreground">{{ t('overview.timezone') }}</span>
                <span class="font-medium">{{ workspace.timezone }}</span>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </template>

    <ClientFormDialog v-model:open="clientOpen" />
    <CommissionFormDialog v-model:open="commissionOpen" />
    <TaskDialog v-model:open="taskOpen" />
    <TransactionFormDialog
      v-if="canFinance"
      v-model:open="paymentOpen"
      :preset="{ type: 'income' }"
    />
  </div>
</template>
