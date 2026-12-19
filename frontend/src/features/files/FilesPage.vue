<script setup lang="ts">
import { FolderOpen, Search } from '@lucide/vue'
import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import { useCommissionsQuery } from '@/features/commissions/api'
import { formatBytes, useFilesQuery, useFileTagsQuery } from './api'
import FileGrid from './FileGrid.vue'
import FileUploader from './FileUploader.vue'

const { t } = useI18n()
const search = ref('')
const q = refDebounced(search, 300)
const kind = ref<'image' | 'other' | ''>('')
const commissionId = ref('')
const tag = ref('')
const page = ref(1)
watch([q, kind, commissionId, tag], () => (page.value = 1))

const files = useFilesQuery(() => ({
  q: q.value,
  kind: kind.value,
  commission_id: commissionId.value,
  tag: tag.value,
  page: page.value,
}))
const tags = useFileTagsQuery()
const commissions = useCommissionsQuery(() => ({ per_page: 100, archived: 'include' as const }))
const hasFilters = computed(() => !!q.value || !!kind.value || !!commissionId.value || !!tag.value)
</script>

<template>
  <div>
    <PageHeader :title="t('files.title')" :description="t('files.subtitle')">
      <span v-if="files.data.value" class="text-sm text-muted-foreground" data-testid="usage">
        {{
          t('files.usage', {
            files: files.data.value.usage.files,
            size: formatBytes(files.data.value.usage.bytes),
          })
        }}
      </span>
    </PageHeader>

    <FileUploader
      class="mb-4"
      :max-mb="files.data.value?.limits.max_upload_mb"
      :extensions="files.data.value?.limits.extensions"
    />

    <div class="mb-4 flex flex-wrap items-center gap-2">
      <div class="relative min-w-56 flex-1">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <Input
          v-model="search"
          type="search"
          class="pl-9"
          :placeholder="t('files.searchPlaceholder')"
          :aria-label="t('common.search')"
        />
      </div>
      <NativeSelect v-model="kind" :aria-label="t('files.info.type')">
        <NativeSelectOption value="">{{ t('files.allKinds') }}</NativeSelectOption>
        <NativeSelectOption value="image">{{ t('files.kinds.image') }}</NativeSelectOption>
        <NativeSelectOption value="other">{{ t('files.kinds.other') }}</NativeSelectOption>
      </NativeSelect>
      <NativeSelect v-model="commissionId" class="w-56" :aria-label="t('files.fields.commission')">
        <NativeSelectOption value="">{{ t('files.allCommissions') }}</NativeSelectOption>
        <NativeSelectOption v-for="c in commissions.data.value?.data" :key="c.id" :value="c.id">
          {{ c.title }}
        </NativeSelectOption>
      </NativeSelect>
      <NativeSelect
        v-if="tags.data.value?.length"
        v-model="tag"
        :aria-label="t('files.fields.tags')"
      >
        <NativeSelectOption value="">{{ t('files.allTags') }}</NativeSelectOption>
        <NativeSelectOption v-for="name in tags.data.value" :key="name" :value="name">
          {{ name }}
        </NativeSelectOption>
      </NativeSelect>
    </div>

    <QueryError v-if="files.isError.value" @retry="files.refetch()" />
    <div
      v-else-if="files.isPending.value"
      class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
      aria-busy="true"
    >
      <Skeleton v-for="n in 6" :key="n" class="aspect-square w-full" />
    </div>
    <template v-else-if="files.data.value">
      <EmptyState
        v-if="!files.data.value.data.length"
        :icon="FolderOpen"
        :title="hasFilters ? t('files.noResults') : t('files.emptyTitle')"
        :description="hasFilters ? undefined : t('files.emptyText')"
      />
      <template v-else>
        <FileGrid :items="files.data.value.data" />
        <PaginationBar v-model="page" :meta="files.data.value.meta" />
      </template>
    </template>
  </div>
</template>
