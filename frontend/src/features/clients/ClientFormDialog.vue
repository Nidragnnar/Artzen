<script setup lang="ts">
import { watch } from 'vue'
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
import type { Client, ContactPlatform } from '@/types/api'
import { useSaveClientMutation } from './api'
import { PLATFORMS } from './constants'

// Criar ou editar cliente (com "client" preenchido = edição)
const props = defineProps<{ client?: Client | null }>()
const emit = defineEmits<{ saved: [client: Client] }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const mutation = useSaveClientMutation()

const optional = (max: number) =>
  z
    .string()
    .trim()
    .max(max, t('validation.max', { max }))
    .transform((v) => v || null)

const schema = z.object({
  name: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(120, t('validation.max', { max: 120 })),
  email: z
    .string()
    .trim()
    .refine((v) => v === '' || z.email().safeParse(v).success, t('validation.email'))
    .transform((v) => v || null),
  username: optional(80),
  contact_platform: z.string().transform((v) => (v || null) as ContactPlatform | null),
  phone: optional(40),
  notes: optional(10000),
})

const { values, errors, formError, submitting, submit } = useZodForm(schema, {
  name: '',
  email: '',
  username: '',
  contact_platform: '',
  phone: '',
  notes: '',
})

// Ao abrir, carrega o cliente (edição) ou limpa (novo)
watch(open, (isOpen) => {
  if (!isOpen) return
  const c = props.client
  values.name = c?.name ?? ''
  values.email = c?.email ?? ''
  values.username = c?.username ?? ''
  values.contact_platform = c?.contact_platform ?? ''
  values.phone = c?.phone ?? ''
  values.notes = c?.notes ?? ''
  errors.value = {}
  formError.value = null
})

function onSubmit() {
  submit(async (input) => {
    const saved = await mutation.mutateAsync({ id: props.client?.id, input })
    toast.success(props.client ? t('clients.saved') : t('clients.created'))
    open.value = false
    emit('saved', saved)
  })
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-lg">
      <DialogHeader>
        <DialogTitle>{{ client ? t('clients.edit') : t('clients.new') }}</DialogTitle>
        <DialogDescription>{{ t('clients.subtitle') }}</DialogDescription>
      </DialogHeader>

      <form id="client-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          role="alert"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
          {{ formError }}
        </p>

        <FormField id="client-name" :label="t('clients.fields.name')" :error="errors.name">
          <template #default="{ invalid, describedBy }">
            <Input
              id="client-name"
              v-model="values.name"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
              autocomplete="off"
            />
          </template>
        </FormField>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="client-email"
            :label="t('clients.fields.email')"
            :error="errors.email"
            optional
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="client-email"
                v-model="values.email"
                type="email"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
                autocomplete="off"
              />
            </template>
          </FormField>
          <FormField
            id="client-phone"
            :label="t('clients.fields.phone')"
            :error="errors.phone"
            optional
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="client-phone"
                v-model="values.phone"
                type="tel"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="client-platform"
            :label="t('clients.fields.platform')"
            :error="errors.contact_platform"
            optional
          >
            <template #default="{ invalid }">
              <NativeSelect
                id="client-platform"
                v-model="values.contact_platform"
                class="w-full"
                :aria-invalid="invalid"
              >
                <NativeSelectOption value="">{{ t('common.notInformed') }}</NativeSelectOption>
                <NativeSelectOption v-for="p in PLATFORMS" :key="p" :value="p">
                  {{ t(`platforms.${p}`) }}
                </NativeSelectOption>
              </NativeSelect>
            </template>
          </FormField>
          <FormField
            id="client-username"
            :label="t('clients.fields.username')"
            :error="errors.username"
            optional
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="client-username"
                v-model="values.username"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
                autocomplete="off"
              />
            </template>
          </FormField>
        </div>

        <FormField
          id="client-notes"
          :label="t('clients.fields.notes')"
          :hint="t('clients.fields.notesHint')"
          :error="errors.notes"
          optional
        >
          <template #default="{ invalid, describedBy }">
            <Textarea
              id="client-notes"
              v-model="values.notes"
              rows="3"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
      </form>

      <DialogFooter>
        <Button variant="outline" :disabled="submitting" @click="open = false">
          {{ t('common.cancel') }}
        </Button>
        <Button type="submit" form="client-form" :disabled="submitting">
          {{ submitting ? t('common.saving') : t('common.save') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
