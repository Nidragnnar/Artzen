<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { Check, Sparkles } from '@lucide/vue'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { Skeleton } from '@/components/ui/skeleton'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { useSessionStore } from '@/stores/session'
import type { LimitKey, Plan } from '@/types/api'
import { formatDate, formatMoney } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import {
  formatBytes,
  useBillingQuery,
  useCancelSubscriptionMutation,
  usePlansQuery,
  useStartTrialMutation,
  usageRatio,
} from './api'

const { t } = useI18n()
const session = useSessionStore()
const billing = useBillingQuery()
const plans = usePlansQuery()
const startTrial = useStartTrialMutation()
const cancel = useCancelSubscriptionMutation()

const tz = computed(() => session.currentWorkspace?.timezone)
const LIMITS: LimitKey[] = ['active_commissions', 'clients', 'storage_mb', 'portfolio_items']

const status = computed(() => {
  const sub = billing.data.value?.subscription
  if (!sub) return t('billing.freeForever')
  if (sub.status === 'trialing' && sub.current_period_end)
    return t('billing.trialUntil', { date: formatDate(sub.current_period_end, tz.value) })
  return sub.current_period_end
    ? t('billing.activeUntil', { date: formatDate(sub.current_period_end, tz.value) })
    : t('billing.activeOpen')
})

function usageText(key: LimitKey, used: number, limit: number | null): string {
  const fmt = (n: number) => (key === 'storage_mb' ? formatBytes(n) : String(n))
  if (limit === null) return `${fmt(used)} · ${t('billing.unlimited')}`
  const max = key === 'storage_mb' ? formatBytes(limit * 1024 * 1024) : String(limit)
  return t('billing.of', { used: fmt(used), limit: max })
}

function price(plan: Plan): string {
  return plan.price.amount === 0
    ? t('billing.free')
    : formatMoney(plan.price.amount, plan.price.currency)
}

// Contato para assinar: e-mail ou endereço da página de pagamento
const contactHref = computed(() => {
  const c = billing.data.value?.contact
  if (!c) return null
  return /^https?:\/\//.test(c) ? c : `mailto:${c}`
})

async function onTrial() {
  try {
    await startTrial.mutateAsync()
    toast.success(t('billing.trialStarted'))
  } catch (e) {
    notifyError(e)
  }
}

async function onCancel() {
  try {
    await cancel.mutateAsync()
    toast.success(t('billing.canceled'))
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <div class="mx-auto grid max-w-5xl gap-6">
    <PageHeader class="mb-0" :title="t('billing.title')" :description="t('billing.subtitle')" />

    <QueryError v-if="billing.isError.value" @retry="billing.refetch()" />

    <div v-else class="grid gap-6 lg:grid-cols-[1fr_1.2fr]">
      <!-- Plano atual -->
      <Card data-testid="current-plan">
        <CardHeader>
          <CardDescription>{{ t('billing.current') }}</CardDescription>
          <Skeleton v-if="billing.isPending.value" class="h-7 w-24" />
          <CardTitle v-else class="flex items-center gap-2 text-2xl">
            {{ billing.data.value?.plan.name }}
            <Badge
              v-if="billing.data.value?.subscription?.status === 'trialing'"
              variant="secondary"
            >
              <Sparkles /> {{ t('billing.trialBadge') }}
            </Badge>
          </CardTitle>
        </CardHeader>
        <CardContent class="grid gap-4">
          <p class="text-sm text-muted-foreground" data-testid="plan-status">{{ status }}</p>
          <template v-if="billing.data.value?.subscription">
            <AlertDialog v-if="billing.data.value.can_manage">
              <AlertDialogTrigger as-child>
                <Button variant="outline" class="w-fit">{{ t('billing.cancel') }}</Button>
              </AlertDialogTrigger>
              <AlertDialogContent>
                <AlertDialogHeader>
                  <AlertDialogTitle>{{ t('billing.cancelTitle') }}</AlertDialogTitle>
                  <AlertDialogDescription>{{
                    t('billing.cancelDescription')
                  }}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                  <AlertDialogCancel>{{ t('common.cancel') }}</AlertDialogCancel>
                  <AlertDialogAction :disabled="cancel.isPending.value" @click="onCancel">
                    {{ t('billing.cancel') }}
                  </AlertDialogAction>
                </AlertDialogFooter>
              </AlertDialogContent>
            </AlertDialog>
          </template>
          <p
            v-if="billing.data.value && !billing.data.value.can_manage"
            class="text-xs text-muted-foreground"
          >
            {{ t('billing.readOnly') }}
          </p>
        </CardContent>
      </Card>

      <!-- Uso atual contra os limites -->
      <Card>
        <CardHeader>
          <CardTitle>{{ t('billing.usage') }}</CardTitle>
          <CardDescription>{{ t('billing.afterLimit') }}</CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="billing.isPending.value" class="grid gap-4">
            <Skeleton v-for="n in 4" :key="n" class="h-8 w-full" />
          </div>
          <ul v-else-if="billing.data.value" class="grid gap-4" data-testid="usage">
            <li v-for="key in LIMITS" :key="key" class="grid gap-1.5" :data-limit="key">
              <div class="flex items-baseline justify-between gap-3 text-sm">
                <span>{{ t(`billing.limits.${key}`) }}</span>
                <span class="text-muted-foreground tabular-nums">
                  {{
                    usageText(
                      key,
                      billing.data.value.usage[key],
                      billing.data.value.plan.limits[key],
                    )
                  }}
                </span>
              </div>
              <Progress
                v-if="billing.data.value.plan.limits[key] !== null"
                :model-value="
                  (usageRatio(
                    key,
                    billing.data.value.usage[key],
                    billing.data.value.plan.limits[key],
                  ) ?? 0) * 100
                "
                class="h-1.5"
                :class="{
                  '[&>div]:bg-warning':
                    (usageRatio(
                      key,
                      billing.data.value.usage[key],
                      billing.data.value.plan.limits[key],
                    ) ?? 0) >= 0.8,
                }"
                :aria-label="t(`billing.limits.${key}`)"
              />
            </li>
          </ul>
        </CardContent>
      </Card>
    </div>

    <!-- Planos -->
    <div class="grid gap-4 md:grid-cols-3">
      <template v-if="plans.isPending.value">
        <Skeleton v-for="n in 3" :key="n" class="h-80 w-full rounded-xl" />
      </template>
      <Card
        v-for="plan in plans.data.value ?? []"
        :key="plan.code"
        :data-plan="plan.code"
        :class="{ 'ring-2 ring-primary': billing.data.value?.plan.code === plan.code }"
      >
        <CardHeader>
          <div class="flex items-center justify-between gap-2">
            <CardTitle>{{ plan.name }}</CardTitle>
            <Badge v-if="billing.data.value?.plan.code === plan.code">{{
              t('billing.currentBadge')
            }}</Badge>
            <Badge v-else-if="!plan.available" variant="secondary">{{
              t('billing.comingSoon')
            }}</Badge>
          </div>
          <p class="mt-2">
            <span class="text-3xl font-semibold tracking-tight tabular-nums">{{
              price(plan)
            }}</span>
            <span v-if="plan.price.amount > 0" class="text-sm text-muted-foreground">{{
              t('billing.perMonth')
            }}</span>
          </p>
        </CardHeader>
        <CardContent class="grid gap-4">
          <ul class="grid gap-2 text-sm">
            <li v-for="item in plan.highlights" :key="item" class="flex gap-2">
              <Check class="mt-0.5 size-4 shrink-0 text-success" aria-hidden="true" />
              <span>{{ item }}</span>
            </li>
          </ul>

          <!-- Pro: teste grátis e como assinar (sem pagamento online na primeira versão) -->
          <div
            v-if="
              plan.code === 'pro' && billing.data.value && billing.data.value.plan.code !== 'pro'
            "
            class="grid gap-2"
          >
            <Button
              v-if="billing.data.value.trial.available && billing.data.value.can_manage"
              data-testid="start-trial"
              :disabled="startTrial.isPending.value"
              @click="onTrial"
            >
              <Sparkles /> {{ t('billing.startTrial', { days: billing.data.value.trial.days }) }}
            </Button>
            <p
              v-else-if="!billing.data.value.trial.available"
              class="text-xs text-muted-foreground"
            >
              {{ t('billing.trialUsed') }}
            </p>
          </div>
          <div
            v-if="
              plan.code !== 'free' &&
              plan.available &&
              billing.data.value?.subscription?.status !== 'active'
            "
            class="grid gap-1"
          >
            <Button
              v-if="contactHref"
              as="a"
              :href="contactHref"
              target="_blank"
              rel="noopener"
              variant="outline"
            >
              {{ t('billing.subscribe') }}
            </Button>
            <p class="text-xs text-muted-foreground">
              {{ contactHref ? t('billing.subscribeHint') : t('billing.paymentSoon') }}
            </p>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
