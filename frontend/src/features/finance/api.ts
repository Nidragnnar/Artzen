import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { cleanParams } from '@/features/clients/api'
import { http } from '@/services/http'
import type {
  ApiResponse,
  Currency,
  FinanceReport,
  Paginated,
  Transaction,
  TransactionStatus,
  TransactionType,
} from '@/types/api'

export interface TransactionFilters {
  q?: string
  type?: TransactionType | ''
  status?: TransactionStatus | ''
  currency?: Currency | ''
  commission_id?: string
  client_id?: string
  from?: string
  to?: string
  page?: number
  per_page?: number
}

export interface TransactionInput {
  type: TransactionType
  status: TransactionStatus
  description: string
  amount: number
  currency?: Currency
  occurred_on: string
  category: string | null
  notes: string | null
  commission_id: string | null
  client_id: string | null
}

export interface ReportPeriod {
  period: 'month' | 'year'
  year: number
  month?: number
}

export function useTransactionsQuery(
  filters: MaybeRefOrGetter<TransactionFilters>,
  enabled: MaybeRefOrGetter<boolean> = true,
) {
  const ws = useWorkspaceKey()
  return useQuery({
    enabled: computed(() => toValue(enabled)),
    queryKey: computed(() => ['transactions', ws.value, 'list', toValue(filters)]),
    queryFn: async () =>
      (
        await http.get<Paginated<Transaction>>('/transactions', {
          params: cleanParams(toValue(filters)),
        })
      ).data,
    placeholderData: keepPreviousData,
  })
}

export function useFinanceReportQuery(
  period: MaybeRefOrGetter<ReportPeriod>,
  enabled: MaybeRefOrGetter<boolean> = true,
) {
  const ws = useWorkspaceKey()
  return useQuery({
    enabled: computed(() => toValue(enabled)),
    queryKey: computed(() => ['finance', ws.value, toValue(period)]),
    queryFn: async () =>
      (await http.get<ApiResponse<FinanceReport>>('/finance/report', { params: toValue(period) }))
        .data.data,
    placeholderData: keepPreviousData,
  })
}

// Transação muda totais da comissão, do cliente, do relatório e da Visão geral.
// Espera só a lista e o relatório; o resto atualiza em segundo plano (o botão não fica preso).
function useInvalidateFinance() {
  const queryClient = useQueryClient()
  return () => {
    for (const key of ['commissions', 'clients', 'dashboard']) {
      void queryClient.invalidateQueries({ queryKey: [key] })
    }
    return Promise.all(
      ['transactions', 'finance'].map((key) => queryClient.invalidateQueries({ queryKey: [key] })),
    )
  }
}

export function useSaveTransactionMutation() {
  const invalidate = useInvalidateFinance()
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: TransactionInput }) =>
      id
        ? (await http.put<ApiResponse<Transaction>>(`/transactions/${id}`, input)).data.data
        : (await http.post<ApiResponse<Transaction>>('/transactions', input)).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteTransactionMutation() {
  const invalidate = useInvalidateFinance()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/transactions/${id}`)
    },
    onSuccess: invalidate,
  })
}

/**
 * Baixa a planilha (CSV) dos lançamentos do período (ADR 0019).
 * Vai pelo cliente HTTP para levar sessão e estúdio ativo.
 */
export async function downloadTransactionsCsv(period: ReportPeriod): Promise<void> {
  const res = await http.get<Blob>('/finance/export', { params: period, responseType: 'blob' })
  const name =
    /filename="([^"]+)"/.exec(String(res.headers['content-disposition'] ?? ''))?.[1] ??
    'artzen-lancamentos.csv'
  const url = URL.createObjectURL(res.data)
  const link = document.createElement('a')
  link.href = url
  link.download = name
  link.click()
  URL.revokeObjectURL(url)
}
