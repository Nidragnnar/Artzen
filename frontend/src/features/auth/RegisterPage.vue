<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { useZodForm } from '@/composables/useZodForm'
import { safeRedirect } from '@/router'
import { useSessionStore } from '@/stores/session'
import { registerSchema } from './schemas'

const { t } = useI18n()
const router = useRouter()
const route = useRoute()
const session = useSessionStore()

const { values, errors, formError, submitting, submit } = useZodForm(registerSchema(), {
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  workspace_name: '',
})

function onSubmit() {
  submit(async (data) => {
    await session.register({ ...data, workspace_name: data.workspace_name || undefined })
    toast.success(t('auth.register.welcome'))
    await router.replace(safeRedirect(route.query.redirect))
  })
}
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle class="text-xl">{{ t('auth.register.title') }}</CardTitle>
      <CardDescription>{{ t('auth.register.subtitle') }}</CardDescription>
    </CardHeader>
    <CardContent>
      <form class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
          role="alert"
        >
          {{ formError }}
        </p>

        <FormField id="name" :label="t('auth.fields.name')" :error="errors.name">
          <template #default="{ invalid, describedBy }">
            <Input
              id="name"
              v-model="values.name"
              autocomplete="name"
              autofocus
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <FormField id="email" :label="t('auth.fields.email')" :error="errors.email">
          <template #default="{ invalid, describedBy }">
            <Input
              id="email"
              v-model="values.email"
              type="email"
              autocomplete="email"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <FormField
          id="password"
          :label="t('auth.fields.password')"
          :error="errors.password"
          :hint="t('auth.passwordHint')"
        >
          <template #default="{ invalid, describedBy }">
            <Input
              id="password"
              v-model="values.password"
              type="password"
              autocomplete="new-password"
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

        <FormField
          id="workspace_name"
          :label="t('auth.fields.workspaceName')"
          :error="errors.workspace_name"
          :hint="t('auth.register.workspaceHint')"
          optional
        >
          <template #default="{ invalid, describedBy }">
            <Input
              id="workspace_name"
              v-model="values.workspace_name"
              :placeholder="t('auth.register.workspacePlaceholder')"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <Button type="submit" class="w-full" :disabled="submitting">
          {{ submitting ? t('auth.register.submitting') : t('auth.register.submit') }}
        </Button>

        <p class="text-center text-sm text-muted-foreground">
          {{ t('auth.register.haveAccount') }}
          <RouterLink
            :to="{ name: 'login', query: route.query }"
            class="font-medium text-primary-text underline-offset-4 hover:underline"
          >
            {{ t('auth.register.signIn') }}
          </RouterLink>
        </p>
      </form>
    </CardContent>
  </Card>
</template>
