<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useZodForm } from '@/composables/useZodForm'
import { safeRedirect } from '@/router'
import { useSessionStore } from '@/stores/session'
import { loginSchema } from './schemas'

const { t } = useI18n()
const router = useRouter()
const route = useRoute()
const session = useSessionStore()

const { values, errors, formError, submitting, submit } = useZodForm(loginSchema(), {
  email: '',
  password: '',
  remember: false,
})

function onSubmit() {
  submit(async (data) => {
    await session.login(data)
    toast.success(t('auth.login.welcome', { name: session.user?.name.split(' ')[0] ?? '' }))
    await router.replace(safeRedirect(route.query.redirect))
  })
}
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle class="text-xl">{{ t('auth.login.title') }}</CardTitle>
      <CardDescription>{{ t('auth.login.subtitle') }}</CardDescription>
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

        <FormField id="password" :label="t('auth.fields.password')" :error="errors.password">
          <template #default="{ invalid, describedBy }">
            <Input
              id="password"
              v-model="values.password"
              type="password"
              autocomplete="current-password"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
            />
          </template>
        </FormField>

        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <Checkbox id="remember" v-model="values.remember" />
            <Label for="remember" class="font-normal">{{ t('auth.login.remember') }}</Label>
          </div>
          <RouterLink
            :to="{ name: 'forgot-password' }"
            class="text-sm font-medium text-primary-text underline-offset-4 hover:underline"
          >
            {{ t('auth.login.forgot') }}
          </RouterLink>
        </div>

        <Button type="submit" class="w-full" :disabled="submitting">
          {{ submitting ? t('auth.login.submitting') : t('auth.login.submit') }}
        </Button>

        <p class="text-center text-sm text-muted-foreground">
          {{ t('auth.login.noAccount') }}
          <RouterLink
            :to="{ name: 'register', query: route.query }"
            class="font-medium text-primary-text underline-offset-4 hover:underline"
          >
            {{ t('auth.login.createAccount') }}
          </RouterLink>
        </p>
      </form>
    </CardContent>
  </Card>
</template>
