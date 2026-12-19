<script setup lang="ts">
import { RouterView } from 'vue-router'
import AppLogo from '@/components/shared/AppLogo.vue'
</script>

<template>
  <main class="flex min-h-svh flex-col items-center justify-center gap-8 px-4 py-10">
    <AppLogo class="text-lg" />
    <div class="w-full max-w-sm">
      <RouterView />
    </div>
    <p class="text-center text-xs text-muted-foreground">{{ $t('app.tagline') }}</p>
  </main>
</template>
