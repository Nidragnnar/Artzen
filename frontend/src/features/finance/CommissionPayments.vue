<script setup lang="ts">
import { CircleCheck, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { Skeleton } from '@/components/ui/skeleton'
import type { Commission } from '@/types/api'
import { formatMoney } from '@/utils/format'
import { useTransactionsQuery } from './api'
import TransactionFormDialog from './TransactionFormDialog.vue'
import TransactionTable from './TransactionTable.vue'

// Pagamentos da comissão: recebido, falta receber e lançamentos ligados.
// Pagamento e andamento são independentes: registrar aqui não muda o status.
const props = defineProps<{ commission: Commission }>()
const { t } = useI18n()
const transactions = useTransactionsQuery(() => ({
  commission_id: props.commission.id,
  per_page: 50,
}))

const currency = computed(() => props.commission.price.currency)
const payment = computed(
  () => props.commission.payment ?? { paid: 0, pending: 0, remaining: 0, status: null },
)
const percent = computed(() =>
  props.commission.price.amount > 0
    ? Math.min(100, Math.round((payment.value.paid / props.commission.price.amount) * 100))
    : 0,
)
const statusClass = computed(
  () =>
    ({
      paid: 'border-success/30 bg-success/10 text-success',
      partial: 'border-warning/30 bg-warning/10 text-warning',
      unpaid: 'text-muted-foreground',
    })[payment.value.status ?? 'unpaid'],
)

const formOpen = ref(false)
const preset = ref<{ amount?: number; description?: string }>({})
function register(full: boolean) {
  preset.value = full
    ? {
        amount: payment.value.remaining,
        description: t('commissions.payment.fullDescription', { title: props.commission.title }),
      }
    : {
        description: t('commissions.payment.partialDescription', { title: props.commission.title }),
      }
  formOpen.value = true
}
</script>

<template>
  <Card data-testid="commission-payments">
    <CardHeader class="flex flex-row flex-wrap items-center justify-between gap-2">
      <CardTitle class="flex items-center gap-2">
        {{ t('commissions.payment.title') }}
        <Badge
          v-if="payment.status"
          variant="outline"
          :class="statusClass"
          data-testid="payment-status"
        >
          <CircleCheck v-if="payment.status === 'paid'" />
          {{ t(`commissions.payment.status.${payment.status}`) }}
        </Badge>
      </CardTitle>
      <div class="flex flex-wrap gap-2">
        <Button size="sm" variant="outline" @click="register(false)">
          <Plus />
          {{ t('commissions.payment.register') }}
        </Button>
        <Button v-if="payment.remaining > 0" size="sm" @click="register(true)">
          {{ t('commissions.payment.registerFull') }}
        </Button>
      </div>
    </CardHeader>
    <CardContent class="grid grid-cols-[minmax(0,1fr)] gap-4">
      <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
        <div>
          <dt class="text-xs text-muted-foreground">{{ t('commissions.payment.price') }}</dt>
          <dd class="font-medium tabular-nums">
            {{ formatMoney(commission.price.amount, currency) }}
          </dd>
        </div>
        <div>
          <dt class="text-xs text-muted-foreground">{{ t('commissions.payment.paid') }}</dt>
          <dd class="font-medium text-success tabular-nums" data-testid="payment-paid">
            {{ formatMoney(payment.paid, currency) }}
          </dd>
        </div>
        <div>
          <dt class="text-xs text-muted-foreground">{{ t('commissions.payment.remaining') }}</dt>
          <dd class="font-medium tabular-nums" data-testid="payment-remaining">
            {{ formatMoney(payment.remaining, currency) }}
          </dd>
        </div>
      </dl>
      <Progress
        :model-value="percent"
        class="h-1.5"
        :aria-label="`${t('commissions.payment.paid')}: ${percent}%`"
      />
      <p v-if="payment.pending" class="text-xs text-muted-foreground">
        {{ t('commissions.payment.pending') }}: {{ formatMoney(payment.pending, currency) }}
      </p>

      <Skeleton v-if="transactions.isPending.value" class="h-12 w-full" />
      <p v-else-if="!transactions.data.value?.data.length" class="text-sm text-muted-foreground">
        {{ t('commissions.payment.empty') }}
      </p>
      <TransactionTable v-else :items="transactions.data.value.data" compact />

      <p class="rounded-md bg-secondary px-3 py-2 text-xs text-muted-foreground">
        {{ t('commissions.payment.independent') }}
      </p>
    </CardContent>
  </Card>

  <TransactionFormDialog
    v-model:open="formOpen"
    :preset="{ type: 'income', commission, ...preset }"
  />
</template>
