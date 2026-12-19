<script setup lang="ts">
import { Eye } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { StoredFile } from '@/types/api'
import { formatBytes } from './api'
import FileDialog from './FileDialog.vue'
import FileThumb from './FileThumb.vue'

// Grade de arquivos; clicar abre os detalhes
defineProps<{ items: StoredFile[]; small?: boolean }>()
const { t } = useI18n()
const selected = ref<StoredFile | null>(null)
const open = ref(false)

function show(file: StoredFile) {
  selected.value = file
  open.value = true
}
</script>

<template>
  <ul
    class="grid gap-3"
    :class="
      small
        ? 'grid-cols-3 sm:grid-cols-4'
        : 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6'
    "
    data-testid="file-grid"
  >
    <li v-for="file in items" :key="file.id">
      <button
        type="button"
        class="group w-full overflow-hidden rounded-lg border border-border bg-card text-left transition-colors hover:border-primary/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        @click="show(file)"
      >
        <div class="relative">
          <FileThumb :file="file" />
          <span
            v-if="file.client_visible"
            class="absolute top-1.5 right-1.5 flex items-center gap-1 rounded bg-background/85 px-1.5 py-0.5 text-[10px] font-medium text-primary-text"
            :title="t('files.clientVisibleBadge')"
          >
            <Eye class="size-3" aria-hidden="true" />
            <span :class="small ? 'sr-only' : ''">{{ t('files.clientVisibleBadge') }}</span>
          </span>
        </div>
        <div class="grid gap-0.5 p-2">
          <span class="truncate text-xs font-medium">{{ file.name }}</span>
          <span v-if="!small" class="truncate text-[11px] text-muted-foreground">
            {{ formatBytes(file.size) }}
            <template v-if="file.commission">· {{ file.commission.title }}</template>
          </span>
          <span v-if="!small && file.tags?.length" class="flex flex-wrap gap-1">
            <span
              v-for="tag in file.tags"
              :key="tag"
              class="rounded bg-secondary px-1.5 text-[10px] text-muted-foreground"
            >
              {{ tag }}
            </span>
          </span>
        </div>
      </button>
    </li>
  </ul>
  <FileDialog v-model:open="open" :file="selected" />
</template>
