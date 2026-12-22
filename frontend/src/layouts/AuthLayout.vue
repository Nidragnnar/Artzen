<script setup lang="ts">
import { RouterView } from 'vue-router'
import AppLogo from '@/components/shared/AppLogo.vue'
import { LOCALES, localeRef, setLocale } from '@/i18n'

// Troca de idioma já na entrada, antes de ter conta (ADR 0019)
const names: Record<string, string> = { 'pt-BR': 'Português', en: 'English' }
</script>

<template>
  <main class="flex min-h-svh flex-col items-center justify-center gap-8 px-4 py-10">
    <AppLogo class="text-lg" />
    <div class="w-full max-w-sm">
      <RouterView />
    </div>
    <p class="text-center text-xs text-muted-foreground">{{ $t('app.tagline') }}</p>
    <nav class="flex gap-3 text-xs" aria-label="Idioma / Language" data-testid="auth-language">
      <button
        v-for="code in LOCALES"
        :key="code"
        type="button"
        class="rounded px-1 underline-offset-4 hover:underline"
        :class="localeRef === code ? 'font-medium text-foreground' : 'text-muted-foreground'"
        :aria-pressed="localeRef === code"
        :lang="code"
        @click="setLocale(code)"
      >
        {{ names[code] }}
      </button>
    </nav>
  </main>
</template>
