<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'
import type { TransactionStatus, TransactionType } from '@/types/api'

// "Recebido"/"Pago", "A receber"/"A pagar" ou "Cancelado"
const props = defineProps<{ type: TransactionType; status: TransactionStatus }>()
const { t } = useI18n()

const classes = computed(
  () =>
    ({
      paid: 'border-success/30 bg-success/10 text-success',
      pending: 'border-warning/30 bg-warning/10 text-warning',
      cancelled: 'text-muted-foreground line-through',
    })[props.status],
)
</script>

<template>
  <Badge variant="outline" :class="classes">
    {{ t(`transactionStatus.${type}.${status}`) }}
  </Badge>
</template>
