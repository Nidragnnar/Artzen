<script setup lang="ts">
import { Check, Copy, ExternalLink, Link2 } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import FormField from '@/components/shared/FormField.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import { usePlanFeature } from '@/features/billing/api'
import PlanUpsell from '@/features/billing/PlanUpsell.vue'
import type { ShareLink } from '@/types/api'
import { formatDate, formatDateTime } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { useCreateShareLinkMutation, useRevokeShareLinkMutation, useShareLinksQuery } from './api'

// Links de acompanhamento da comissão: criar, copiar (só na hora), revogar
const props = defineProps<{ commissionId: string; timeZone?: string; disabled?: boolean }>()
const { t } = useI18n()
const links = useShareLinksQuery(() => props.commissionId)
const create = useCreateShareLinkMutation()
// Criar link é do Pro; os já criados continuam listados (e podem ser revogados)
const allowed = usePlanFeature('client_portal')
const revoke = useRevokeShareLinkMutation()

const EXPIRY = [7, 30, 90, 365] as const
const label = ref('')
const expiry = ref('30')
const created = ref<string | null>(null)
const copied = ref(false)
const toRevoke = ref<ShareLink | null>(null)
const confirmOpen = ref(false)

async function onCreate() {
  try {
    const result = await create.mutateAsync({
      commissionId: props.commissionId,
      label: label.value.trim() || null,
      expires_in_days: expiry.value === 'never' ? null : Number(expiry.value),
    })
    created.value = result.url
    copied.value = false
    label.value = ''
    toast.success(t('portal.links.created'))
  } catch (e) {
    notifyError(e)
  }
}

async function copy() {
  if (!created.value) return
  try {
    await navigator.clipboard.writeText(created.value)
    copied.value = true
    toast.success(t('portal.links.copied'))
  } catch {
    // Sem permissão de área de transferência: o campo fica selecionado para copiar à mão
    toast.error(t('portal.links.copyFailed'))
  }
}

function askRevoke(link: ShareLink) {
  toRevoke.value = link
  confirmOpen.value = true
}

async function onRevoke() {
  if (!toRevoke.value) return
  try {
    await revoke.mutateAsync({ commissionId: props.commissionId, linkId: toRevoke.value.id })
    toast.success(t('portal.links.revoked'))
    confirmOpen.value = false
  } catch (e) {
    notifyError(e)
  }
}

function state(link: ShareLink): 'active' | 'revoked' | 'expired' {
  if (link.active) return 'active'
  return link.revoked_at ? 'revoked' : 'expired'
}
</script>

<template>
  <Card data-testid="share-links">
    <CardHeader>
      <CardTitle class="flex items-center gap-2">
        <Link2 class="size-4 text-muted-foreground" aria-hidden="true" />
        {{ t('portal.links.title') }}
      </CardTitle>
      <CardDescription>{{ t('portal.links.description') }}</CardDescription>
    </CardHeader>
    <CardContent class="grid grid-cols-[minmax(0,1fr)] gap-4">
      <PlanUpsell v-if="!disabled && !allowed" feature="client_portal" />
      <form v-else-if="!disabled" class="grid gap-3" @submit.prevent="onCreate">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
          <FormField id="link-label" :label="t('portal.links.label')" optional>
            <Input
              id="link-label"
              v-model="label"
              maxlength="60"
              :placeholder="t('portal.links.labelPlaceholder')"
            />
          </FormField>
          <FormField id="link-expiry" :label="t('portal.links.expiry')">
            <NativeSelect id="link-expiry" v-model="expiry" class="w-full">
              <NativeSelectOption v-for="d in EXPIRY" :key="d" :value="String(d)">
                {{ t('portal.links.days', { n: d }) }}
              </NativeSelectOption>
              <NativeSelectOption value="never">{{ t('portal.links.never') }}</NativeSelectOption>
            </NativeSelect>
          </FormField>
        </div>
        <Button
          type="submit"
          size="sm"
          class="justify-self-start"
          :disabled="create.isPending.value"
        >
          {{ create.isPending.value ? t('portal.links.creating') : t('portal.links.create') }}
        </Button>
      </form>

      <div
        v-if="created"
        class="grid gap-2 rounded-lg border border-primary/40 bg-primary/5 p-3"
        role="status"
        data-testid="new-share-link"
      >
        <p class="text-xs font-medium">{{ t('portal.links.copyNow') }}</p>
        <div class="flex gap-2">
          <Input
            :model-value="created"
            readonly
            class="font-mono text-xs"
            :aria-label="t('portal.links.url')"
            @focus="($event.target as HTMLInputElement).select()"
          />
          <Button size="icon" variant="outline" :aria-label="t('portal.links.copy')" @click="copy">
            <Check v-if="copied" />
            <Copy v-else />
          </Button>
          <Button size="icon" variant="outline" as-child>
            <a :href="created" target="_blank" rel="noopener" :aria-label="t('portal.links.open')">
              <ExternalLink />
            </a>
          </Button>
        </div>
      </div>

      <Skeleton v-if="links.isPending.value" class="h-12 w-full" />
      <p v-else-if="!links.data.value?.length" class="text-sm text-muted-foreground">
        {{ t('portal.links.empty') }}
      </p>
      <ul v-else class="grid gap-2" data-testid="share-link-list">
        <li
          v-for="link in links.data.value"
          :key="link.id"
          class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border p-3"
          :class="link.active ? '' : 'opacity-70'"
        >
          <div class="grid min-w-0 gap-0.5">
            <span class="flex items-center gap-2 text-sm font-medium">
              <span class="truncate">{{ link.label || t('portal.links.unnamed') }}</span>
              <Badge
                variant="outline"
                :class="
                  link.active
                    ? 'border-success/30 bg-success/10 text-success'
                    : 'text-muted-foreground'
                "
              >
                {{ t(`portal.links.state.${state(link)}`) }}
              </Badge>
            </span>
            <span class="text-xs text-muted-foreground">
              {{
                link.expires_at
                  ? t('portal.links.expiresAt', { date: formatDate(link.expires_at, timeZone) })
                  : t('portal.links.noExpiry')
              }}
              ·
              {{
                link.last_accessed_at
                  ? t('portal.links.accessed', {
                      n: link.access_count,
                      date: formatDateTime(link.last_accessed_at, timeZone),
                    })
                  : t('portal.links.neverAccessed')
              }}
            </span>
          </div>
          <Button
            v-if="link.active && !disabled"
            size="sm"
            variant="ghost"
            class="text-destructive"
            @click="askRevoke(link)"
          >
            {{ t('portal.links.revoke') }}
          </Button>
        </li>
      </ul>
    </CardContent>
  </Card>

  <ConfirmDialog
    v-model:open="confirmOpen"
    :title="t('portal.links.revokeTitle')"
    :description="t('portal.links.revokeText')"
    :confirm-label="t('portal.links.revoke')"
    :loading="revoke.isPending.value"
    @confirm="onRevoke"
  />
</template>
