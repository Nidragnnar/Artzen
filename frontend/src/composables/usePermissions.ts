import { computed } from 'vue'
import { useSessionStore } from '@/stores/session'
import type { WorkspacePermission } from '@/types/api'

// Permissões do usuário no workspace ativo. Só esconde o que não pode usar:
// quem decide é o backend (recusa com 403 de qualquer forma)
export function usePermissions() {
  const session = useSessionStore()
  const workspace = computed(() => session.currentWorkspace)

  const can = (permission: WorkspacePermission) =>
    workspace.value?.permissions?.includes(permission) ?? false
  const canManage = computed(
    () => workspace.value?.role === 'owner' || workspace.value?.role === 'admin',
  )

  return {
    can,
    canFinance: computed(() => can('finance')),
    canPortfolio: computed(() => can('portfolio')),
    canDelete: computed(() => can('delete')),
    canManage,
  }
}
