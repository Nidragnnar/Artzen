<script setup lang="ts">
import { Eye, EyeOff, Trash2 } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { Textarea } from '@/components/ui/textarea'
import type { CommissionUpdate } from '@/types/api'
import { formatDateTime } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import {
  useAddUpdateMutation,
  useCommissionUpdatesQuery,
  useDeleteUpdateMutation,
  useUpdateVisibilityMutation,
} from './api'

// Linha do tempo da comissão: notas, progresso e mudanças de status
const props = defineProps<{ commissionId: string; timeZone?: string; disabled?: boolean }>()
const { t } = useI18n()
const updates = useCommissionUpdatesQuery(() => props.commissionId)
const add = useAddUpdateMutation()
const remove = useDeleteUpdateMutation()
const visibility = useUpdateVisibilityMutation()

const body = ref('')
const progress = ref<string>('')
const visible = ref(false)
const error = ref<string | null>(null)

async function onSubmit() {
  error.value = null
  const text = body.value.trim()
  const percent = progress.value === '' ? null : Number(progress.value)
  if (!text && percent === null) {
    error.value = t('commissions.updates.needContent')
    return
  }
  if (percent !== null && (!Number.isInteger(percent) || percent < 0 || percent > 100)) {
    error.value = t('commissions.updates.progress')
    return
  }
  try {
    await add.mutateAsync({
      id: props.commissionId,
      body: text || null,
      progress_percent: percent,
      visible_to_client: visible.value,
    })
    body.value = ''
    progress.value = ''
    visible.value = false
    toast.success(t('commissions.updates.added'))
  } catch (e) {
    notifyError(e)
  }
}

// Mudança de status sempre aparece no portal; o que se controla é a nota que vai junto
const canToggle = (u: CommissionUpdate) => u.type !== 'status_change' || !!u.body

async function toggle(update: CommissionUpdate) {
  try {
    await visibility.mutateAsync({
      id: props.commissionId,
      updateId: update.id,
      visible: !update.visible_to_client,
    })
    toast.success(
      t(update.visible_to_client ? 'commissions.updates.hidden' : 'commissions.updates.shown'),
    )
  } catch (e) {
    notifyError(e)
  }
}

async function onDelete(update: CommissionUpdate) {
  try {
    await remove.mutateAsync({ id: props.commissionId, updateId: update.id })
    toast.success(t('commissions.updates.deleted'))
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <div class="grid gap-4">
    <form v-if="!disabled" class="grid gap-2" novalidate @submit.prevent="onSubmit">
      <Label for="update-body" class="sr-only">{{ t('commissions.updates.title') }}</Label>
      <Textarea
        id="update-body"
        v-model="body"
        rows="2"
        :placeholder="t('commissions.updates.placeholder')"
      />
      <div class="flex flex-wrap items-end gap-2">
        <div class="grid gap-1">
          <Label for="update-progress" class="text-xs text-muted-foreground">
            {{ t('commissions.updates.progress') }}
          </Label>
          <Input
            id="update-progress"
            v-model="progress"
            type="number"
            min="0"
            max="100"
            step="5"
            class="w-28"
          />
        </div>
        <div class="flex items-center gap-2 pb-2">
          <Checkbox id="update-visible" v-model="visible" />
          <Label for="update-visible" class="text-xs font-normal">
            {{ t('commissions.updates.visibleToClient') }}
          </Label>
        </div>
        <Button type="submit" size="sm" class="ml-auto" :disabled="add.isPending.value">
          {{ add.isPending.value ? t('commissions.updates.adding') : t('commissions.updates.add') }}
        </Button>
      </div>
      <p v-if="error" class="text-xs text-destructive" role="alert">{{ error }}</p>
    </form>

    <div v-if="updates.isPending.value" class="grid gap-2">
      <Skeleton v-for="n in 2" :key="n" class="h-12 w-full" />
    </div>
    <p v-else-if="!updates.data.value?.length" class="text-sm text-muted-foreground">
      {{ t('commissions.updates.empty') }}
    </p>
    <ol v-else class="grid gap-3" data-testid="commission-updates">
      <li
        v-for="u in updates.data.value"
        :key="u.id"
        class="group rounded-lg border border-border p-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 text-sm">
            <p v-if="u.type === 'status_change'" class="font-medium">
              {{
                t('commissions.updates.statusChange', {
                  from: t(`commissionStatus.${u.from_status}`),
                  to: t(`commissionStatus.${u.to_status}`),
                })
              }}
            </p>
            <p v-if="u.progress_percent !== null" class="font-medium text-primary-text">
              {{ t('commissions.updates.progressValue', { n: u.progress_percent }) }}
            </p>
            <p v-if="u.body" class="whitespace-pre-line">{{ u.body }}</p>
          </div>
          <div v-if="!disabled" class="flex shrink-0 gap-1">
            <Button
              v-if="canToggle(u)"
              variant="ghost"
              size="icon-sm"
              :class="
                u.visible_to_client ? 'text-primary-text' : 'opacity-60 group-hover:opacity-100'
              "
              :aria-label="
                t(u.visible_to_client ? 'commissions.updates.hide' : 'commissions.updates.show')
              "
              :aria-pressed="u.visible_to_client"
              :title="
                t(u.visible_to_client ? 'commissions.updates.hide' : 'commissions.updates.show')
              "
              :disabled="visibility.isPending.value"
              @click="toggle(u)"
            >
              <Eye v-if="u.visible_to_client" />
              <EyeOff v-else />
            </Button>
            <Button
              v-if="u.type !== 'status_change'"
              variant="ghost"
              size="icon-sm"
              class="opacity-60 group-hover:opacity-100"
              :aria-label="t('commissions.updates.delete')"
              @click="onDelete(u)"
            >
              <Trash2 />
            </Button>
          </div>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">
          {{ formatDateTime(u.created_at, timeZone) }}
          <template v-if="u.author">· {{ u.author.name }}</template>
          <template v-if="u.visible_to_client"
            >· {{ t('commissions.updates.clientSees') }}</template
          >
        </p>
      </li>
    </ol>
  </div>
</template>
