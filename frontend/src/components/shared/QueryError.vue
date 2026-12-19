<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'

// Falha ao carregar dados, com botão para tentar de novo
defineProps<{ message?: string }>()
defineEmits<{ retry: [] }>()
const { t } = useI18n()
</script>

<template>
  <div
    role="alert"
    class="flex flex-col items-start gap-3 rounded-lg border border-destructive/40 bg-destructive/10 p-4"
  >
    <p class="text-sm text-destructive">{{ message ?? t('common.loadError') }}</p>
    <Button variant="outline" size="sm" @click="$emit('retry')">{{ t('common.retry') }}</Button>
  </div>
</template>
