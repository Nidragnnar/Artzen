<script setup lang="ts">
import { ArrowDownLeft, ArrowUpRight, MoreHorizontal, Pencil, Trash2 } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { usePermissions } from '@/composables/usePermissions'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import type { Transaction } from '@/types/api'
import { formatDay, formatMoney } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { useDeleteTransactionMutation } from './api'
import TransactionFormDialog from './TransactionFormDialog.vue'
import TransactionStatusBadge from './TransactionStatusBadge.vue'

// Lista de lançamentos com editar/excluir (Financeiro, comissão e cliente)
defineProps<{ items: Transaction[]; compact?: boolean }>()
const { t } = useI18n()
const remove = useDeleteTransactionMutation()

const editing = ref<Transaction | null>(null)
const editOpen = ref(false)
const deleting = ref<Transaction | null>(null)
const { canDelete } = usePermissions()
const deleteOpen = ref(false)

function edit(tr: Transaction) {
  editing.value = tr
  editOpen.value = true
}
function askDelete(tr: Transaction) {
  deleting.value = tr
  deleteOpen.value = true
}
async function onDelete() {
  if (!deleting.value) return
  try {
    await remove.mutateAsync(deleting.value.id)
    toast.success(t('finance.deleted'))
  } catch (e) {
    notifyError(e)
  } finally {
    deleteOpen.value = false
  }
}
</script>

<template>
  <ul class="divide-y divide-border" data-testid="transactions">
    <li v-for="tr in items" :key="tr.id" class="flex items-center gap-3 py-3">
      <span
        class="flex size-8 shrink-0 items-center justify-center rounded-full"
        :class="
          tr.type === 'income' ? 'bg-success/10 text-success' : 'bg-secondary text-muted-foreground'
        "
        :aria-label="t(`transactionTypes.${tr.type}`)"
        role="img"
      >
        <ArrowDownLeft v-if="tr.type === 'income'" class="size-4" />
        <ArrowUpRight v-else class="size-4" />
      </span>
      <div class="min-w-0 flex-1">
        <p
          class="truncate text-sm font-medium"
          :class="{ 'text-muted-foreground line-through': tr.status === 'cancelled' }"
        >
          {{ tr.description }}
        </p>
        <p class="truncate text-xs text-muted-foreground">
          {{ formatDay(tr.occurred_on) }}
          <template v-if="tr.category">· {{ tr.category }}</template>
          <template v-if="!compact && tr.commission">
            ·
            <RouterLink
              :to="{ name: 'commission-detail', params: { id: tr.commission.id } }"
              class="hover:underline"
            >
              {{ tr.commission.title }}
            </RouterLink>
          </template>
          <template v-else-if="!compact && tr.client">· {{ tr.client.name }}</template>
        </p>
      </div>
      <TransactionStatusBadge
        v-if="!compact"
        :type="tr.type"
        :status="tr.status"
        class="hidden sm:inline-flex"
      />
      <span
        class="text-right text-sm font-medium whitespace-nowrap tabular-nums"
        :class="{ 'text-success': tr.type === 'income' && tr.status === 'paid' }"
      >
        {{ tr.type === 'expense' ? '−' : ''
        }}{{ formatMoney(tr.amount.amount, tr.amount.currency) }}
      </span>
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button
            variant="ghost"
            size="icon-sm"
            :aria-label="`${t('common.actions')}: ${tr.description}`"
          >
            <MoreHorizontal />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem @select="edit(tr)">
            <Pencil />
            {{ t('common.edit') }}
          </DropdownMenuItem>
          <DropdownMenuItem v-if="canDelete" class="text-destructive" @select="askDelete(tr)">
            <Trash2 />
            {{ t('common.delete') }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </li>
  </ul>

  <TransactionFormDialog v-model:open="editOpen" :transaction="editing" />
  <ConfirmDialog
    v-model:open="deleteOpen"
    :title="t('finance.deleteTitle', { description: deleting?.description ?? '' })"
    :description="t('finance.deleteText')"
    :loading="remove.isPending.value"
    @confirm="onDelete"
  />
</template>
