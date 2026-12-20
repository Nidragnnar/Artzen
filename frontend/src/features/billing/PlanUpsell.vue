<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { Gem } from '@lucide/vue'
import { Button } from '@/components/ui/button'
import type { PlanFeature } from '@/types/api'

// Recurso de outro plano: explica e leva à página de planos
defineProps<{ feature: PlanFeature }>()
const { t } = useI18n()
</script>

<template>
  <div
    class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed p-3"
    :data-upsell="feature"
  >
    <p class="flex items-center gap-2 text-sm text-muted-foreground">
      <Gem class="size-4 shrink-0 text-primary-text" aria-hidden="true" />
      {{ t(`billing.upsell.${feature}`) }}
    </p>
    <Button size="sm" variant="outline" as-child>
      <RouterLink :to="{ name: 'plan' }">{{ t('billing.seePlans') }}</RouterLink>
    </Button>
  </div>
</template>
