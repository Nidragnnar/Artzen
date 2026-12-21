<script setup lang="ts">
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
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
import { useAssigneeOptions } from '@/features/team/api'
import AssigneeSelect from '@/features/team/AssigneeSelect.vue'
import { useSessionStore } from '@/stores/session'
import type { Commission, CommissionStatus, Currency, Priority } from '@/types/api'
import { moneyInput, parseMoney } from '@/utils/format'
import { useSaveCommissionMutation } from './api'
import { INITIAL_STATUSES, PRIORITIES } from './constants'

// Criar ou editar comissão (com "commission" preenchida = edição)
const props = defineProps<{ commission?: Commission | null; defaultClientId?: string }>()
const emit = defineEmits<{ saved: [commission: Commission] }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const clients = useClientOptionsQuery()
const assignees = useAssigneeOptions()
const mutation = useSaveCommissionMutation()
const editing = computed(() => !!props.commission)

const optionalText = (max: number) =>
  z
    .string()
    .trim()
    .max(max, t('validation.max', { max }))
    .transform((v) => v || null)

const schema = z.object({
  client_id: z.string().min(1, t('validation.required')),
  title: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(160, t('validation.max', { max: 160 })),
  category: optionalText(60),
  price: z.string().transform((v, ctx) => {
    const cents = parseMoney(v)
    if (cents === null) {
      ctx.addIssue({ code: 'custom', message: t('commissions.invalidPrice') })
      return z.NEVER
    }
    return cents
  }),
  currency: z.enum(['BRL', 'USD']),
  due_date: z.string().transform((v) => v || null),
  priority: z.enum(['low', 'normal', 'high', 'urgent']),
  assignee_id: z.string().transform((v) => v || null),
  status: z.string(),
  description: optionalText(10000),
  internal_notes: optionalText(10000),
  delivery_info: optionalText(5000),
  // Um link por linha
  references: z.string().transform((v, ctx) => {
    const lines = v
      .split('\n')
      .map((l) => l.trim())
      .filter(Boolean)
    lines.forEach((url, i) => {
      if (!/^https?:\/\/\S+$/i.test(url)) {
        ctx.addIssue({
          code: 'custom',
          message: t('commissions.invalidReference', { line: i + 1 }),
        })
      }
    })
    return lines.map((url) => ({ url }))
  }),
})

const { values, errors, formError, submitting, submit } = useZodForm(schema, {
  client_id: '',
  title: '',
  category: '',
  price: '',
  currency: 'BRL',
  due_date: '',
  priority: 'normal',
  assignee_id: '',
  status: 'inquiry',
  description: '',
  internal_notes: '',
  delivery_info: '',
  references: '',
})

watch(open, (isOpen) => {
  if (!isOpen) return
  const c = props.commission
  values.client_id = c?.client_id ?? props.defaultClientId ?? ''
  values.title = c?.title ?? ''
  values.category = c?.category ?? ''
  values.price = c ? moneyInput(c.price.amount) : ''
  values.currency = c?.price.currency ?? session.currentWorkspace?.default_currency ?? 'BRL'
  values.due_date = c?.due_date ?? ''
  values.priority = c?.priority ?? 'normal'
  values.assignee_id = c?.assignee_id ?? ''
  values.status = 'inquiry'
  values.description = c?.description ?? ''
  values.internal_notes = c?.internal_notes ?? ''
  values.delivery_info = c?.delivery_info ?? ''
  values.references = c?.references.map((r) => r.url).join('\n') ?? ''
  errors.value = {}
  formError.value = null
})

function onSubmit() {
  submit(async (data) => {
    const input = {
      client_id: data.client_id,
      title: data.title,
      category: data.category,
      price_amount: data.price,
      currency: data.currency as Currency,
      due_date: data.due_date,
      priority: data.priority as Priority,
      assignee_id: data.assignee_id,
      description: data.description,
      internal_notes: data.internal_notes,
      delivery_info: data.delivery_info,
      // Edição mantém os nomes das referências já existentes
      references: data.references.map((r) => ({
        url: r.url,
        label: props.commission?.references.find((old) => old.url === r.url)?.label ?? null,
      })),
      ...(editing.value ? {} : { status: data.status as CommissionStatus }),
    }
    const saved = await mutation.mutateAsync({ id: props.commission?.id, input })
    toast.success(editing.value ? t('commissions.saved') : t('commissions.created'))
    open.value = false
    emit('saved', saved)
    if (!editing.value) router.push({ name: 'commission-detail', params: { id: saved.id } })
  })
}

// Erros do servidor chegam como price_amount; mostra no campo de preço
const priceError = computed(
  () => errors.value.price ?? (errors.value as Record<string, string>).price_amount,
)
const referencesError = computed(() => {
  const all = errors.value as Record<string, string>
  return all.references ?? Object.entries(all).find(([k]) => k.startsWith('references.'))?.[1]
})
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
      <DialogHeader>
        <DialogTitle>{{ editing ? t('commissions.edit') : t('commissions.new') }}</DialogTitle>
        <DialogDescription>{{ t('commissions.subtitle') }}</DialogDescription>
      </DialogHeader>

      <div
        v-if="clients.data.value && clients.data.value.length === 0"
        class="grid justify-items-start gap-3 rounded-md border border-border bg-secondary p-4 text-sm"
      >
        <p>{{ t('commissions.noClients') }}</p>
        <Button as-child size="sm">
          <RouterLink :to="{ name: 'clients' }" @click="open = false">
            {{ t('clients.new') }}
          </RouterLink>
        </Button>
      </div>

      <form v-else id="commission-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          role="alert"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
          {{ formError }}
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="c-client"
            :label="t('commissions.fields.client')"
            :error="errors.client_id"
          >
            <template #default="{ invalid }">
              <NativeSelect
                id="c-client"
                v-model="values.client_id"
                class="w-full"
                :aria-invalid="invalid"
              >
                <NativeSelectOption value="" disabled>
                  {{ t('commissions.selectClient') }}
                </NativeSelectOption>
                <NativeSelectOption v-for="c in clients.data.value" :key="c.id" :value="c.id">
                  {{ c.name }}
                </NativeSelectOption>
              </NativeSelect>
            </template>
          </FormField>
          <FormField
            id="c-category"
            :label="t('commissions.fields.category')"
            :error="errors.category"
            optional
          >
            <template #default="{ invalid }">
              <Input
                id="c-category"
                v-model="values.category"
                :placeholder="t('commissions.fields.categoryPlaceholder')"
                :aria-invalid="invalid"
              />
            </template>
          </FormField>
        </div>

        <FormField id="c-title" :label="t('commissions.fields.title')" :error="errors.title">
          <template #default="{ invalid, describedBy }">
            <Input
              id="c-title"
              v-model="values.title"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
              autocomplete="off"
            />
          </template>
        </FormField>

        <div class="grid gap-4 sm:grid-cols-3">
          <FormField id="c-price" :label="t('commissions.fields.price')" :error="priceError">
            <template #default="{ invalid, describedBy }">
              <Input
                id="c-price"
                v-model="values.price"
                inputmode="decimal"
                placeholder="0,00"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <FormField id="c-currency" :label="t('commissions.fields.currency')">
            <NativeSelect id="c-currency" v-model="values.currency" class="w-full">
              <NativeSelectOption value="BRL">{{ t('currencies.BRL') }}</NativeSelectOption>
              <NativeSelectOption value="USD">{{ t('currencies.USD') }}</NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField
            id="c-due"
            :label="t('commissions.fields.dueDate')"
            :error="errors.due_date"
            optional
          >
            <template #default="{ invalid }">
              <Input id="c-due" v-model="values.due_date" type="date" :aria-invalid="invalid" />
            </template>
          </FormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField id="c-priority" :label="t('commissions.fields.priority')">
            <NativeSelect id="c-priority" v-model="values.priority" class="w-full">
              <NativeSelectOption v-for="p in PRIORITIES" :key="p" :value="p">
                {{ t(`priorities.${p}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField
            v-if="!editing"
            id="c-status"
            :label="t('commissions.fields.status')"
            :error="errors.status"
          >
            <NativeSelect id="c-status" v-model="values.status" class="w-full">
              <NativeSelectOption v-for="s in INITIAL_STATUSES" :key="s" :value="s">
                {{ t(`commissionStatus.${s}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
        </div>

        <FormField
          v-if="assignees.enabled.value"
          id="c-assignee"
          :label="t('assignee.label')"
          :error="errors.assignee_id"
          :hint="t('assignee.hint')"
          optional
        >
          <AssigneeSelect id="c-assignee" v-model="values.assignee_id" />
        </FormField>

        <FormField
          id="c-description"
          :label="t('commissions.fields.description')"
          :error="errors.description"
          optional
        >
          <template #default="{ invalid }">
            <Textarea
              id="c-description"
              v-model="values.description"
              rows="3"
              :aria-invalid="invalid"
            />
          </template>
        </FormField>

        <FormField
          id="c-references"
          :label="t('commissions.fields.references')"
          :hint="t('commissions.fields.referencesHint')"
          :error="referencesError"
          optional
        >
          <template #default="{ invalid, describedBy }">
            <Textarea
              id="c-references"
              v-model="values.references"
              rows="2"
              placeholder="https://"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <FormField
          id="c-notes"
          :label="t('commissions.fields.internalNotes')"
          :hint="t('commissions.fields.internalNotesHint')"
          :error="errors.internal_notes"
          optional
        >
          <template #default="{ invalid, describedBy }">
            <Textarea
              id="c-notes"
              v-model="values.internal_notes"
              rows="2"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <FormField
          id="c-delivery"
          :label="t('commissions.fields.deliveryInfo')"
          :hint="t('commissions.fields.deliveryInfoHint')"
          :error="errors.delivery_info"
          optional
        >
          <template #default="{ invalid, describedBy }">
            <Textarea
              id="c-delivery"
              v-model="values.delivery_info"
              rows="2"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
      </form>

      <DialogFooter v-if="!clients.data.value || clients.data.value.length > 0">
        <Button variant="outline" :disabled="submitting" @click="open = false">
          {{ t('common.cancel') }}
        </Button>
        <Button type="submit" form="commission-form" :disabled="submitting">
          {{ submitting ? t('common.saving') : t('common.save') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
