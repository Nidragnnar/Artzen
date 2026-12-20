<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import { CircleCheck, Circle, X } from '@lucide/vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { useDismissOnboardingMutation } from '@/features/billing/api'
import type { Onboarding, OnboardingStepKey } from '@/types/api'
import { notifyError } from '@/utils/notify'

// Primeiros passos: cada item some sozinho quando o dado real existe
const props = defineProps<{ onboarding: Onboarding; canDismiss: boolean }>()
const { t } = useI18n()
const dismiss = useDismissOnboardingMutation()

const ROUTES: Record<OnboardingStepKey, string> = {
  client: 'clients',
  commission: 'commissions',
  payment: 'finance',
  file: 'files',
  portfolio: 'portfolio',
}

const done = computed(() => props.onboarding.steps.filter((s) => s.done).length)
const total = computed(() => props.onboarding.steps.length)
// Próximo passo pendente em destaque
const next = computed(() => props.onboarding.steps.find((s) => !s.done)?.key)

async function onDismiss() {
  try {
    await dismiss.mutateAsync()
    toast.success(t('onboarding.dismissed'))
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <Card data-testid="onboarding">
    <CardHeader class="flex flex-row items-start justify-between gap-4">
      <div class="grid gap-1">
        <CardTitle>{{ t('onboarding.title') }}</CardTitle>
        <CardDescription>{{ t('onboarding.description') }}</CardDescription>
      </div>
      <Button
        v-if="canDismiss"
        variant="ghost"
        size="sm"
        :disabled="dismiss.isPending.value"
        data-testid="onboarding-dismiss"
        @click="onDismiss"
      >
        <X />
        {{ t('onboarding.dismiss') }}
      </Button>
    </CardHeader>
    <CardContent class="grid gap-4">
      <div class="grid gap-1.5">
        <p class="text-xs text-muted-foreground tabular-nums">
          {{ t('onboarding.progress', { done, total }) }}
        </p>
        <Progress
          :model-value="(done / total) * 100"
          class="h-1.5"
          :aria-label="t('onboarding.title')"
        />
      </div>
      <ol class="grid gap-1 sm:grid-cols-2 lg:grid-cols-5">
        <li
          v-for="step in onboarding.steps"
          :key="step.key"
          :data-step="step.key"
          :data-done="step.done"
          class="flex items-start gap-2 rounded-lg p-2"
          :class="{ 'bg-secondary': step.key === next }"
        >
          <CircleCheck
            v-if="step.done"
            class="mt-0.5 size-4 shrink-0 text-success"
            :aria-label="t('columns.done')"
          />
          <Circle v-else class="mt-0.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          <div class="grid min-w-0 gap-0.5">
            <span class="text-sm" :class="{ 'text-muted-foreground line-through': step.done }">
              {{ t(`onboarding.steps.${step.key}.title`) }}
            </span>
            <RouterLink
              v-if="!step.done"
              :to="{ name: ROUTES[step.key] }"
              class="text-xs text-primary-text hover:underline"
            >
              {{ t(`onboarding.steps.${step.key}.action`) }}
            </RouterLink>
          </div>
        </li>
      </ol>
    </CardContent>
  </Card>
</template>
