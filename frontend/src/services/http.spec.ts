import { AxiosError, AxiosHeaders } from 'axios'
import { describe, expect, it } from 'vitest'
import { ApiError, http, toApiError } from './http'

function axiosError(status?: number, data?: unknown) {
  const config = { headers: new AxiosHeaders() }
  const response =
    status === undefined ? undefined : { status, statusText: '', data, headers: {}, config }
  return new AxiosError('falhou', 'ERR', config, null, response)
}

describe('cliente HTTP', () => {
  it('usa a API v1 na mesma origem com cookies e CSRF', () => {
    expect(http.defaults.baseURL).toBe('/api/v1')
    expect(http.defaults.withCredentials).toBe(true)
    expect(http.defaults.withXSRFToken).toBe(true)
  })

  it('normaliza erro de validação do backend', () => {
    const error = toApiError(
      axiosError(422, {
        message: 'Dados inválidos.',
        code: 'validation_failed',
        errors: { name: ['Obrigatório.'] },
      }),
    )
    expect(error).toBeInstanceOf(ApiError)
    expect(error.status).toBe(422)
    expect(error.code).toBe('validation_failed')
    expect(error.errors.name).toEqual(['Obrigatório.'])
  })

  it('identifica falha de rede', () => {
    const error = toApiError(axiosError())
    expect(error.status).toBe(0)
    expect(error.code).toBe('network_error')
    expect(error.message).toBe('Sem conexão com o servidor.')
  })

  it('usa mensagem padrão quando o corpo vem vazio', () => {
    const error = toApiError(axiosError(500, ''))
    expect(error.status).toBe(500)
    expect(error.message).toBe('Erro inesperado.')
    expect(error.code).toBe('unknown_error')
  })
})
