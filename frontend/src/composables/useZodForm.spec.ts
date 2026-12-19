import { describe, expect, it, vi } from 'vitest'
import { z } from 'zod'
import { ApiError } from '@/services/http'
import { useZodForm } from './useZodForm'

const schema = z.object({
  email: z.string().min(1, 'obrigatório').email('e-mail inválido'),
  name: z.string().min(1, 'obrigatório'),
})

describe('useZodForm', () => {
  it('não envia e mostra o primeiro erro de cada campo', async () => {
    const form = useZodForm(schema, { email: '', name: '' })
    const handler = vi.fn()

    await form.submit(handler)

    expect(handler).not.toHaveBeenCalled()
    expect(form.errors.value).toEqual({ email: 'obrigatório', name: 'obrigatório' })
  })

  it('envia os dados validados', async () => {
    const form = useZodForm(schema, { email: 'ana@exemplo.com', name: 'Ana' })
    const handler = vi.fn().mockResolvedValue(undefined)

    await form.submit(handler)

    expect(handler).toHaveBeenCalledWith({ email: 'ana@exemplo.com', name: 'Ana' })
    expect(form.submitting.value).toBe(false)
  })

  it('mostra no campo o erro de validação do servidor (422)', async () => {
    const form = useZodForm(schema, { email: 'ana@exemplo.com', name: 'Ana' })

    await form.submit(async () => {
      throw new ApiError(422, { code: 'validation_failed', errors: { email: ['Já está em uso.'] } })
    })

    expect(form.errors.value).toEqual({ email: 'Já está em uso.' })
    expect(form.formError.value).toBeNull()
  })

  it('mostra erro geral para outras falhas da API', async () => {
    const form = useZodForm(schema, { email: 'ana@exemplo.com', name: 'Ana' })

    await form.submit(async () => {
      throw new ApiError(429, { message: 'Muitas tentativas.', code: 'too_many_requests' })
    })

    expect(form.formError.value).toBe('Muitas tentativas.')
  })
})
