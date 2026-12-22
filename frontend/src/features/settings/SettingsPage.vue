<script setup lang="ts">
import { Gem, ShieldCheck, UserRound, UsersRound } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { currentLocale, setLocale, type Locale } from '@/i18n'
import { usePreferencesStore, type Theme } from '@/stores/preferences'
import WorkspaceSettingsForm from './WorkspaceSettingsForm.vue'

const { t } = useI18n()
const preferences = usePreferencesStore()

function onThemeChange(value: unknown) {
  preferences.theme = value as Theme
}

const locale = ref<Locale>(currentLocale())
function onLocaleChange(value: unknown) {
  locale.value = value as Locale
  setLocale(locale.value)
}
</script>

<template>
  <div class="mx-auto grid max-w-3xl gap-6">
    <div>
      <h2 class="text-2xl font-semibold tracking-tight">{{ t('settings.title') }}</h2>
      <p class="mt-1 text-sm text-muted-foreground">{{ t('settings.subtitle') }}</p>
    </div>

    <WorkspaceSettingsForm />

    <!-- Atalhos: equipe e plano têm página própria -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <RouterLink :to="{ name: 'team' }" class="group" data-testid="settings-team">
        <Card class="h-full gap-1 py-4 transition-colors group-hover:border-primary/40">
          <CardHeader class="px-4">
            <CardTitle class="flex items-center gap-2 text-base">
              <UsersRound class="size-4" aria-hidden="true" />
              {{ t('team.title') }}
            </CardTitle>
            <CardDescription>{{ t('team.subtitle') }}</CardDescription>
          </CardHeader>
        </Card>
      </RouterLink>
      <RouterLink :to="{ name: 'plan' }" class="group">
        <Card class="h-full gap-1 py-4 transition-colors group-hover:border-primary/40">
          <CardHeader class="px-4">
            <CardTitle class="flex items-center gap-2 text-base">
              <Gem class="size-4" aria-hidden="true" />
              {{ t('billing.title') }}
            </CardTitle>
            <CardDescription>{{ t('billing.subtitle') }}</CardDescription>
          </CardHeader>
        </Card>
      </RouterLink>
      <RouterLink :to="{ name: 'account' }" class="group" data-testid="settings-account">
        <Card class="h-full gap-1 py-4 transition-colors group-hover:border-primary/40">
          <CardHeader class="px-4">
            <CardTitle class="flex items-center gap-2 text-base">
              <UserRound class="size-4" aria-hidden="true" />
              {{ t('account.title') }}
            </CardTitle>
            <CardDescription>{{ t('account.shortcut') }}</CardDescription>
          </CardHeader>
        </Card>
      </RouterLink>
      <RouterLink :to="{ name: 'privacy' }" class="group" data-testid="settings-privacy">
        <Card class="h-full gap-1 py-4 transition-colors group-hover:border-primary/40">
          <CardHeader class="px-4">
            <CardTitle class="flex items-center gap-2 text-base">
              <ShieldCheck class="size-4" aria-hidden="true" />
              {{ t('privacy.title') }}
            </CardTitle>
            <CardDescription>{{ t('privacy.shortcut') }}</CardDescription>
          </CardHeader>
        </Card>
      </RouterLink>
    </div>

    <Card>
      <CardHeader>
        <CardTitle>{{ t('settings.preferences.title') }}</CardTitle>
        <CardDescription>{{ t('settings.preferences.description') }}</CardDescription>
      </CardHeader>
      <CardContent>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="grid max-w-xs gap-1.5">
            <Label for="theme">{{ t('settings.preferences.theme') }}</Label>
            <NativeSelect
              id="theme"
              class="w-full"
              :model-value="preferences.theme"
              @update:model-value="onThemeChange"
            >
              <NativeSelectOption value="dark">{{ t('layout.themeDark') }}</NativeSelectOption>
              <NativeSelectOption value="light">{{ t('layout.themeLight') }}</NativeSelectOption>
            </NativeSelect>
          </div>
          <div class="grid max-w-xs gap-1.5">
            <Label for="language">{{ t('settings.preferences.language') }}</Label>
            <NativeSelect
              id="language"
              class="w-full"
              data-testid="language-select"
              :model-value="locale"
              @update:model-value="onLocaleChange"
            >
              <!-- Nome de cada idioma escrito nele mesmo -->
              <NativeSelectOption value="pt-BR">Português (Brasil)</NativeSelectOption>
              <NativeSelectOption value="en">English</NativeSelectOption>
            </NativeSelect>
          </div>
        </div>
      </CardContent>
    </Card>
  </div>
</template>
