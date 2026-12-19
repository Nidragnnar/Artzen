<script setup lang="ts">
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import { useZodForm } from '@/composables/useZodForm'
import { useCurrentWorkspaceQuery, useUpdateWorkspaceMutation } from '@/features/workspace/api'
import { timeZones } from '@/utils/format'

const { t } = useI18n()
const { data: workspace, isPending } = useCurrentWorkspaceQuery()
const mutation = useUpdateWorkspaceMutation()

const schema = z.object({
  name: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(120, t('validation.max', { max: 120 })),
  default_currency: z.enum(['BRL', 'USD']),
  timezone: z.string().min(1, t('validation.required')),
})

const { values, errors, formError, submitting, submit } = useZodForm(schema, {
  name: '',
  default_currency: 'BRL',
  timezone: 'America/Sao_Paulo',
})

// Preenche o formulário com o workspace carregado (e ao trocar de workspace)
watch(
  workspace,
  (w) => {
    if (!w) return
    values.name = w.name
    values.default_currency = w.default_currency
    values.timezone = w.timezone
  },
  { immediate: true },
)

const canEdit = computed(
  () => workspace.value?.role === 'owner' || workspace.value?.role === 'admin',
)
const zones = timeZones()

function onSubmit() {
  submit(async (data) => {
    await mutation.mutateAsync(data)
    toast.success(t('settings.workspace.saved'))
  })
}
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle>{{ t('settings.workspace.title') }}</CardTitle>
      <CardDescription>{{ t('settings.workspace.description') }}</CardDescription>
    </CardHeader>
    <CardContent>
      <div v-if="isPending" class="grid gap-4" aria-busy="true">
        <Skeleton v-for="n in 3" :key="n" class="h-9 w-full" />
      </div>

      <form v-else class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="!canEdit"
          class="rounded-md border border-border bg-secondary px-3 py-2 text-sm text-muted-foreground"
        >
          {{ t('settings.workspace.readOnly') }}
        </p>
        <p
          v-if="formError"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
          role="alert"
        >
          {{ formError }}
        </p>

        <fieldset :disabled="!canEdit || submitting" class="grid gap-4">
          <FormField id="ws-name" :label="t('settings.workspace.name')" :error="errors.name">
            <template #default="{ invalid, describedBy }">
              <Input
                id="ws-name"
                v-model="values.name"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>

          <div class="grid gap-4 sm:grid-cols-2">
            <FormField
              id="ws-currency"
              :label="t('settings.workspace.currency')"
              :error="errors.default_currency"
            >
              <template #default="{ invalid }">
                <NativeSelect
                  id="ws-currency"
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
              id="ws-timezone"
              :label="t('settings.workspace.timezone')"
              :error="errors.timezone"
            >
              <template #default="{ invalid }">
                <NativeSelect
                  id="ws-timezone"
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
        </fieldset>

        <div v-if="canEdit" class="flex justify-end">
          <Button type="submit" :disabled="submitting">
            {{ submitting ? t('common.saving') : t('common.save') }}
          </Button>
        </div>
      </form>
    </CardContent>
  </Card>
</template>
