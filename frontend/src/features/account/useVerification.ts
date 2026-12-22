import { ref } from 'vue'
import { toast } from 'vue-sonner'
import { notifyError } from '@/utils/notify'
import { resendVerification } from './api'

// Reenvio do link de confirmação (aviso do topo e página Conta)
export function useResendVerification() {
  const sending = ref(false)

  async function resend() {
    sending.value = true
    try {
      toast.success(await resendVerification())
    } catch (e) {
      notifyError(e)
    } finally {
      sending.value = false
    }
  }

  return { sending, resend }
}
