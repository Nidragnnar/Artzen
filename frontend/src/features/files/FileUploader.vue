<script setup lang="ts">
import { Upload } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { Progress } from '@/components/ui/progress'
import { ApiError } from '@/services/http'
import type { StoredFile } from '@/types/api'
import { useUploadFileMutation } from './api'

// Área de arrastar e soltar (ou clicar) que envia um arquivo por vez, com progresso
const props = defineProps<{
  commissionId?: string
  clientId?: string
  maxMb?: number
  extensions?: string[]
  compact?: boolean
}>()
// Avisa cada arquivo enviado (o seletor do portfólio já marca a imagem nova)
const emit = defineEmits<{ uploaded: [file: StoredFile] }>()
const { t } = useI18n()
const upload = useUploadFileMutation()
const input = ref<HTMLInputElement | null>(null)
const dragging = ref(false)
const current = ref<{ name: string; percent: number } | null>(null)

async function send(files: FileList | File[]) {
  let sent = 0
  for (const file of Array.from(files)) {
    if (props.maxMb && file.size > props.maxMb * 1024 * 1024) {
      toast.error(t('files.tooBig', { name: file.name, mb: props.maxMb }))
      continue
    }
    current.value = { name: file.name, percent: 0 }
    try {
      const stored = await upload.mutateAsync({
        file,
        data: { commission_id: props.commissionId, client_id: props.clientId },
        onProgress: (percent) => current.value && (current.value.percent = percent),
      })
      emit('uploaded', stored)
      sent++
    } catch (e) {
      const error =
        e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : String(e)
      toast.error(t('files.uploadFailed', { name: file.name, error }))
    }
  }
  current.value = null
  if (sent) toast.success(t('files.uploaded', { n: sent }, sent))
  if (input.value) input.value.value = ''
}

function onDrop(event: DragEvent) {
  dragging.value = false
  if (event.dataTransfer?.files.length) send(event.dataTransfer.files)
}
</script>

<template>
  <div>
    <button
      type="button"
      class="flex w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border text-center transition-colors hover:border-primary/60 hover:bg-secondary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60"
      :class="[compact ? 'px-3 py-4' : 'px-4 py-8', { 'border-primary bg-primary/5': dragging }]"
      :disabled="!!current"
      data-testid="file-dropzone"
      @click="input?.click()"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="onDrop"
    >
      <Upload class="size-5 text-muted-foreground" aria-hidden="true" />
      <span class="text-sm font-medium">
        {{ dragging ? t('files.dropHere') : t('files.upload') }}
      </span>
      <span v-if="extensions" class="text-xs text-muted-foreground">
        {{ t('files.dropHint', { types: extensions.join(', ').toUpperCase(), mb: maxMb }) }}
      </span>
    </button>
    <input
      ref="input"
      type="file"
      class="hidden"
      multiple
      :accept="extensions?.map((e) => `.${e}`).join(',')"
      data-testid="file-input"
      @change="input?.files && send(input.files)"
    />
    <div v-if="current" class="mt-2 grid gap-1" aria-live="polite">
      <p class="truncate text-xs text-muted-foreground">
        {{ t('files.uploading', { name: current.name }) }} {{ current.percent }}%
      </p>
      <Progress :model-value="current.percent" class="h-1.5" />
    </div>
  </div>
</template>
