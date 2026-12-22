<script setup lang="ts">
import { KeyRound, Mail, UserRound } from '@lucide/vue'
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { useZodForm } from '@/composables/useZodForm'
import { useSessionStore } from '@/stores/session'
import { notifyError } from '@/utils/notify'
import { cancelEmailChange, changeEmail, changePassword, updateProfile } from './api'
import { emailChangeSchema, passwordChangeSchema, profileSchema } from './schemas'
import { useResendVerification } from './useVerification'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { sending, resend } = useResendVerification()

const profile = useZodForm(profileSchema(), { name: session.user?.name ?? '' })
const email = useZodForm(emailChangeSchema(), { email: '', current_password: '' })
const password = useZodForm(passwordChangeSchema(), {
  current_password: '',
  password: '',
  password_confirmation: '',
})
const canceling = ref(false)

function onProfile() {
  profile.submit(async (data) => {
    session.user = await updateProfile(data.name)
    profile.values.name = session.user.name
    toast.success(t('account.profile.saved'))
  })
}

function onEmail() {
  email.submit(async (data) => {
    session.user = await changeEmail(data)
    email.values.email = ''
    email.values.current_password = ''
    toast.success(t('account.email.requested', { email: session.user.pending_email ?? '' }))
  })
}

async function onCancelEmail() {
  canceling.value = true
  try {
    session.user = await cancelEmailChange()
    toast.success(t('account.email.canceled'))
  } catch (e) {
    notifyError(e)
  } finally {
    canceling.value = false
  }
}

function onPassword() {
  password.submit(async (data) => {
    await changePassword(data)
    password.values.current_password = ''
    password.values.password = ''
    password.values.password_confirmation = ''
    toast.success(t('account.password.done'))
  })
}

// Volta do link de confirmação: ?email=verified|changed|invalid|expired|taken
onMounted(async () => {
  const result = route.query.email
  if (typeof result !== 'string') return
  const ok = result === 'verified' || result === 'changed'
  const known = ['verified', 'changed', 'invalid', 'expired', 'taken'].includes(result)
  if (known) {
    const message = t(`account.email.result.${result}`)
    if (ok) toast.success(message)
    else toast.error(message)
  }
  await router.replace({ query: {} })
  await session.refresh()
  profile.values.name = session.user?.name ?? ''
})
</script>

<template>
  <div class="mx-auto grid max-w-3xl gap-6">
    <PageHeader class="mb-0" :title="t('account.title')" :description="t('account.subtitle')" />

    <!-- Nome -->
    <Card>
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <UserRound class="size-4" aria-hidden="true" />
          {{ t('account.profile.title') }}
        </CardTitle>
        <CardDescription>{{ t('account.profile.description') }}</CardDescription>
      </CardHeader>
      <CardContent>
        <form class="grid max-w-md gap-4" novalidate @submit.prevent="onProfile">
          <FormField
            id="account-name"
            :label="t('auth.fields.name')"
            :error="profile.errors.value.name"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-name"
                v-model="profile.values.name"
                autocomplete="name"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <div>
            <Button type="submit" :disabled="profile.submitting.value">
              {{ t('account.profile.save') }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>

    <!-- E-mail -->
    <Card data-testid="account-email">
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <Mail class="size-4" aria-hidden="true" />
          {{ t('account.email.title') }}
        </CardTitle>
        <CardDescription>{{ t('account.email.description') }}</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-4">
        <div class="flex flex-wrap items-center gap-2">
          <span class="min-w-0 font-medium break-all" data-testid="account-current-email">{{
            session.user?.email
          }}</span>
          <Badge
            :variant="session.user?.email_verified ? 'secondary' : 'destructive'"
            data-testid="account-email-status"
          >
            {{
              session.user?.email_verified
                ? t('account.email.verified')
                : t('account.email.unverified')
            }}
          </Badge>
        </div>

        <div
          v-if="!session.user?.email_verified && !session.user?.pending_email"
          class="grid gap-2 rounded-md border border-warning/40 bg-warning/10 p-3 text-sm"
        >
          <p>{{ t('account.email.unverifiedHint') }}</p>
          <div>
            <Button size="sm" variant="outline" :disabled="sending" @click="resend">
              {{ t('account.email.resend') }}
            </Button>
          </div>
        </div>

        <div
          v-if="session.user?.pending_email"
          class="grid gap-2 rounded-md border border-border bg-muted/40 p-3 text-sm"
          data-testid="account-pending-email"
        >
          <p class="break-words">
            {{ t('account.email.pending', { email: session.user.pending_email }) }}
          </p>
          <div class="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" :disabled="sending" @click="resend">
              {{ t('account.email.resend') }}
            </Button>
            <Button size="sm" variant="ghost" :disabled="canceling" @click="onCancelEmail">
              {{ t('account.email.cancel') }}
            </Button>
          </div>
        </div>

        <form class="grid max-w-md gap-4" novalidate @submit.prevent="onEmail">
          <p class="text-sm font-medium">{{ t('account.email.change') }}</p>
          <FormField
            id="account-new-email"
            :label="t('account.email.newEmail')"
            :error="email.errors.value.email"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-new-email"
                v-model="email.values.email"
                type="email"
                autocomplete="email"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <FormField
            id="account-email-password"
            :label="t('auth.fields.currentPassword')"
            :error="email.errors.value.current_password"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-email-password"
                v-model="email.values.current_password"
                type="password"
                autocomplete="current-password"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <div>
            <Button type="submit" variant="outline" :disabled="email.submitting.value">
              {{ t('account.email.submit') }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>

    <!-- Senha -->
    <Card>
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <KeyRound class="size-4" aria-hidden="true" />
          {{ t('account.password.title') }}
        </CardTitle>
        <CardDescription>{{ t('account.password.description') }}</CardDescription>
      </CardHeader>
      <CardContent>
        <form class="grid max-w-md gap-4" novalidate @submit.prevent="onPassword">
          <!-- Campo oculto ajuda o gerenciador de senhas a saber de qual conta é -->
          <input
            type="email"
            :value="session.user?.email"
            autocomplete="username"
            class="hidden"
            readonly
          />
          <FormField
            id="account-current-password"
            :label="t('auth.fields.currentPassword')"
            :error="password.errors.value.current_password"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-current-password"
                v-model="password.values.current_password"
                type="password"
                autocomplete="current-password"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <FormField
            id="account-new-password"
            :label="t('auth.fields.newPassword')"
            :error="password.errors.value.password"
            :hint="t('auth.passwordHint')"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-new-password"
                v-model="password.values.password"
                type="password"
                autocomplete="new-password"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <FormField
            id="account-confirm-password"
            :label="t('auth.fields.passwordConfirmation')"
            :error="password.errors.value.password_confirmation"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="account-confirm-password"
                v-model="password.values.password_confirmation"
                type="password"
                autocomplete="new-password"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
              />
            </template>
          </FormField>
          <div>
            <Button type="submit" :disabled="password.submitting.value">
              {{ t('account.password.submit') }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  </div>
</template>
