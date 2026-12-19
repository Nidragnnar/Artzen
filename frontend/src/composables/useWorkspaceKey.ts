import { computed } from 'vue'
import { useSessionStore } from '@/stores/session'

// Toda chave de cache começa pelo workspace ativo: dados de um nunca aparecem no outro
export function useWorkspaceKey() {
  const session = useSessionStore()
  return computed(() => session.currentWorkspace?.id ?? 'none')
}
