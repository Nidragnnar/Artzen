<script setup lang="ts">
import { ArrowDownLeft, ArrowUpRight } from '@lucide/vue'
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Textarea } from '@/components/ui/textarea'
import { useZodForm } from '@/composables/useZodForm'
import { useClientOptionsQuery } from '@/features/clients/api'
import { useCommissionsQuery } from '@/features/commissions/api'
import { useSessionStore } from '@/stores/session'
import type { Commission, Currency, Transaction, TransactionType } from '@/types/api'
import { moneyInput, parseMoney, todayIn } from '@/utils/format'
import { useSaveTransactionMutation } from './api'

// Criar ou editar receita/despesa. "preset" abre já preenchido (ex.: pagamento da comissão).
const props = defineProps<{
  transaction?: Transaction | null
  preset?: {
    type?: TransactionType
    commission?: Commission
    amount?: number
    description?: string
  }
}>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const session = useSessionStore()
const clients = useClientOptionsQuery()
const commissions = useCommissionsQuery(() => ({ per_page: 100, archived: 'include' as const }))
const mutation = useSaveTransactionMutation()
const editing = computed(() => !!props.transaction)

const optionalText = (max: number) =>
  z
    .string()
    .trim()
    .max(max, t('validation.max', { max }))
    .transform((v) => v || null)

const schema = z.object({
  type: z.enum(['income', 'expense']),
  description: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(160, t('validation.max', { max: 160 })),
  amount: z.string().transform((v, ctx) => {
    const cents = parseMoney(v)
    if (cents === null || cents <= 0) {
      ctx.addIssue({ code: 'custom', message: t('finance.invalidAmount') })
      return z.NEVER
    }
    return cents
  }),
  currency: z.enum(['BRL', 'USD']),
  occurred_on: z.string().min(1, t('validation.required')),
  status: z.enum(['pending', 'paid', 'cancelled']),
  category: optionalText(60),
  commission_id: z.string().transform((v) => v || null),
  client_id: z.string().transform((v) => v || null),
  notes: optionalText(5000),
})

const { values, errors, formError, submitting, submit } = useZodForm(schema, {
  type: 'income',
  description: '',
  amount: '',
  currency: 'BRL',
  occurred_on: '',
  status: 'paid',
  category: '',
  commission_id: '',
  client_id: '',
  notes: '',
})

// Comissões da lista + a do preset/edição (pode estar fora das 100 mais recentes)
const commissionOptions = computed(() => {
  const list = [...(commissions.data.value?.data ?? [])]
  const extra = props.preset?.commission
  if (extra && !list.some((c) => c.id === extra.id)) list.unshift(extra)
  const linked = props.transaction?.commission
  if (linked && !list.some((c) => c.id === linked.id)) {
    list.unshift({ id: linked.id, title: linked.title } as Commission)
  }
  return list
})
const selectedCommission = computed(() =>
  commissionOptions.value.find((c) => c.id === values.commission_id),
)

// Ligada a comissão: moeda e cliente vêm dela
watch(selectedCommission, (c) => {
  if (c?.price) values.currency = c.price.currency
  if (c) values.client_id = c.client_id ?? ''
})

watch(open, (isOpen) => {
  if (!isOpen) return
  const tr = props.transaction
  const p = props.preset
  values.type = tr?.type ?? p?.type ?? 'income'
  values.description = tr?.description ?? p?.description ?? ''
  values.amount = tr ? moneyInput(tr.amount.amount) : p?.amount ? moneyInput(p.amount) : ''
  values.currency =
    tr?.amount.currency ??
    p?.commission?.price.currency ??
    session.currentWorkspace?.default_currency ??
    'BRL'
  values.occurred_on =
    tr?.occurred_on ?? todayIn(session.currentWorkspace?.timezone ?? 'America/Sao_Paulo')
  values.status = tr?.status ?? 'paid'
  values.category = tr?.category ?? ''
  values.commission_id = tr?.commission_id ?? p?.commission?.id ?? ''
  values.client_id = tr?.client_id ?? p?.commission?.client_id ?? ''
  values.notes = tr?.notes ?? ''
  errors.value = {}
  formError.value = null
})

function onSubmit() {
  submit(async (data) => {
    const input = {
      ...data,
      type: data.type as TransactionType,
      currency: data.currency as Currency,
      status: data.status as 'pending' | 'paid' | 'cancelled',
      // Ligada a comissão: o backend usa o cliente dela
      client_id: data.commission_id ? null : data.client_id,
    }
    await mutation.mutateAsync({ id: props.transaction?.id, input })
    toast.success(editing.value ? t('finance.saved') : t('finance.created'))
    open.value = false
  })
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-xl">
      <DialogHeader>
        <DialogTitle>
          {{
            editing
              ? t('finance.edit')
              : values.type === 'income'
                ? t('finance.newIncome')
                : t('finance.newExpense')
          }}
        </DialogTitle>
        <DialogDescription>{{ t('finance.subtitle') }}</DialogDescription>
      </DialogHeader>

      <form id="transaction-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          role="alert"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
          {{ formError }}
        </p>

        <!-- Tipo: dois botões de alternância -->
        <div
          role="radiogroup"
          :aria-label="t('finance.fields.type')"
          class="grid grid-cols-2 gap-2"
        >
          <Button
            v-for="type in ['income', 'expense'] as const"
            :key="type"
            type="button"
            role="radio"
            :aria-checked="values.type === type"
            :variant="values.type === type ? 'default' : 'outline'"
            @click="values.type = type"
          >
            <ArrowDownLeft v-if="type === 'income'" />
            <ArrowUpRight v-else />
            {{ t(`transactionTypes.${type}`) }}
          </Button>
        </div>

        <FormField
          id="tr-description"
          :label="t('finance.fields.description')"
          :error="errors.description"
        >
          <template #default="{ invalid, describedBy }">
            <Input
              id="tr-description"
              v-model="values.description"
              :placeholder="t('finance.fields.descriptionPlaceholder')"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
              autocomplete="off"
            />
          </template>
        </FormField>

        <div class="grid gap-4 sm:grid-cols-3">
          <FormField id="tr-amount" :label="t('finance.fields.amount')" :error="errors.amount">
            <template #default="{ invalid, describedBy }">
              <Input
                id="tr-amount"
                v-model="values.amount"
                inputmode="decimal"
                placeholder="0,00"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <FormField
            id="tr-currency"
            :label="t('finance.fields.currency')"
            :hint="selectedCommission ? t('finance.fields.currencyLocked') : undefined"
            :error="errors.currency"
          >
            <NativeSelect
              id="tr-currency"
              v-model="values.currency"
              class="w-full"
              :disabled="!!selectedCommission"
            >
              <NativeSelectOption value="BRL">BRL</NativeSelectOption>
              <NativeSelectOption value="USD">USD</NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField id="tr-date" :label="t('finance.fields.date')" :error="errors.occurred_on">
            <template #default="{ invalid }">
              <Input
                id="tr-date"
                v-model="values.occurred_on"
                type="date"
                :aria-invalid="invalid"
              />
            </template>
          </FormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField id="tr-status" :label="t('finance.fields.status')">
            <NativeSelect id="tr-status" v-model="values.status" class="w-full">
              <NativeSelectOption v-for="s in ['paid', 'pending', 'cancelled']" :key="s" :value="s">
                {{ t(`transactionStatus.${values.type}.${s}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField
            id="tr-category"
            :label="t('finance.fields.category')"
            :error="errors.category"
            optional
          >
            <Input
              id="tr-category"
              v-model="values.category"
              :placeholder="t('finance.fields.categoryPlaceholder')"
            />
          </FormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="tr-commission"
            :label="t('finance.fields.commission')"
            :error="errors.commission_id"
            optional
          >
            <NativeSelect id="tr-commission" v-model="values.commission_id" class="w-full">
              <NativeSelectOption value="">{{
                t('finance.fields.noCommission')
              }}</NativeSelectOption>
              <NativeSelectOption v-for="c in commissionOptions" :key="c.id" :value="c.id">
                {{ c.title }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField
            id="tr-client"
            :label="t('finance.fields.client')"
            :hint="selectedCommission ? t('finance.fields.clientFromCommission') : undefined"
            :error="errors.client_id"
            optional
          >
            <NativeSelect
              id="tr-client"
              v-model="values.client_id"
              class="w-full"
              :disabled="!!selectedCommission"
            >
              <NativeSelectOption value="">{{ t('finance.fields.noClient') }}</NativeSelectOption>
              <NativeSelectOption v-for="c in clients.data.value" :key="c.id" :value="c.id">
                {{ c.name }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
        </div>

        <FormField id="tr-notes" :label="t('finance.fields.notes')" :error="errors.notes" optional>
          <Textarea id="tr-notes" v-model="values.notes" rows="2" />
        </FormField>
      </form>

      <DialogFooter>
        <Button variant="outline" :disabled="submitting" @click="open = false">
          {{ t('common.cancel') }}
        </Button>
        <Button type="submit" form="transaction-form" :disabled="submitting">
          {{ submitting ? t('common.saving') : t('common.save') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
