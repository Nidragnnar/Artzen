<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useAssigneeOptions } from './api'

// Escolha do responsável (formulário) ou filtro por responsável (listas)
const props = defineProps<{
  id?: string
  filter?: boolean
}>()
const model = defineModel<string>({ required: true })
const { t } = useI18n()
const { people } = useAssigneeOptions()
</script>

<template>
  <NativeSelect
    :id="props.id"
    v-model="model"
    :class="props.filter ? 'w-56' : 'w-full'"
    :aria-label="props.filter ? t('assignee.label') : undefined"
    data-testid="assignee-select"
  >
    <template v-if="props.filter">
      <NativeSelectOption value="">{{ t('assignee.all') }}</NativeSelectOption>
      <NativeSelectOption value="me">{{ t('assignee.mine') }}</NativeSelectOption>
      <NativeSelectOption value="none">{{ t('assignee.none') }}</NativeSelectOption>
    </template>
    <NativeSelectOption v-else value="">{{ t('assignee.nobody') }}</NativeSelectOption>
    <NativeSelectOption v-for="p in people" :key="p.id" :value="p.id">
      {{ p.is_me ? t('assignee.me', { name: p.name }) : p.name }}
    </NativeSelectOption>
  </NativeSelect>
</template>
