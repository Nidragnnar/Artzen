<script setup lang="ts">
import { currentLocale } from '@/i18n'
import { ChevronLeft, ChevronRight, Download, Plus, Search, Wallet } from '@lucide/vue'
import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { usePlanFeature } from '@/features/billing/api'
import PlanUpsell from '@/features/billing/PlanUpsell.vue'
import BarChart from '@/components/shared/BarChart.vue'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { useSessionStore } from '@/stores/session'
import type { Currency, TransactionStatus, TransactionType } from '@/types/api'
import { formatMoney, todayIn } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { downloadTransactionsCsv, useFinanceReportQuery, useTransactionsQuery } from './api'
import TransactionFormDialog from './TransactionFormDialog.vue'
import TransactionTable from './TransactionTable.vue'

const { t } = useI18n()
const session = useSessionStore()
const today = todayIn(session.currentWorkspace?.timezone ?? 'America/Sao_Paulo')
const [ty, tm] = today.split('-').map(Number) as [number, number]

// Período do relatório
const period = ref<'month' | 'year'>('month')
const year = ref(ty)
const month = ref(tm)

function shift(delta: number) {
  if (period.value === 'year') {
    year.value += delta
    return
  }
  const m = month.value - 1 + delta
  year.value += Math.floor(m / 12)
  month.value = (((m % 12) + 12) % 12) + 1
}
function goToday() {
  year.value = ty
  month.value = tm
}

// Planilha do mesmo período do relatório
const exporting = ref(false)
async function exportCsv() {
  exporting.value = true
  try {
    await downloadTransactionsCsv({
      period: period.value,
      year: year.value,
      ...(period.value === 'month' ? { month: month.value } : {}),
    })
  } catch (e) {
    notifyError(e)
  } finally {
    exporting.value = false
  }
}
const periodLabel = computed(() =>
  period.value === 'year'
    ? String(year.value)
    : new Intl.DateTimeFormat(currentLocale(), {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
      }).format(Date.UTC(year.value, month.value - 1, 1)),
)

// Datas do período calculadas aqui: o histórico não espera o relatório (evita lista desatualizada)
const range = computed(() => {
  const pad = (n: number) => String(n).padStart(2, '0')
  if (period.value === 'year') return { from: `${year.value}-01-01`, to: `${year.value}-12-31` }
  const last = new Date(Date.UTC(year.value, month.value, 0)).getUTCDate()
  const ym = `${year.value}-${pad(month.value)}`
  return { from: `${ym}-01`, to: `${ym}-${pad(last)}` }
})

// Relatório anual é do Pro: no Free nem consulta (mostra o convite no lugar)
const annualAllowed = usePlanFeature('finance_annual')
const reportBlocked = computed(() => period.value === 'year' && !annualAllowed.value)
const report = useFinanceReportQuery(
  () => ({
    period: period.value,
    year: year.value,
    ...(period.value === 'month' ? { month: month.value } : {}),
  }),
  () => !reportBlocked.value,
)

// Moedas com movimento; sem nenhuma, mostra a padrão zerada
const currencies = computed<Currency[]>(() => {
  const r = report.data.value
  const found = new Set<Currency>([
    ...(Object.keys(r?.summary ?? {}) as Currency[]),
    ...(Object.keys(r?.receivable ?? {}) as Currency[]),
  ])
  if (!found.size) found.add(session.currentWorkspace?.default_currency ?? 'BRL')
  return (['BRL', 'USD'] as Currency[]).filter((c) => found.has(c))
})
const totals = (c: Currency) =>
  report.data.value?.summary[c] ?? {
    income_paid: 0,
    income_pending: 0,
    expense_paid: 0,
    expense_pending: 0,
    profit: 0,
  }

// Gráfico anual: uma moeda por vez (um eixo só, sem somar moedas)
const chartCurrency = ref<Currency>(session.currentWorkspace?.default_currency ?? 'BRL')
watch(currencies, (list) => {
  if (!list.includes(chartCurrency.value) && list[0]) chartCurrency.value = list[0]
})
const monthNames = Array.from({ length: 12 }, (_, i) =>
  new Intl.DateTimeFormat(currentLocale(), { month: 'short', timeZone: 'UTC' })
    .format(Date.UTC(2026, i, 1))
    .replace('.', ''),
)
const yearRows = computed(() =>
  (report.data.value?.months ?? []).map((m) => {
    const v = m.totals[chartCurrency.value] ?? { income: 0, expense: 0 }
    return {
      month: m.month,
      label: monthNames[m.month - 1] ?? '',
      ...v,
      result: v.income - v.expense,
    }
  }),
)
const chartSeries = computed(() => [
  {
    key: 'income',
    label: t('finance.chartIncome'),
    color: 'var(--chart-1)',
    values: yearRows.value.map((r) => r.income),
  },
  {
    key: 'expense',
    label: t('finance.chartExpense'),
    color: 'var(--chart-2)',
    values: yearRows.value.map((r) => r.expense),
  },
])

// Histórico do período, com filtros
const search = ref('')
const q = refDebounced(search, 300)
const type = ref<TransactionType | ''>('')
const status = ref<TransactionStatus | ''>('')
const currency = ref<Currency | ''>('')
const page = ref(1)
watch([q, type, status, currency, period, year, month], () => (page.value = 1))

const transactions = useTransactionsQuery(() => ({
  q: q.value,
  type: type.value,
  status: status.value,
  currency: currency.value,
  ...range.value,
  page: page.value,
}))
const hasFilters = computed(() => !!q.value || !!type.value || !!status.value || !!currency.value)

const formOpen = ref(false)
const formType = ref<TransactionType>('income')
function create(kind: TransactionType) {
  formType.value = kind
  formOpen.value = true
}
</script>

<template>
  <div>
    <PageHeader :title="t('finance.title')" :description="t('finance.subtitle')">
      <Button @click="create('income')">
        <Plus />
        {{ t('finance.newIncome') }}
      </Button>
      <Button variant="outline" @click="create('expense')">
        <Plus />
        {{ t('finance.newExpense') }}
      </Button>
    </PageHeader>

    <!-- Período -->
    <div class="mb-4 flex flex-wrap items-center gap-2">
      <Tabs v-model="period">
        <TabsList>
          <TabsTrigger value="month">{{ t('finance.period.month') }}</TabsTrigger>
          <TabsTrigger value="year">{{ t('finance.period.year') }}</TabsTrigger>
        </TabsList>
      </Tabs>
      <div class="flex items-center gap-1">
        <Button
          variant="outline"
          size="icon-sm"
          :aria-label="t('finance.period.previous')"
          @click="shift(-1)"
        >
          <ChevronLeft />
        </Button>
        <span
          class="min-w-36 text-center text-sm font-medium first-letter:uppercase"
          data-testid="finance-period"
        >
          {{ periodLabel }}
        </span>
        <Button
          variant="outline"
          size="icon-sm"
          :aria-label="t('finance.period.next')"
          @click="shift(1)"
        >
          <ChevronRight />
        </Button>
      </div>
      <Button variant="ghost" size="sm" @click="goToday">{{ t('finance.period.current') }}</Button>
      <Button
        v-if="!reportBlocked"
        variant="outline"
        size="sm"
        class="sm:ml-auto"
        :disabled="exporting"
        data-testid="finance-export"
        @click="exportCsv"
      >
        <Download />
        {{ t('finance.export') }}
      </Button>
    </div>

    <PlanUpsell v-if="reportBlocked" feature="finance_annual" />
    <QueryError v-else-if="report.isError.value" @retry="report.refetch()" />
    <div
      v-else-if="report.isPending.value"
      class="grid grid-cols-2 gap-4 lg:grid-cols-5"
      aria-busy="true"
    >
      <Skeleton v-for="n in 5" :key="n" class="h-24 w-full" />
    </div>

    <div
      v-else-if="report.data.value"
      class="transition-opacity"
      :class="{ 'opacity-60': report.isPlaceholderData.value }"
      :aria-busy="report.isPlaceholderData.value"
    >
      <!-- Totais por moeda (nunca somados) -->
      <section
        v-for="c in currencies"
        :key="c"
        class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5"
        :aria-label="c"
        :data-testid="`finance-summary-${c}`"
      >
        <Card class="gap-1 py-4">
          <CardHeader class="px-4">
            <CardDescription>{{ t('finance.cards.received') }} · {{ c }}</CardDescription>
          </CardHeader>
          <CardContent class="px-4">
            <p class="text-xl font-semibold text-success tabular-nums" data-testid="received">
              {{ formatMoney(totals(c).income_paid, c) }}
            </p>
          </CardContent>
        </Card>
        <Card class="gap-1 py-4">
          <CardHeader class="px-4">
            <CardDescription>{{ t('finance.cards.pending') }}</CardDescription>
          </CardHeader>
          <CardContent class="px-4">
            <p class="text-xl font-semibold tabular-nums">
              {{ formatMoney(totals(c).income_pending, c) }}
            </p>
          </CardContent>
        </Card>
        <Card class="gap-1 py-4">
          <CardHeader class="px-4">
            <CardDescription>{{ t('finance.cards.expenses') }}</CardDescription>
          </CardHeader>
          <CardContent class="px-4">
            <p class="text-xl font-semibold tabular-nums">
              {{ formatMoney(totals(c).expense_paid, c) }}
            </p>
            <p v-if="totals(c).expense_pending" class="text-xs text-warning">
              {{
                t('finance.cards.expensesPending', {
                  value: formatMoney(totals(c).expense_pending, c),
                })
              }}
            </p>
          </CardContent>
        </Card>
        <Card class="gap-1 py-4">
          <CardHeader class="px-4">
            <CardDescription>{{ t('finance.cards.profit') }}</CardDescription>
          </CardHeader>
          <CardContent class="px-4">
            <p
              class="text-xl font-semibold tabular-nums"
              :class="{ 'text-destructive': totals(c).profit < 0 }"
              data-testid="profit"
            >
              {{ formatMoney(totals(c).profit, c) }}
            </p>
            <p class="text-xs text-muted-foreground">{{ t('finance.cards.profitHint') }}</p>
          </CardContent>
        </Card>
        <Card class="col-span-2 gap-1 py-4 lg:col-span-1">
          <CardHeader class="px-4">
            <CardDescription>{{ t('finance.cards.receivable') }}</CardDescription>
          </CardHeader>
          <CardContent class="px-4">
            <p class="text-xl font-semibold tabular-nums" data-testid="receivable">
              {{ formatMoney(report.data.value.receivable[c] ?? 0, c) }}
            </p>
            <p class="text-xs text-muted-foreground">{{ t('finance.cards.receivableHint') }}</p>
          </CardContent>
        </Card>
      </section>

      <!-- Relatório anual: gráfico + tabela (mesmos números) -->
      <Skeleton v-if="period === 'year' && !report.data.value.months" class="mb-4 h-80 w-full" />
      <Card v-else-if="period === 'year'" class="mb-4">
        <CardHeader class="flex flex-row flex-wrap items-center justify-between gap-2">
          <CardTitle>{{ t('finance.chart') }}</CardTitle>
          <NativeSelect
            v-if="currencies.length > 1"
            v-model="chartCurrency"
            size="sm"
            :aria-label="t('finance.fields.currency')"
          >
            <NativeSelectOption v-for="c in currencies" :key="c" :value="c">{{
              c
            }}</NativeSelectOption>
          </NativeSelect>
        </CardHeader>
        <CardContent class="grid gap-6">
          <BarChart
            :title="`${t('finance.chart')} (${chartCurrency})`"
            :labels="yearRows.map((r) => r.label)"
            :series="chartSeries"
            :format="(v) => formatMoney(v, chartCurrency)"
          />
          <div class="overflow-x-auto">
            <table class="w-full text-sm" data-testid="year-table">
              <thead class="text-left text-xs text-muted-foreground">
                <tr class="border-b border-border">
                  <th class="py-2 font-medium">{{ t('finance.yearTable.month') }}</th>
                  <th class="py-2 text-right font-medium">{{ t('finance.yearTable.income') }}</th>
                  <th class="py-2 text-right font-medium">{{ t('finance.yearTable.expense') }}</th>
                  <th class="py-2 text-right font-medium">{{ t('finance.yearTable.result') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in yearRows" :key="r.month" class="border-b border-border/60">
                  <td class="py-1.5 capitalize">{{ r.label }}</td>
                  <td class="py-1.5 text-right tabular-nums">
                    {{ formatMoney(r.income, chartCurrency) }}
                  </td>
                  <td class="py-1.5 text-right tabular-nums">
                    {{ formatMoney(r.expense, chartCurrency) }}
                  </td>
                  <td
                    class="py-1.5 text-right font-medium tabular-nums"
                    :class="{ 'text-destructive': r.result < 0 }"
                  >
                    {{ formatMoney(r.result, chartCurrency) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>

    <!-- Histórico do período -->
    <Card>
      <CardHeader>
        <CardTitle>{{ t('finance.history') }}</CardTitle>
      </CardHeader>
      <CardContent>
        <div class="mb-3 flex flex-wrap items-center gap-2">
          <div class="relative min-w-56 flex-1">
            <Search
              class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
              v-model="search"
              type="search"
              class="pl-9"
              :placeholder="t('finance.searchPlaceholder')"
              :aria-label="t('common.search')"
            />
          </div>
          <NativeSelect v-model="type" :aria-label="t('finance.fields.type')">
            <NativeSelectOption value="">{{ t('finance.allTypes') }}</NativeSelectOption>
            <NativeSelectOption value="income">{{
              t('transactionTypes.income')
            }}</NativeSelectOption>
            <NativeSelectOption value="expense">{{
              t('transactionTypes.expense')
            }}</NativeSelectOption>
          </NativeSelect>
          <NativeSelect v-model="status" :aria-label="t('finance.fields.status')">
            <NativeSelectOption value="">{{ t('finance.allStatuses') }}</NativeSelectOption>
            <NativeSelectOption value="paid">
              {{ t('transactionStatus.income.paid') }} / {{ t('transactionStatus.expense.paid') }}
            </NativeSelectOption>
            <NativeSelectOption value="pending">
              {{ t('transactionStatus.income.pending') }} /
              {{ t('transactionStatus.expense.pending') }}
            </NativeSelectOption>
            <NativeSelectOption value="cancelled">
              {{ t('transactionStatus.income.cancelled') }}
            </NativeSelectOption>
          </NativeSelect>
          <NativeSelect v-model="currency" :aria-label="t('finance.fields.currency')">
            <NativeSelectOption value="">{{ t('finance.allCurrencies') }}</NativeSelectOption>
            <NativeSelectOption value="BRL">BRL</NativeSelectOption>
            <NativeSelectOption value="USD">USD</NativeSelectOption>
          </NativeSelect>
        </div>

        <QueryError v-if="transactions.isError.value" @retry="transactions.refetch()" />
        <div v-else-if="transactions.isPending.value" class="grid gap-2">
          <Skeleton v-for="n in 4" :key="n" class="h-12 w-full" />
        </div>
        <template v-else-if="transactions.data.value">
          <EmptyState
            v-if="!transactions.data.value.data.length"
            :icon="Wallet"
            :title="hasFilters ? t('finance.noResults') : t('finance.noMovement')"
            :description="hasFilters ? undefined : t('finance.emptyText')"
          >
            <Button v-if="!hasFilters" @click="create('income')">
              <Plus />
              {{ t('finance.newIncome') }}
            </Button>
          </EmptyState>
          <template v-else>
            <TransactionTable :items="transactions.data.value.data" />
            <PaginationBar v-model="page" :meta="transactions.data.value.meta" />
          </template>
        </template>
      </CardContent>
    </Card>

    <TransactionFormDialog v-model:open="formOpen" :preset="{ type: formType }" />
  </div>
</template>
