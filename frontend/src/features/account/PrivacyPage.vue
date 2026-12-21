<script setup lang="ts">
import { Download, FileArchive, Loader2, TriangleAlert } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'
import { formatBytes } from '@/features/billing/api'
import { ApiError } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import type { DataExport } from '@/types/api'
import { formatDateTime } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import {
  deleteAccount,
  downloadUrl,
  useDeletionQuery,
  useExportsQuery,
  useRequestExportMutation,
} from './api'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const exports = useExportsQuery()
const requestExport = useRequestExportMutation()
const deletion = useDeletionQuery()

const pending = computed(() => exports.data.value?.some((e) => e.status === 'pending') ?? false)
const blocked = computed(() => (deletion.data.value?.blockers.length ?? 0) > 0)

async function onExport() {
  try {
    await requestExport.mutateAsync()
    toast.success(t('privacy.export.requested'))
  } catch (e) {
    notifyError(e)
  }
}

function statusVariant(e: DataExport) {
  if (e.status === 'ready') return 'default'
  if (e.status === 'failed') return 'destructive'
  return 'secondary'
}

// Exclusão: pede a senha dentro da própria janela
const deleteOpen = ref(false)
const password = ref('')
const passwordError = ref('')
const deleting = ref(false)

function openDelete() {
  password.value = ''
  passwordError.value = ''
  deleteOpen.value = true
}

async function onDelete() {
  if (!password.value) {
    passwordError.value = t('validation.required')
    return
  }
  deleting.value = true
  passwordError.value = ''
  try {
    await deleteAccount(password.value)
    deleteOpen.value = false
    session.clear()
    toast.success(t('privacy.delete.done'))
    await router.replace({ name: 'login' })
  } catch (e) {
    if (e instanceof ApiError && e.errors.password) {
      passwordError.value = e.errors.password[0] ?? ''
    } else {
      deleteOpen.value = false
      notifyError(e)
      void deletion.refetch()
    }
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <div class="mx-auto grid max-w-3xl gap-6">
    <PageHeader class="mb-0" :title="t('privacy.title')" :description="t('privacy.subtitle')" />

    <!-- Baixar os dados -->
    <Card data-testid="export-card">
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <FileArchive class="size-4" aria-hidden="true" />
          {{ t('privacy.export.title') }}
        </CardTitle>
        <CardDescription>{{ t('privacy.export.description') }}</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-4">
        <div>
          <Button
            data-testid="export-request"
            :disabled="pending || requestExport.isPending.value"
            @click="onExport"
          >
            <Loader2
              v-if="pending || requestExport.isPending.value"
              class="animate-spin"
              aria-hidden="true"
            />
            {{ pending ? t('privacy.export.preparing') : t('privacy.export.action') }}
          </Button>
        </div>

        <QueryError v-if="exports.isError.value" @retry="exports.refetch()" />
        <Skeleton v-else-if="exports.isPending.value" class="h-12 w-full" />
        <ul
          v-else-if="exports.data.value?.length"
          class="divide-y divide-border rounded-md border border-border"
          aria-live="polite"
        >
          <li
            v-for="e in exports.data.value"
            :key="e.id"
            class="flex flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5 text-sm"
            data-testid="export-row"
          >
            <div class="min-w-0 flex-1">
              <p class="font-medium">{{ formatDateTime(e.created_at) }}</p>
              <p class="text-xs text-muted-foreground">
                <template v-if="e.status === 'ready' && e.expires_at">
                  {{ formatBytes(e.size_bytes ?? 0) }} ·
                  {{ t('privacy.export.until', { date: formatDateTime(e.expires_at) }) }}
                </template>
                <template v-else>{{ t(`privacy.export.hint.${e.status}`) }}</template>
              </p>
            </div>
            <Badge :variant="statusVariant(e)">{{ t(`privacy.export.status.${e.status}`) }}</Badge>
            <Button
              v-if="e.status === 'ready'"
              as="a"
              size="sm"
              variant="outline"
              :href="downloadUrl(e.id)"
              data-testid="export-download"
            >
              <Download aria-hidden="true" />
              {{ t('privacy.export.download') }}
            </Button>
          </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">{{ t('privacy.export.empty') }}</p>
      </CardContent>
    </Card>

    <!-- Excluir a conta -->
    <Card class="border-destructive/40" data-testid="delete-card">
      <CardHeader>
        <CardTitle class="flex items-center gap-2 text-destructive">
          <TriangleAlert class="size-4" aria-hidden="true" />
          {{ t('privacy.delete.title') }}
        </CardTitle>
        <CardDescription>{{ t('privacy.delete.description') }}</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-4">
        <QueryError v-if="deletion.isError.value" @retry="deletion.refetch()" />
        <Skeleton v-else-if="deletion.isPending.value" class="h-12 w-full" />
        <template v-else-if="deletion.data.value">
          <div v-if="deletion.data.value.workspaces.length" class="text-sm">
            <p>{{ t('privacy.delete.owned') }}</p>
            <ul class="mt-1 list-disc pl-5 text-muted-foreground">
              <li v-for="name in deletion.data.value.workspaces" :key="name">{{ name }}</li>
            </ul>
          </div>
          <div
            v-if="blocked"
            role="alert"
            class="rounded-md border border-warning/40 bg-warning/10 px-3 py-2 text-sm"
            data-testid="delete-blocked"
          >
            <p class="font-medium">{{ t('privacy.delete.blockedTitle') }}</p>
            <ul class="mt-1 list-disc pl-5">
              <li v-for="b in deletion.data.value.blockers" :key="b.id">
                {{ t('privacy.delete.blockedItem', { name: b.name, count: b.members }, b.members) }}
              </li>
            </ul>
            <p class="mt-1 text-muted-foreground">{{ t('privacy.delete.blockedHint') }}</p>
          </div>
          <p class="text-sm text-muted-foreground">{{ t('privacy.delete.exportFirst') }}</p>
          <div>
            <Button
              variant="destructive"
              data-testid="delete-open"
              :disabled="blocked"
              @click="openDelete"
            >
              {{ t('privacy.delete.action') }}
            </Button>
          </div>
        </template>
      </CardContent>
    </Card>

    <AlertDialog v-model:open="deleteOpen">
      <AlertDialogContent>
        <form class="grid gap-4" novalidate @submit.prevent="onDelete">
          <AlertDialogHeader>
            <AlertDialogTitle>{{ t('privacy.delete.confirmTitle') }}</AlertDialogTitle>
            <AlertDialogDescription>{{ t('privacy.delete.confirmText') }}</AlertDialogDescription>
          </AlertDialogHeader>
          <FormField
            id="delete-password"
            :label="t('privacy.delete.password')"
            :error="passwordError"
          >
            <template #default="{ invalid, describedBy }">
              <Input
                id="delete-password"
                v-model="password"
                type="password"
                autocomplete="current-password"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
                data-testid="delete-password"
              />
            </template>
          </FormField>
          <AlertDialogFooter>
            <AlertDialogCancel type="button" :disabled="deleting">
              {{ t('common.cancel') }}
            </AlertDialogCancel>
            <Button
              type="submit"
              variant="destructive"
              :disabled="deleting"
              data-testid="delete-confirm"
            >
              {{ deleting ? t('common.deleting') : t('privacy.delete.confirm') }}
            </Button>
          </AlertDialogFooter>
        </form>
      </AlertDialogContent>
    </AlertDialog>
  </div>
</template>
