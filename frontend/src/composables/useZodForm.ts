import { reactive, ref, type Ref } from 'vue'
import type { z } from 'zod'
import { ApiError } from '@/services/http'

type FieldErrors<T> = Partial<Record<keyof T & string, string>>

/**
 * Formulário com validação local (zod) e erros de validação do servidor (422)
 * exibidos no campo correspondente.
 */
export function useZodForm<S extends z.ZodType<Record<string, unknown>>>(
  schema: S,
  initial: z.input<S>,
) {
  type Values = z.input<S>

  const values = reactive(Object.assign({}, initial)) as Values
  const errors = ref({}) as Ref<FieldErrors<Values>>
  const formError = ref<string | null>(null)
  const submitting = ref(false)

  function validate(): z.output<S> | null {
    const result = schema.safeParse(values)
    if (result.success) {
      errors.value = {}
      return result.data
    }
    const next: Record<string, string> = {}
    for (const issue of result.error.issues) {
      const field = String(issue.path[0] ?? '')
      next[field] ??= issue.message
    }
    errors.value = next as FieldErrors<Values>
    return null
  }

  // Retorna true quando o erro foi exibido no formulário
  function applyServerError(error: unknown): boolean {
    if (!(error instanceof ApiError)) return false
    if (error.status === 422 && Object.keys(error.errors).length > 0) {
      const next: Record<string, string> = {}
      for (const [field, messages] of Object.entries(error.errors)) {
        if (messages[0]) next[field] = messages[0]
      }
      errors.value = next as FieldErrors<Values>
      return true
    }
    formError.value = error.message
    return true
  }

  async function submit(handler: (data: z.output<S>) => Promise<void>) {
    formError.value = null
    const data = validate()
    if (!data) return
    submitting.value = true
    try {
      await handler(data)
    } catch (error) {
      if (!applyServerError(error)) throw error
    } finally {
      submitting.value = false
    }
  }

  return { values, errors, formError, submitting, submit, validate }
}
