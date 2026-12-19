<script setup lang="ts">
import { Check, ImageOff } from '@lucide/vue'
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'
import { useFilesQuery } from '@/features/files/api'
import FileThumb from '@/features/files/FileThumb.vue'
import FileUploader from '@/features/files/FileUploader.vue'
import type { StoredFile } from '@/types/api'

// Escolhe imagens da biblioteca (ou envia novas na hora) para o portfólio
const props = defineProps<{ title: string; multiple?: boolean; initial?: StoredFile[] }>()
const emit = defineEmits<{ pick: [files: StoredFile[]] }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()

// Só tipos que o navegador mostra (PSD não serve para a página pública)
const IMAGE_TYPES = ['png', 'jpg', 'jpeg', 'gif', 'webp']
const q = ref('')
const page = ref(1)
const chosen = ref<StoredFile[]>([])
const files = useFilesQuery(() => ({
  kind: 'image' as const,
  q: q.value,
  page: page.value,
  per_page: 24,
}))

watch(open, (isOpen) => {
  if (!isOpen) return
  chosen.value = [...(props.initial ?? [])]
  q.value = ''
  page.value = 1
})
watch(q, () => (page.value = 1))

const isChosen = (f: StoredFile) => chosen.value.some((c) => c.id === f.id)

function toggle(file: StoredFile) {
  if (!props.multiple) {
    chosen.value = [file]
    return
  }
  chosen.value = isChosen(file)
    ? chosen.value.filter((c) => c.id !== file.id)
    : [...chosen.value, file]
}

function onUploaded(file: StoredFile) {
  if (!file.is_image) return
  if (props.multiple) {
    if (!isChosen(file)) chosen.value = [...chosen.value, file]
  } else {
    chosen.value = [file]
  }
}

function confirm() {
  emit('pick', chosen.value)
  open.value = false
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-3xl" data-testid="image-picker">
      <DialogHeader>
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription>
          {{ multiple ? t('portfolio.picker.multiple') : t('portfolio.picker.single') }}
        </DialogDescription>
      </DialogHeader>

      <FileUploader
        compact
        :extensions="IMAGE_TYPES"
        :max-mb="files.data.value?.limits.max_upload_mb"
        @uploaded="onUploaded"
      />
      <Input
        v-model="q"
        type="search"
        :placeholder="t('portfolio.picker.search')"
        :aria-label="t('portfolio.picker.search')"
      />

      <div v-if="files.isPending.value" class="grid grid-cols-3 gap-3 sm:grid-cols-5">
        <Skeleton v-for="n in 10" :key="n" class="aspect-square" />
      </div>
      <div
        v-else-if="!files.data.value?.data.length"
        class="flex flex-col items-center gap-2 py-8 text-sm text-muted-foreground"
      >
        <ImageOff class="size-6" aria-hidden="true" />
        {{ t('portfolio.picker.empty') }}
      </div>
      <ul v-else class="grid grid-cols-3 gap-3 sm:grid-cols-5">
        <li v-for="file in files.data.value.data" :key="file.id">
          <button
            type="button"
            class="relative w-full overflow-hidden rounded-lg border-2 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="isChosen(file) ? 'border-primary' : 'border-transparent hover:border-border'"
            :aria-pressed="isChosen(file)"
            :aria-label="file.name"
            @click="toggle(file)"
          >
            <FileThumb :file="file" />
            <span
              v-if="isChosen(file)"
              class="absolute top-1.5 right-1.5 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground"
            >
              <Check class="size-3.5" aria-hidden="true" />
            </span>
            <span class="block truncate px-1 py-1 text-left text-[11px]">{{ file.name }}</span>
          </button>
        </li>
      </ul>
      <PaginationBar
        v-if="files.data.value && files.data.value.meta.last_page > 1"
        v-model="page"
        :meta="files.data.value.meta"
      />

      <DialogFooter>
        <Button variant="outline" @click="open = false">{{ t('common.cancel') }}</Button>
        <Button :disabled="!chosen.length" data-testid="picker-confirm" @click="confirm">
          {{
            multiple
              ? t('portfolio.picker.confirmMany', { n: chosen.length }, chosen.length)
              : t('portfolio.picker.confirm')
          }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
