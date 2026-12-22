<script setup lang="ts">
import { watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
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
import { useZodForm } from '@/composables/useZodForm'
import { http } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import type { ApiResponse, Workspace } from '@/types/api'
import { timeZones } from '@/utils/format'

// Novo estúdio da própria pessoa; nasce no Free (ADR 0019)
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const zones = timeZones()
// Fuso do próprio aparelho, quando está na lista
const localZone = Intl.DateTimeFormat().resolvedOptions().timeZone

const schema = z.object({
  name: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(120, t('validation.max', { max: 120 })),
  default_currency: z.enum(['BRL', 'USD']),
  timezone: z.string().min(1, t('validation.required')),
})
const initial = () => ({
  name: '',
  default_currency: session.currentWorkspace?.default_currency ?? 'BRL',
  timezone: zones.includes(localZone) ? localZone : 'America/Sao_Paulo',
})
const { values, errors, formError, submitting, submit } = useZodForm(schema, initial())

watch(open, (value) => {
  if (value) Object.assign(values, initial())
})

function onSubmit() {
  submit(async (data) => {
    const workspace = (await http.post<ApiResponse<Workspace>>('/workspaces', data)).data.data
    session.addWorkspace(workspace)
    open.value = false
    toast.success(t('workspaceCreate.created', { name: workspace.name }))
    await router.push({ name: 'overview' })
  })
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>{{ t('workspaceCreate.title') }}</DialogTitle>
        <DialogDescription>{{ t('workspaceCreate.description') }}</DialogDescription>
      </DialogHeader>
      <form id="create-workspace" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
          role="alert"
        >
          {{ formError }}
        </p>
        <FormField id="new-ws-name" :label="t('workspaceCreate.name')" :error="errors.name">
          <template #default="{ invalid, describedBy }">
            <Input
              id="new-ws-name"
              v-model="values.name"
              :placeholder="t('auth.register.workspacePlaceholder')"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="new-ws-currency"
            :label="t('settings.workspace.currency')"
            :error="errors.default_currency"
          >
            <template #default="{ invalid }">
              <NativeSelect
                id="new-ws-currency"
                v-model="values.default_currency"
                class="w-full"
                :aria-invalid="invalid"
              >
                <NativeSelectOption value="BRL">{{ t('currencies.BRL') }}</NativeSelectOption>
                <NativeSelectOption value="USD">{{ t('currencies.USD') }}</NativeSelectOption>
              </NativeSelect>
            </template>
          </FormField>
          <FormField
            id="new-ws-timezone"
            :label="t('settings.workspace.timezone')"
            :error="errors.timezone"
          >
            <template #default="{ invalid }">
              <NativeSelect
                id="new-ws-timezone"
                v-model="values.timezone"
                class="w-full"
                :aria-invalid="invalid"
              >
                <NativeSelectOption v-for="zone in zones" :key="zone" :value="zone">
                  {{ zone }}
                </NativeSelectOption>
              </NativeSelect>
            </template>
          </FormField>
        </div>
        <p class="text-xs text-muted-foreground">{{ t('workspaceCreate.freeHint') }}</p>
      </form>
      <DialogFooter>
        <Button variant="outline" @click="open = false">{{ t('common.cancel') }}</Button>
        <Button type="submit" form="create-workspace" :disabled="submitting">
          {{ t('workspaceCreate.submit') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
