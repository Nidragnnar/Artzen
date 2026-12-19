<script setup lang="ts">
import { Plus, Search, Users } from '@lucide/vue'
import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { useSessionStore } from '@/stores/session'
import type { Client, ContactPlatform } from '@/types/api'
import { formatDate } from '@/utils/format'
import { useClientsQuery, type ClientFilters } from './api'
import ClientFormDialog from './ClientFormDialog.vue'
import { PLATFORMS } from './constants'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()

const search = ref('')
const q = refDebounced(search, 300)
const platform = ref<ContactPlatform | ''>('')
const sort = ref<NonNullable<ClientFilters['sort']>>('created_at')
const page = ref(1)

// Mudou filtro: volta para a primeira página
watch([q, platform, sort], () => (page.value = 1))

const filters = computed<ClientFilters>(() => ({
  q: q.value,
  platform: platform.value,
  sort: sort.value,
  page: page.value,
}))
const { data, isPending, isError, refetch } = useClientsQuery(filters)
const hasFilters = computed(() => !!q.value || !!platform.value)

const formOpen = ref(false)
const timeZone = computed(() => session.currentWorkspace?.timezone)

function contactOf(c: Client): string {
  const parts = [
    c.contact_platform ? t(`platforms.${c.contact_platform}`) : null,
    c.username ?? c.email,
  ]
  return parts.filter(Boolean).join(' · ') || '—'
}

function onSaved(client: Client) {
  router.push({ name: 'client-detail', params: { id: client.id } })
}
</script>

<template>
  <div>
    <PageHeader :title="t('clients.title')" :description="t('clients.subtitle')">
      <Button @click="formOpen = true">
        <Plus />
        {{ t('clients.new') }}
      </Button>
    </PageHeader>

    <div class="mb-4 flex flex-col gap-2 sm:flex-row">
      <div class="relative flex-1">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <Input
          v-model="search"
          type="search"
          class="pl-9"
          :placeholder="t('clients.searchPlaceholder')"
          :aria-label="t('common.search')"
        />
      </div>
      <NativeSelect v-model="platform" class="sm:w-52" :aria-label="t('clients.fields.platform')">
        <NativeSelectOption value="">{{ t('clients.allPlatforms') }}</NativeSelectOption>
        <NativeSelectOption v-for="p in PLATFORMS" :key="p" :value="p">
          {{ t(`platforms.${p}`) }}
        </NativeSelectOption>
      </NativeSelect>
      <NativeSelect v-model="sort" class="sm:w-48" :aria-label="t('common.sortBy')">
        <NativeSelectOption value="created_at">{{
          t('clients.sort.created_at')
        }}</NativeSelectOption>
        <NativeSelectOption value="name">{{ t('clients.sort.name') }}</NativeSelectOption>
        <NativeSelectOption value="commissions_count">
          {{ t('clients.sort.commissions_count') }}
        </NativeSelectOption>
      </NativeSelect>
    </div>

    <QueryError v-if="isError" @retry="refetch()" />

    <Card v-else-if="isPending" class="gap-0 p-0" aria-busy="true">
      <div v-for="n in 5" :key="n" class="flex items-center gap-4 border-b border-border p-4">
        <Skeleton class="h-4 w-40" />
        <Skeleton class="h-4 w-32" />
      </div>
    </Card>

    <template v-else-if="data">
      <EmptyState
        v-if="data.data.length === 0"
        :icon="Users"
        :title="hasFilters ? t('clients.noResults') : t('clients.emptyTitle')"
        :description="hasFilters ? undefined : t('clients.emptyText')"
      >
        <Button v-if="!hasFilters" @click="formOpen = true">
          <Plus />
          {{ t('clients.new') }}
        </Button>
      </EmptyState>

      <template v-else>
        <!-- Computador: tabela -->
        <Card class="hidden gap-0 p-0 md:block">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{{ t('clients.columns.client') }}</TableHead>
                <TableHead>{{ t('clients.columns.contact') }}</TableHead>
                <TableHead class="text-right">{{ t('clients.columns.commissions') }}</TableHead>
                <TableHead class="text-right">{{ t('clients.columns.since') }}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow v-for="c in data.data" :key="c.id" data-testid="client-row">
                <TableCell class="font-medium">
                  <RouterLink
                    :to="{ name: 'client-detail', params: { id: c.id } }"
                    class="hover:underline"
                  >
                    {{ c.name }}
                  </RouterLink>
                </TableCell>
                <TableCell class="text-muted-foreground">{{ contactOf(c) }}</TableCell>
                <TableCell class="text-right">
                  {{ c.commissions_count }}
                  <span v-if="c.active_commissions_count" class="text-xs text-primary-text">
                    ({{ t('clients.activeCount', c.active_commissions_count) }})
                  </span>
                </TableCell>
                <TableCell class="text-right text-muted-foreground">
                  {{ formatDate(c.created_at, timeZone) }}
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </Card>

        <!-- Celular: cartões -->
        <ul class="grid gap-2 md:hidden">
          <li v-for="c in data.data" :key="c.id">
            <RouterLink
              :to="{ name: 'client-detail', params: { id: c.id } }"
              class="block rounded-lg border border-border bg-card p-4"
            >
              <p class="font-medium">{{ c.name }}</p>
              <p class="mt-1 text-sm text-muted-foreground">{{ contactOf(c) }}</p>
              <p class="mt-2 text-xs text-muted-foreground">
                {{ t('clients.columns.commissions') }}: {{ c.commissions_count }}
              </p>
            </RouterLink>
          </li>
        </ul>

        <PaginationBar v-model="page" :meta="data.meta" />
      </template>
    </template>

    <ClientFormDialog v-model:open="formOpen" @saved="onSaved" />
  </div>
</template>
