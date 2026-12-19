<script setup lang="ts">
// Marca do produto: quadrado em pixel + nome
</script>

<template>
  <span class="inline-flex items-center gap-2 font-semibold tracking-tight">
    <span
      class="grid size-7 shrink-0 grid-cols-2 gap-0.5 rounded-md bg-brand p-1.5"
      aria-hidden="true"
    >
      <span class="rounded-[1px] bg-white" />
      <span class="rounded-[1px] bg-white/50" />
      <span class="rounded-[1px] bg-white/50" />
      <span class="rounded-[1px] bg-white" />
    </span>
    <span class="truncate">{{ $t('app.name') }}</span>
  </span>
</template>
