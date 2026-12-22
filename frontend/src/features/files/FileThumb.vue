<script setup lang="ts">
import { FileArchive, FileImage, FileText, File as FileIcon } from '@lucide/vue'
import { computed } from 'vue'
import type { StoredFile } from '@/types/api'

// Miniatura: imagem reduzida pelo link assinado (ADR 0019); outros tipos, ícone + extensão
const props = defineProps<{ file: StoredFile }>()
const icon = computed(
  () =>
    ({ zip: FileArchive, pdf: FileText, psd: FileImage, aseprite: FileImage, ase: FileImage })[
      props.file.extension
    ] ?? FileIcon,
)
</script>

<template>
  <div class="flex aspect-square items-center justify-center overflow-hidden bg-secondary/50">
    <img
      v-if="file.preview_url"
      :src="file.thumb_url ?? file.preview_url"
      :alt="file.name"
      loading="lazy"
      class="size-full object-contain [image-rendering:pixelated]"
    />
    <div v-else class="flex flex-col items-center gap-1 text-muted-foreground">
      <component :is="icon" class="size-8" aria-hidden="true" />
      <span class="text-xs font-medium uppercase">{{ file.extension }}</span>
    </div>
  </div>
</template>
