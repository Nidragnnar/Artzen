<script setup lang="ts">
import { Label } from '@/components/ui/label'

// Rótulo + campo + dica/erro, com ids ligados para leitores de tela
defineProps<{
  id: string
  label: string
  error?: string
  hint?: string
  optional?: boolean
}>()
</script>

<template>
  <div class="grid gap-1.5">
    <Label :for="id">
      {{ label }}
      <span v-if="optional" class="font-normal text-muted-foreground">
        ({{ $t('common.optional') }})
      </span>
    </Label>
    <slot
      :invalid="!!error"
      :described-by="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
    />
    <p v-if="error" :id="`${id}-error`" class="text-xs text-destructive" role="alert">
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${id}-hint`" class="text-xs text-muted-foreground">{{ hint }}</p>
  </div>
</template>
