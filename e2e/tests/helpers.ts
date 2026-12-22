import { expect, type Page } from '@playwright/test'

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
