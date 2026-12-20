<script setup lang="ts">
import { ArrowDown, ArrowUp, ExternalLink, Images, Lock, Plus, Star } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import FileThumb from '@/features/files/FileThumb.vue'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import type { PortfolioItem } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { moveItem, usePortfolioItemsQuery, usePortfolioQuery, useReorderItemsMutation } from './api'
import PortfolioItemDialog from './PortfolioItemDialog.vue'
import PortfolioProfileForm from './PortfolioProfileForm.vue'

const { t } = useI18n()
const session = useSessionStore()
// Sem a permissão de portfólio: só olha
const { canPortfolio } = usePermissions()
const profile = usePortfolioQuery()
const items = usePortfolioItemsQuery()
const reorder = useReorderItemsMutation()

const selected = ref<PortfolioItem | null>(null)
const dialogOpen = ref(false)
const publicUrl = computed(() =>
  profile.data.value?.data?.is_published ? profile.data.value.data.public_url : null,
)
const categories = computed(() =>
  [
    ...new Set((items.data.value ?? []).map((i) => i.category).filter((c): c is string => !!c)),
  ].sort(),
)
const hiddenCount = computed(
  () => (items.data.value ?? []).filter((i) => !i.is_public || !i.cover_file_id).length,
)

function edit(item: PortfolioItem | null) {
  selected.value = item
  dialogOpen.value = true
}

async function move(index: number, delta: -1 | 1) {
  const list = items.data.value ?? []
  const next = moveItem(list, index, delta)
  if (next === list) return
  try {
    await reorder.mutateAsync(next.map((i) => i.id))
    toast.success(t('portfolio.reordered'))
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <div>
    <PageHeader :title="t('portfolio.title')" :description="t('portfolio.subtitle')">
      <Button v-if="publicUrl" variant="outline" as-child>
        <a :href="publicUrl" target="_blank" rel="noopener" data-testid="open-public-portfolio">
          <ExternalLink />
          {{ t('portfolio.openPublic') }}
        </a>
      </Button>
      <Button v-if="canPortfolio" data-testid="new-portfolio-item" @click="edit(null)">
        <Plus />
        {{ t('portfolio.newItem') }}
      </Button>
    </PageHeader>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
      <section class="grid content-start gap-3" :aria-label="t('portfolio.works')">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
          <h3 class="font-semibold">{{ t('portfolio.works') }}</h3>
          <p v-if="hiddenCount" class="text-xs text-muted-foreground">
            {{ t('portfolio.hiddenCount', { n: hiddenCount }, hiddenCount) }}
          </p>
        </div>

        <QueryError v-if="items.isError.value" @retry="items.refetch()" />
        <div v-else-if="items.isPending.value" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
          <Skeleton v-for="n in 6" :key="n" class="aspect-square" />
        </div>
        <EmptyState
          v-else-if="!items.data.value?.length"
          :icon="Images"
          :title="t('portfolio.emptyTitle')"
          :description="t('portfolio.emptyText')"
        >
          <Button v-if="canPortfolio" size="sm" @click="edit(null)">
            <Plus />
            {{ t('portfolio.newItem') }}
          </Button>
        </EmptyState>
        <ul
          v-else
          class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4"
          data-testid="portfolio-items"
        >
          <li
            v-for="(item, index) in items.data.value"
            :key="item.id"
            class="group overflow-hidden rounded-lg border border-border bg-card"
            :class="{ 'opacity-60': !item.is_public || !item.cover }"
          >
            <button
              type="button"
              class="block w-full text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              :aria-label="t('portfolio.editItem', { name: item.title })"
              :disabled="!canPortfolio"
              @click="edit(item)"
            >
              <FileThumb v-if="item.cover" :file="item.cover" />
              <div
                v-else
                class="flex aspect-square items-center justify-center bg-secondary/50 text-xs text-muted-foreground"
              >
                {{ t('portfolio.noCover') }}
              </div>
            </button>
            <div class="grid gap-1 p-2">
              <span class="truncate text-sm font-medium">{{ item.title }}</span>
              <div class="flex flex-wrap items-center gap-1">
                <span v-if="item.category" class="truncate text-xs text-muted-foreground">{{
                  item.category
                }}</span>
                <Badge v-if="item.is_featured" variant="outline" class="gap-1 text-[10px]">
                  <Star class="size-3" aria-hidden="true" />
                  {{ t('portfolio.featured') }}
                </Badge>
                <Badge
                  v-if="!item.is_public"
                  variant="outline"
                  class="gap-1 text-[10px] text-muted-foreground"
                >
                  <Lock class="size-3" aria-hidden="true" />
                  {{ t('portfolio.private') }}
                </Badge>
              </div>
              <div v-if="canPortfolio" class="flex justify-end gap-1">
                <Button
                  size="icon-sm"
                  variant="ghost"
                  :disabled="index === 0 || reorder.isPending.value"
                  :aria-label="t('portfolio.moveUp', { name: item.title })"
                  @click="move(index, -1)"
                >
                  <ArrowUp />
                </Button>
                <Button
                  size="icon-sm"
                  variant="ghost"
                  :disabled="index === items.data.value.length - 1 || reorder.isPending.value"
                  :aria-label="t('portfolio.moveDown', { name: item.title })"
                  @click="move(index, 1)"
                >
                  <ArrowDown />
                </Button>
              </div>
            </div>
          </li>
        </ul>
      </section>

      <div class="grid content-start gap-4">
        <Skeleton v-if="profile.isPending.value" class="h-96 w-full" />
        <QueryError v-else-if="profile.isError.value" @retry="profile.refetch()" />
        <p
          v-else-if="!canPortfolio"
          class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
          data-testid="portfolio-readonly"
        >
          {{ t('portfolio.readOnly') }}
        </p>
        <PortfolioProfileForm
          v-else
          :profile="profile.data.value?.data ?? null"
          :suggested-slug="profile.data.value?.suggested_slug ?? null"
          :default-name="session.currentWorkspace?.name ?? ''"
        />
      </div>
    </div>

    <PortfolioItemDialog v-model:open="dialogOpen" :item="selected" :categories="categories" />
  </div>
</template>
