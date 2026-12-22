import { expect, type APIRequestContext, type Page } from '@playwright/test'

// Funções comuns dos testes ponta a ponta (contas novas com e-mail único)

export const SENHA = 'pixelart2026'

export function emailUnico(prefixo: string) {
  return `${prefixo}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}@e2e.teste`
}

export async function cadastrar(page: Page, nome: string, email: string, estudio?: string) {
  await page.goto('/register')
  await page.getByLabel('Nome', { exact: true }).fill(nome)
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha', { exact: true }).fill(SENHA)
  await page.getByLabel('Confirmar senha').fill(SENHA)
  if (estudio) await page.getByLabel(/Nome do estúdio/).fill(estudio)
  await page.getByLabel(/Li e aceito/).check()
  await page.getByRole('button', { name: 'Criar conta' }).click()
  // Primeira visita após subir o ambiente pode demorar (Vite compila sob demanda)
  await expect(page).toHaveURL('/dashboard', { timeout: 15_000 })
}

// Liga o teste grátis do Pro pela tela de planos (link do cliente e relatório anual são do Pro)
export async function testarPro(page: Page) {
  await page.goto('/settings/plan')
  await page.getByTestId('start-trial').click()
  await expect(page.getByText('Teste grátis do Pro iniciado. Aproveite!')).toBeVisible()
  await expect(page.getByTestId('current-plan')).toContainText('Pro')
}

// Último e-mail com o assunto dado para um endereço (Mailpit); devolve o primeiro link do app
export async function linkDoEmail(
  request: APIRequestContext,
  para: string,
  assunto: RegExp,
): Promise<string> {
  const mailpit = 'http://localhost:8025/api/v1'
  for (let tentativa = 0; tentativa < 30; tentativa++) {
    const busca = await request.get(`${mailpit}/search`, { params: { query: `to:"${para}"` } })
    const { messages } = (await busca.json()) as { messages: { ID: string; Subject: string }[] }
    const msg = messages.find((m) => assunto.test(m.Subject))
    if (msg) {
      const corpo = (await (await request.get(`${mailpit}/message/${msg.ID}`)).json()) as {
        HTML: string
      }
      const link = corpo.HTML.match(/href="(http:\/\/localhost:8080\/[^"]+)"/)?.[1]
      if (link) return link.replaceAll('&amp;', '&')
    }
    await new Promise((r) => setTimeout(r, 500))
  }
  throw new Error(`E-mail "${assunto}" para ${para} não chegou`)
}
