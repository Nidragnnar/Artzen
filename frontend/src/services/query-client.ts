import { QueryClient } from '@tanstack/vue-query'
import { ApiError } from '@/services/http'

// Cache único dos dados do servidor (compartilhado com a sessão para limpar ao sair)
export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 15_000,
      refetchOnWindowFocus: false,
      // Não insiste em erros do cliente (4xx): só repete falhas de rede/servidor
      retry: (failureCount, error) =>
        failureCount < 1 &&
        !(error instanceof ApiError && error.status >= 400 && error.status < 500),
    },
  },
})
