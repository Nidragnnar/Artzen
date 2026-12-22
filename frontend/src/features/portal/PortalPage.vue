<script setup lang="ts">
import { CalendarClock, Download, FileQuestion, LinkIcon, PackageCheck } from '@lucide/vue'
import { AxiosError } from 'axios'
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import AppLogo from '@/components/shared/AppLogo.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { Skeleton } from '@/components/ui/skeleton'
import StatusBadge from '@/features/commissions/StatusBadge.vue'
import { formatBytes } from '@/features/files/api'
import { formatDate, formatDateTime, formatDay } from '@/utils/format'
import { usePortalQuery } from './api'

// Portal do cliente: acompanhamento do pedido pelo link seguro, sem conta
const props = defineProps<{ token: string }>()
const { t } = useI18n()
const portal = usePortalQuery(() => props.token)

const errorKind = computed(() => {
  const e = portal.error.value
  if (!e) return null
  const status = e instanceof AxiosError ? e.response?.status : undefined
  return status === 410 ? 'inactive' : status === 404 ? 'notFound' : 'failed'
})
const view = computed(() => portal.data.value)
const images = computed(() => view.value?.files.filter((f) => f.preview_url) ?? [])

// Página privada: fora dos buscadores e sem mandar o endereço (com o token) para outros sites
const added: HTMLMetaElement[] = []
onMounted(() => {
  for (const [name, content] of [
    ['robots', 'noindex, nofollow'],
    ['referrer', 'no-referrer'],
  ] as const) {
    const meta = document.createElement('meta')
    meta.name = name
    meta.content = content
    document.head.appendChild(meta)
    added.push(meta)
  }
})
onBeforeUnmount(() => added.forEach((m) => m.remove()))
</script>

<template>
  <main
    class="mx-auto grid min-h-svh w-full max-w-3xl content-start gap-6 px-4 py-8"
    data-testid="client-portal"
  >
    <header class="flex flex-wrap items-center justify-between gap-3">
      <AppLogo />
      <span class="text-xs text-muted-foreground">{{ t('portal.view.badge') }}</span>
    </header>

    <div v-if="portal.isPending.value" class="grid gap-4">
      <Skeleton class="h-40 w-full" />
      <Skeleton class="h-56 w-full" />
    </div>

    <Card v-else-if="errorKind" class="text-center" data-testid="portal-error">
      <CardContent class="grid justify-items-center gap-3 py-12">
        <FileQuestion class="size-8 text-muted-foreground" aria-hidden="true" />
        <h1 class="text-lg font-semibold">{{ t(`portal.view.errors.${errorKind}.title`) }}</h1>
        <p class="max-w-sm text-sm text-muted-foreground">
          {{ t(`portal.view.errors.${errorKind}.text`) }}
        </p>
        <Button v-if="errorKind === 'failed'" variant="outline" size="sm" @click="portal.refetch()">
          {{ t('common.retry') }}
        </Button>
      </CardContent>
    </Card>

    <template v-else-if="view">
      <section class="grid gap-4">
        <div class="grid gap-1">
          <p class="text-sm text-muted-foreground">
            {{ t('portal.view.orderBy', { name: view.artist.name }) }}
          </p>
          <h1 class="text-2xl font-semibold tracking-tight" data-testid="portal-title">
            {{ view.commission.title }}
          </h1>
        </div>
        <Card>
          <CardContent class="grid gap-4 pt-6">
            <div class="flex flex-wrap items-center gap-3">
              <StatusBadge :status="view.commission.status" />
              <span class="text-sm text-muted-foreground">
                {{ t(`portal.view.statusHelp.${view.commission.status}`) }}
              </span>
            </div>
            <div v-if="view.commission.progress_percent !== null" class="grid gap-1.5">
              <div class="flex justify-between text-sm">
                <span class="text-muted-foreground">{{ t('portal.view.progress') }}</span>
                <span class="font-medium">{{ view.commission.progress_percent }}%</span>
              </div>
              <Progress :model-value="view.commission.progress_percent" />
            </div>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
              <div class="flex items-center gap-2">
                <CalendarClock class="size-4 text-muted-foreground" aria-hidden="true" />
                <dt class="text-muted-foreground">{{ t('portal.view.dueDate') }}</dt>
                <dd class="font-medium">
                  {{
                    view.commission.due_date
                      ? formatDay(view.commission.due_date)
                      : t('portal.view.noDueDate')
                  }}
                </dd>
              </div>
              <div v-if="view.commission.updated_at" class="flex items-center gap-2">
                <dt class="text-muted-foreground">{{ t('portal.view.updatedAt') }}</dt>
                <dd>{{ formatDateTime(view.commission.updated_at) }}</dd>
              </div>
            </dl>
          </CardContent>
        </Card>
      </section>

      <Card v-if="view.commission.delivery_info" data-testid="portal-delivery">
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <PackageCheck class="size-4 text-muted-foreground" aria-hidden="true" />
            {{ t('portal.view.delivery') }}
          </CardTitle>
        </CardHeader>
        <CardContent>
          <p class="text-sm whitespace-pre-line">{{ view.commission.delivery_info }}</p>
        </CardContent>
      </Card>

      <Card v-if="view.files.length" data-testid="portal-files">
        <CardHeader>
          <CardTitle>{{ t('portal.view.files') }}</CardTitle>
        </CardHeader>
        <CardContent class="grid gap-4">
          <ul v-if="images.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <li
              v-for="img in images"
              :key="img.id"
              class="overflow-hidden rounded-lg border border-border"
            >
              <a :href="img.preview_url!" target="_blank" rel="noopener" :aria-label="img.name">
                <img
                  :src="img.thumb_url ?? img.preview_url!"
                  :alt="img.name"
                  loading="lazy"
                  class="aspect-square w-full bg-secondary/50 object-contain [image-rendering:pixelated]"
                />
              </a>
            </li>
          </ul>
          <ul class="grid gap-2">
            <li
              v-for="file in view.files"
              :key="file.id"
              class="flex items-center justify-between gap-3 rounded-lg border border-border p-3"
            >
              <div class="grid min-w-0">
                <span class="truncate text-sm font-medium">{{ file.name }}</span>
                <span class="text-xs text-muted-foreground">
                  {{ formatBytes(file.size) }} · {{ formatDate(file.created_at) }}
                </span>
              </div>
              <Button size="sm" variant="outline" as-child>
                <a :href="file.download_url" download>
                  <Download />
                  {{ t('portal.view.download') }}
                </a>
              </Button>
            </li>
          </ul>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{{ t('portal.view.updates') }}</CardTitle>
        </CardHeader>
        <CardContent>
          <p v-if="!view.updates.length" class="text-sm text-muted-foreground">
            {{ t('portal.view.noUpdates') }}
          </p>
          <ol v-else class="grid gap-3" data-testid="portal-updates">
            <li
              v-for="u in view.updates"
              :key="u.id"
              class="rounded-lg border border-border p-3 text-sm"
            >
              <p v-if="u.type === 'status_change'" class="font-medium">
                {{ t('portal.view.statusChanged', { to: t(`commissionStatus.${u.to_status}`) }) }}
              </p>
              <p v-if="u.progress_percent !== null" class="font-medium text-primary-text">
                {{ t('commissions.updates.progressValue', { n: u.progress_percent }) }}
              </p>
              <p v-if="u.body" class="whitespace-pre-line">{{ u.body }}</p>
              <p class="mt-1 text-xs text-muted-foreground">{{ formatDateTime(u.created_at) }}</p>
            </li>
          </ol>
        </CardContent>
      </Card>

      <footer
        class="grid justify-items-center gap-2 pb-4 text-center text-xs text-muted-foreground"
      >
        <a
          v-if="view.artist.portfolio_url"
          :href="view.artist.portfolio_url"
          class="inline-flex items-center gap-1 text-primary-text hover:underline"
        >
          <LinkIcon class="size-3" aria-hidden="true" />
          {{ t('portal.view.portfolio', { name: view.artist.name }) }}
        </a>
        <span>
          {{
            view.link.expires_at
              ? t('portal.view.expires', { date: formatDate(view.link.expires_at) })
              : t('portal.view.private')
          }}
        </span>
      </footer>
    </template>
  </main>
</template>
