<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { usePreferencesStore, type Theme } from '@/stores/preferences'
import WorkspaceSettingsForm from './WorkspaceSettingsForm.vue'

const { t } = useI18n()
const preferences = usePreferencesStore()

function onThemeChange(value: unknown) {
  preferences.theme = value as Theme
}
</script>

<template>
  <div class="mx-auto grid max-w-3xl gap-6">
    <div>
      <h2 class="text-2xl font-semibold tracking-tight">{{ t('settings.title') }}</h2>
      <p class="mt-1 text-sm text-muted-foreground">{{ t('settings.subtitle') }}</p>
    </div>

    <WorkspaceSettingsForm />

    <Card>
      <CardHeader>
        <CardTitle>{{ t('settings.preferences.title') }}</CardTitle>
        <CardDescription>{{ t('settings.preferences.description') }}</CardDescription>
      </CardHeader>
      <CardContent>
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
      </CardContent>
    </Card>
  </div>
</template>
