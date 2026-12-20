<script setup lang="ts">
import { ArrowLeft, Pencil, Plus, Trash2 } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import ActivityList from '@/features/activity/ActivityList.vue'
import { useCommissionsQuery } from '@/features/commissions/api'
import CommissionFormDialog from '@/features/commissions/CommissionFormDialog.vue'
import CommissionListItem from '@/features/commissions/CommissionListItem.vue'
import LinkedFiles from '@/features/files/LinkedFiles.vue'
import { useTransactionsQuery } from '@/features/finance/api'
import TransactionTable from '@/features/finance/TransactionTable.vue'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import { ApiError } from '@/services/http'
import { formatDate } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { useClientActivityQuery, useClientQuery, useDeleteClientMutation } from './api'
import ClientFormDialog from './ClientFormDialog.vue'

const props = defineProps<{ id: string }>()
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const timeZone = computed(() => session.currentWorkspace?.timezone)

const { data: client, isPending, isError, error, refetch } = useClientQuery(() => props.id)
const commissions = useCommissionsQuery(() => ({
  client_id: props.id,
  archived: 'include' as const,
  per_page: 50,
}))
const activity = useClientActivityQuery(() => props.id)
// Pagamentos recebidos e a receber do cliente (despesas não entram)
const paymentsPage = ref(1)
const { canFinance, canDelete } = usePermissions()
const payments = useTransactionsQuery(
  () => ({
    client_id: props.id,
    type: 'income' as const,
    page: paymentsPage.value,
    per_page: 10,
  }),
  canFinance,
)

const notFound = computed(() => error.value instanceof ApiError && error.value.status === 404)

const editOpen = ref(false)
const commissionOpen = ref(false)
const deleteOpen = ref(false)
const deleteMutation = useDeleteClientMutation()

async function onDelete() {
  try {
    await deleteMutation.mutateAsync(props.id)
    toast.success(t('clients.deleted'))
    deleteOpen.value = false
    router.push({ name: 'clients' })
  } catch (e) {
    deleteOpen.value = false
    notifyError(e)
  }
}

const details = computed(() => {
  const c = client.value
  if (!c) return []
  return [
    { label: t('clients.fields.email'), value: c.email },
    { label: t('clients.fields.phone'), value: c.phone },
    {
      label: t('clients.fields.platform'),
      value: c.contact_platform ? t(`platforms.${c.contact_platform}`) : null,
    },
    { label: t('clients.fields.username'), value: c.username },
    { label: t('clients.fields.createdAt'), value: formatDate(c.created_at, timeZone.value) },
  ]
})
</script>

<template>
  <div>
    <RouterLink
      :to="{ name: 'clients' }"
      class="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
    >
      <ArrowLeft class="size-4" />
      {{ t('clients.title') }}
    </RouterLink>

    <QueryError
      v-if="isError"
      :message="notFound ? t('clients.notFound') : undefined"
      @retry="refetch()"
    />

    <div v-else-if="isPending" class="grid gap-4" aria-busy="true">
      <Skeleton class="h-8 w-64" />
      <Skeleton class="h-40 w-full" />
    </div>

    <template v-else-if="client">
      <PageHeader :title="client.name">
        <Button variant="outline" @click="editOpen = true">
          <Pencil />
          {{ t('common.edit') }}
        </Button>
        <Button
          v-if="canDelete"
          variant="outline"
          class="text-destructive"
          :aria-label="t('common.delete')"
          @click="deleteOpen = true"
        >
          <Trash2 />
        </Button>
      </PageHeader>

      <div class="grid gap-4 lg:grid-cols-3">
        <div class="grid content-start gap-4">
          <Card>
            <CardHeader>
              <CardTitle>{{ t('clients.info') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <dl class="grid gap-3 text-sm">
                <div v-for="d in details" :key="d.label" class="flex justify-between gap-4">
                  <dt class="shrink-0 text-muted-foreground">{{ d.label }}</dt>
                  <dd class="truncate text-right font-medium">{{ d.value || '—' }}</dd>
                </div>
              </dl>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>{{ t('clients.fields.notes') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <p
                class="text-sm whitespace-pre-line"
                :class="{ 'text-muted-foreground': !client.notes }"
              >
                {{ client.notes || t('commissions.notesEmpty') }}
              </p>
            </CardContent>
          </Card>
        </div>

        <Card class="lg:col-span-2">
          <CardHeader class="flex flex-row items-center justify-between gap-2">
            <CardTitle>{{ t('clients.commissionsTitle') }}</CardTitle>
            <Button size="sm" variant="outline" @click="commissionOpen = true">
              <Plus />
              {{ t('commissions.new') }}
            </Button>
          </CardHeader>
          <CardContent>
            <div v-if="commissions.isPending.value" class="grid gap-2">
              <Skeleton v-for="n in 2" :key="n" class="h-14 w-full" />
            </div>
            <p
              v-else-if="!commissions.data.value?.data.length"
              class="text-sm text-muted-foreground"
            >
              {{ t('clients.noCommissions') }}
            </p>
            <ul v-else class="grid gap-2">
              <li v-for="c in commissions.data.value.data" :key="c.id">
                <CommissionListItem :commission="c" hide-client />
              </li>
            </ul>
          </CardContent>
        </Card>

        <Card v-if="canFinance" class="lg:col-span-2" data-testid="client-payments">
          <CardHeader>
            <CardTitle>{{ t('finance.clientPayments') }}</CardTitle>
          </CardHeader>
          <CardContent>
            <Skeleton v-if="payments.isPending.value" class="h-12 w-full" />
            <p v-else-if="!payments.data.value?.data.length" class="text-sm text-muted-foreground">
              {{ t('finance.clientPaymentsEmpty') }}
            </p>
            <template v-else>
              <TransactionTable :items="payments.data.value.data" />
              <PaginationBar v-model="paymentsPage" :meta="payments.data.value.meta" />
            </template>
          </CardContent>
        </Card>

        <LinkedFiles :client-id="client.id" upload />

        <Card class="lg:col-span-3">
          <CardHeader>
            <CardTitle>{{ t('clients.activity') }}</CardTitle>
          </CardHeader>
          <CardContent>
            <ActivityList
              :items="activity.data.value"
              :loading="activity.isPending.value"
              :time-zone="timeZone"
            />
          </CardContent>
        </Card>
      </div>

      <ClientFormDialog v-model:open="editOpen" :client="client" />
      <CommissionFormDialog v-model:open="commissionOpen" :default-client-id="client.id" />
      <ConfirmDialog
        v-model:open="deleteOpen"
        :title="t('clients.deleteTitle', { name: client.name })"
        :description="t('clients.deleteText')"
        :loading="deleteMutation.isPending.value"
        @confirm="onDelete"
      />
    </template>
  </div>
</template>
