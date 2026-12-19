<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import type { PageMeta } from '@/types/api'

// Navegação entre páginas de uma lista paginada
defineProps<{ meta: PageMeta }>()
const page = defineModel<number>({ required: true })
const { t } = useI18n()
</script>

<template>
  <div class="mt-4 flex items-center justify-between gap-4 text-sm text-muted-foreground">
    <span>{{ t('common.total', meta.total) }}</span>
    <div v-if="meta.last_page > 1" class="flex items-center gap-2">
      <span>{{ t('common.pageOf', { page: meta.current_page, last: meta.last_page }) }}</span>
      <Button
        variant="outline"
        size="icon-sm"
        :aria-label="t('common.previous')"
        :disabled="meta.current_page <= 1"
        @click="page = meta.current_page - 1"
      >
        <ChevronLeft />
      </Button>
      <Button
        variant="outline"
        size="icon-sm"
        :aria-label="t('common.next')"
        :disabled="meta.current_page >= meta.last_page"
        @click="page = meta.current_page + 1"
      >
        <ChevronRight />
      </Button>
    </div>
  </div>
</template>
