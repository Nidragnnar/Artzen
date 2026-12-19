<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { useFilesQuery } from './api'
import FileGrid from './FileGrid.vue'
import FileUploader from './FileUploader.vue'

// Arquivos ligados a uma comissão ou cliente, com envio direto
const props = defineProps<{ commissionId?: string; clientId?: string; upload?: boolean }>()
const { t } = useI18n()
const files = useFilesQuery(() => ({
  commission_id: props.commissionId,
  client_id: props.clientId,
  per_page: 12,
}))
</script>

<template>
  <Card data-testid="linked-files">
    <CardHeader class="flex flex-row items-center justify-between gap-2">
      <CardTitle>{{ t('files.title') }}</CardTitle>
      <RouterLink
        v-if="files.data.value?.meta.total"
        :to="{ name: 'files' }"
        class="text-xs text-primary-text hover:underline"
      >
        {{ t('files.seeAll') }}
      </RouterLink>
    </CardHeader>
    <CardContent class="grid gap-3">
      <FileUploader
        v-if="upload"
        compact
        :commission-id="commissionId"
        :client-id="clientId"
        :max-mb="files.data.value?.limits.max_upload_mb"
        :extensions="files.data.value?.limits.extensions"
      />
      <Skeleton v-if="files.isPending.value" class="h-24 w-full" />
      <p v-else-if="!files.data.value?.data.length" class="text-sm text-muted-foreground">
        {{ t('files.linkedEmpty') }}
      </p>
      <FileGrid v-else :items="files.data.value.data" small />
    </CardContent>
  </Card>
</template>
