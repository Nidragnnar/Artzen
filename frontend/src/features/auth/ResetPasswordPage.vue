<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { useZodForm } from '@/composables/useZodForm'
import { authApi } from '@/services/auth'
import { useSessionStore } from '@/stores/session'
import { resetSchema } from './schemas'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()

// Token e e-mail vêm do link do e-mail
const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''))
const email = computed(() => (typeof route.query.email === 'string' ? route.query.email : ''))

const { values, errors, formError, submitting, submit } = useZodForm(resetSchema(), {
  password: '',
  password_confirmation: '',
})
// Erro do link (token inválido ou vencido) aparece acima do formulário
const linkError = computed(() => (errors.value as Record<string, string>).token ?? null)

function onSubmit() {
  submit(async (data) => {
    const message = await authApi.resetPassword({ token: token.value, email: email.value, ...data })
    // Com a senha nova, a sessão aberta neste navegador deixa de valer
    if (session.isAuthenticated) session.clear()
    toast.success(message)
    await router.replace({ name: 'login' })
  })
}
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle class="text-xl">{{ t('auth.reset.title') }}</CardTitle>
      <CardDescription v-if="token && email">{{
        t('auth.reset.subtitle', { email })
      }}</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-4">
      <p
        v-if="!token || !email || linkError || formError"
        class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        role="alert"
        data-testid="reset-error"
      >
        {{ linkError ?? formError ?? t('auth.reset.missing') }}
        <RouterLink
          :to="{ name: 'forgot-password' }"
          class="ml-1 font-medium underline underline-offset-4"
        >
          {{ t('auth.reset.requestNew') }}
        </RouterLink>
      </p>

      <form v-if="token && email" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <!-- Campo oculto ajuda o gerenciador de senhas a salvar para a conta certa -->
        <input type="email" :value="email" autocomplete="username" class="hidden" readonly />
        <FormField
          id="password"
          :label="t('auth.fields.newPassword')"
          :error="errors.password"
          :hint="t('auth.passwordHint')"
        >
          <template #default="{ invalid, describedBy }">
            <Input
              id="password"
              v-model="values.password"
              type="password"
              autocomplete="new-password"
              autofocus
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
        <FormField
          id="password_confirmation"
          :label="t('auth.fields.passwordConfirmation')"
          :error="errors.password_confirmation"
        >
          <template #default="{ invalid, describedBy }">
            <Input
              id="password_confirmation"
              v-model="values.password_confirmation"
              type="password"
              autocomplete="new-password"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>
        <Button type="submit" class="w-full" :disabled="submitting">
          {{ submitting ? t('auth.reset.submitting') : t('auth.reset.submit') }}
        </Button>
      </form>
    </CardContent>
  </Card>
</template>
