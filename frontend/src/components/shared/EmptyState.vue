<script setup lang="ts">
import type { Component } from 'vue'

// Estado vazio com ícone, explicação e ação opcional
defineProps<{ icon: Component; title: string; description?: string }>()
</script>

<template>
  <div
    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border px-6 py-12 text-center"
  >
    <div class="flex size-10 items-center justify-center rounded-full bg-secondary">
      <component :is="icon" class="size-5 text-muted-foreground" />
    </div>
    <div>
      <p class="font-medium">{{ title }}</p>
      <p v-if="description" class="mt-1 max-w-sm text-sm text-muted-foreground">
        {{ description }}
      </p>
    </div>
    <slot />
  </div>
</template>
