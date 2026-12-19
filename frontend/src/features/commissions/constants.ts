import type { CommissionStatus, Priority } from '@/types/api'

// Mesma ordem do fluxo (enum CommissionStatus do backend)
export const STATUSES: CommissionStatus[] = [
  'inquiry',
  'quotation',
  'awaiting_payment',
  'accepted',
  'in_progress',
  'review',
  'completed',
  'delivered',
  'cancelled',
]

// Status aceitos ao criar (nunca nasce encerrada)
export const INITIAL_STATUSES = STATUSES.filter((s) => s !== 'delivered' && s !== 'cancelled')

export const PRIORITIES: Priority[] = ['low', 'normal', 'high', 'urgent']
