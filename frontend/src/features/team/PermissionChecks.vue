<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import type { WorkspacePermission } from '@/types/api'

// Caixas das permissões de um integrante (administrador tem todas, então não aparecem)
const props = defineProps<{ idPrefix: string; disabled?: boolean }>()
const model = defineModel<WorkspacePermission[]>({ required: true })
const { t } = useI18n()
const ALL: WorkspacePermission[] = ['finance', 'portfolio', 'delete']

function toggle(p: WorkspacePermission, on: boolean | 'indeterminate') {
  model.value = on === true ? [...new Set([...model.value, p])] : model.value.filter((x) => x !== p)
}
</script>

<template>
  <fieldset class="grid gap-2" :disabled="props.disabled">
    <legend class="mb-1 text-sm font-medium">{{ t('team.permissions.title') }}</legend>
    <div v-for="p in ALL" :key="p" class="flex items-start gap-2">
      <Checkbox
        :id="`${idPrefix}-${p}`"
        :model-value="model.includes(p)"
        :disabled="props.disabled"
        :data-permission="p"
        @update:model-value="toggle(p, $event)"
      />
      <div class="grid gap-0.5 leading-none">
        <Label :for="`${idPrefix}-${p}`">{{ t(`team.permissions.${p}`) }}</Label>
        <p class="text-xs text-muted-foreground">{{ t(`team.permissions.${p}Hint`) }}</p>
      </div>
    </div>
  </fieldset>
</template>
