<script setup lang="ts">
import { Download, Trash2 } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { usePermissions } from '@/composables/usePermissions'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useClientOptionsQuery } from '@/features/clients/api'
import { useCommissionsQuery } from '@/features/commissions/api'
import { useSessionStore } from '@/stores/session'
import type { Commission, StoredFile } from '@/types/api'
import { formatDateTime } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { formatBytes, useDeleteFileMutation, useUpdateFileMutation } from './api'
import FileThumb from './FileThumb.vue'

// Prévia, dados e organização de um arquivo (nome, comissão, cliente, tags)
const props = defineProps<{ file: StoredFile | null }>()
const open = defineModel<boolean>('open', { required: true })
const { canDelete } = usePermissions()
const { t } = useI18n()
const session = useSessionStore()
const clients = useClientOptionsQuery()
const commissions = useCommissionsQuery(() => ({ per_page: 100, archived: 'include' as const }))
const update = useUpdateFileMutation()
const remove = useDeleteFileMutation()

const name = ref('')
const commissionId = ref('')
const clientId = ref('')
const tags = ref('')
const clientVisible = ref(false)
const confirmOpen = ref(false)

const commissionOptions = computed(() => {
  const list = [...(commissions.data.value?.data ?? [])]
  const linked = props.file?.commission
  if (linked && !list.some((c) => c.id === linked.id)) {
    list.unshift({ id: linked.id, title: linked.title } as Commission)
  }
  return list
})
const selectedCommission = computed(() =>
  commissionOptions.value.find((c) => c.id === commissionId.value),
)
watch(selectedCommission, (c) => {
  if (c?.client_id) clientId.value = c.client_id
})

watch(open, (isOpen) => {
  if (!isOpen || !props.file) return
  name.value = props.file.name
  commissionId.value = props.file.commission_id ?? ''
  clientId.value = props.file.client_id ?? ''
  tags.value = (props.file.tags ?? []).join(', ')
  clientVisible.value = props.file.client_visible
})

async function save() {
  if (!props.file) return
  try {
    await update.mutateAsync({
      id: props.file.id,
      input: {
        original_name: name.value.trim(),
        commission_id: commissionId.value || null,
        client_id: commissionId.value ? null : clientId.value || null,
        // Só vale com comissão: o portal mostra arquivos da comissão do link
        client_visible: !!commissionId.value && clientVisible.value,
        tags: tags.value
          .split(',')
          .map((tag) => tag.trim())
          .filter(Boolean),
      },
    })
    toast.success(t('files.saved'))
    open.value = false
  } catch (e) {
    notifyError(e)
  }
}

// Fecha a janela do arquivo antes de confirmar: duas janelas modais empilhadas bloqueiam o clique
function askDelete() {
  open.value = false
  confirmOpen.value = true
}

async function onDelete() {
  if (!props.file) return
  try {
    await remove.mutateAsync(props.file.id)
    toast.success(t('files.deleted'))
    confirmOpen.value = false
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent v-if="file" class="max-h-[90svh] overflow-y-auto sm:max-w-3xl">
      <DialogHeader>
        <DialogTitle class="truncate pr-6">{{ file.name }}</DialogTitle>
        <DialogDescription>{{ t('files.details') }}</DialogDescription>
      </DialogHeader>

      <div class="grid gap-5 md:grid-cols-[1fr_18rem]">
        <div class="grid content-start gap-3">
          <a
            v-if="file.preview_url"
            :href="file.preview_url"
            target="_blank"
            rel="noopener"
            class="overflow-hidden rounded-lg border border-border"
            :aria-label="t('files.openPreview', { name: file.name })"
          >
            <FileThumb :file="file" />
          </a>
          <FileThumb v-else :file="file" class="rounded-lg border border-border" />
          <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
            <dt class="text-muted-foreground">{{ t('files.info.type') }}</dt>
            <dd class="uppercase">{{ file.extension }}</dd>
            <dt class="text-muted-foreground">{{ t('files.info.size') }}</dt>
            <dd>{{ formatBytes(file.size) }}</dd>
            <template v-if="file.width">
              <dt class="text-muted-foreground">{{ t('files.info.dimensions') }}</dt>
              <dd>{{ file.width }} × {{ file.height }} px</dd>
            </template>
            <dt class="text-muted-foreground">{{ t('files.info.uploadedAt') }}</dt>
            <dd>{{ formatDateTime(file.created_at, session.currentWorkspace?.timezone) }}</dd>
            <template v-if="file.uploaded_by">
              <dt class="text-muted-foreground">{{ t('files.info.uploadedBy') }}</dt>
              <dd class="truncate">{{ file.uploaded_by }}</dd>
            </template>
          </dl>
        </div>

        <form id="file-form" class="grid content-start gap-4" @submit.prevent="save">
          <FormField id="file-name" :label="t('files.fields.name')">
            <Input id="file-name" v-model="name" maxlength="200" required />
          </FormField>
          <FormField id="file-commission" :label="t('files.fields.commission')" optional>
            <NativeSelect id="file-commission" v-model="commissionId" class="w-full">
              <NativeSelectOption value="">{{ t('files.fields.noCommission') }}</NativeSelectOption>
              <NativeSelectOption v-for="c in commissionOptions" :key="c.id" :value="c.id">
                {{ c.title }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField id="file-client" :label="t('files.fields.client')" optional>
            <NativeSelect
              id="file-client"
              v-model="clientId"
              class="w-full"
              :disabled="!!selectedCommission"
            >
              <NativeSelectOption value="">{{ t('files.fields.noClient') }}</NativeSelectOption>
              <NativeSelectOption v-for="c in clients.data.value" :key="c.id" :value="c.id">
                {{ c.name }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField
            id="file-tags"
            :label="t('files.fields.tags')"
            :hint="t('files.fields.tagsHint')"
            optional
          >
            <Input id="file-tags" v-model="tags" autocomplete="off" />
          </FormField>
          <div v-if="commissionId" class="flex items-start gap-2">
            <Checkbox id="file-client-visible" v-model="clientVisible" class="mt-0.5" />
            <div class="grid gap-0.5">
              <Label for="file-client-visible" class="font-normal">
                {{ t('files.fields.clientVisible') }}
              </Label>
              <span class="text-xs text-muted-foreground">
                {{ t('files.fields.clientVisibleHint') }}
              </span>
            </div>
          </div>
          <RouterLink
            v-if="file.commission"
            :to="{ name: 'commission-detail', params: { id: file.commission.id } }"
            class="text-xs text-primary-text hover:underline"
          >
            {{ file.commission.title }} →
          </RouterLink>
        </form>
      </div>

      <DialogFooter class="gap-2 sm:justify-between">
        <div class="flex gap-2">
          <Button variant="outline" as-child>
            <a :href="file.download_url" download>
              <Download />
              {{ t('files.download') }}
            </a>
          </Button>
          <Button v-if="canDelete" variant="ghost" class="text-destructive" @click="askDelete">
            <Trash2 />
            {{ t('common.delete') }}
          </Button>
        </div>
        <Button type="submit" form="file-form" :disabled="update.isPending.value">
          {{ update.isPending.value ? t('common.saving') : t('common.save') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>

  <ConfirmDialog
    v-model:open="confirmOpen"
    :title="t('files.deleteTitle', { name: file?.name ?? '' })"
    :description="t('files.deleteText')"
    :loading="remove.isPending.value"
    @confirm="onDelete"
  />
</template>
