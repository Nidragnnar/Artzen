<script setup lang="ts">
import { MailCheck } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { useZodForm } from '@/composables/useZodForm'
import { authApi } from '@/services/auth'
import { forgotSchema } from './schemas'

const { t } = useI18n()
const { values, errors, formError, submitting, submit } = useZodForm(forgotSchema(), { email: '' })
// Mensagem do servidor: igual com ou sem conta
const sent = ref<string | null>(null)

function onSubmit() {
  submit(async (data) => {
    sent.value = await authApi.forgotPassword(data.email)
  })
}
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle class="text-xl">{{ t('auth.forgot.title') }}</CardTitle>
      <CardDescription>{{ t('auth.forgot.subtitle') }}</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-4">
      <div
        v-if="sent"
        class="flex gap-3 rounded-md border bg-muted/40 p-3 text-sm"
        role="status"
        data-testid="forgot-sent"
      >
        <MailCheck class="mt-0.5 size-4 shrink-0 text-primary-text" aria-hidden="true" />
        <div>
          <p class="font-medium">{{ t('auth.forgot.sentTitle') }}</p>
          <p class="text-muted-foreground">{{ sent }}</p>
        </div>
      </div>

      <form v-else class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
          role="alert"
        >
          {{ formError }}
        </p>
        <FormField id="email" :label="t('auth.fields.email')" :error="errors.email">
          <template #default="{ invalid, describedBy }">
            <Input
              id="email"
              v-model="values.email"
              type="email"
              autocomplete="email"
              autofocus
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
        <Button type="submit" class="w-full" :disabled="submitting">
          {{ submitting ? t('auth.forgot.submitting') : t('auth.forgot.submit') }}
        </Button>
      </form>

      <p class="text-center text-sm">
        <RouterLink
          :to="{ name: 'login' }"
          class="font-medium text-primary-text underline-offset-4 hover:underline"
        >
          {{ t('auth.forgot.back') }}
        </RouterLink>
      </p>
    </CardContent>
  </Card>
</template>
