<script setup lang="ts">
import { RouterLink } from 'vue-router'
import AppLogo from '@/components/shared/AppLogo.vue'
import { Button } from '@/components/ui/button'
</script>

<template>
  <main class="flex min-h-svh flex-col items-center justify-center gap-6 px-4 text-center">
    <AppLogo />
    <div>
      <p class="text-sm font-medium text-primary-text">404</p>
      <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ $t('errors.notFoundTitle') }}</h1>
      <p class="mt-2 text-sm text-muted-foreground">{{ $t('errors.notFoundText') }}</p>
    </div>
    <Button as-child>
      <RouterLink :to="{ name: 'overview' }">{{ $t('common.backHome') }}</RouterLink>
    </Button>
  </main>
</template>
