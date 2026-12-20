import { toast } from 'vue-sonner'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'

// Erro de ação fora de formulário (botões, menus, arrastar): mostra o motivo num toast
export function notifyError(error: unknown) {
  if (error instanceof ApiError) {
    // Limite do plano já tem aviso próprio, com o botão "Ver planos"
    if (error.isPlanLimit) return
    const first = Object.values(error.errors)[0]?.[0]
    toast.error(first ?? error.message)
    return
  }
  toast.error(i18n.global.t('errors.generic'))
}
