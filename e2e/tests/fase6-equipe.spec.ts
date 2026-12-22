import { execSync } from 'node:child_process'
import { expect, test, type Page } from '@playwright/test'
import { cadastrar, emailUnico, SENHA } from './helpers'

// Equipe do plano Studio: convite, aceite, permissões e remoção, com duas pessoas reais

const workspaceAtual = (page: Page) => page.evaluate(() => localStorage.getItem('artzen.workspace'))

// Põe o estúdio no Studio pelo comando de ativação manual (o pagamento não faz parte deste teste)
function planoStudio(workspaceId: string) {
  execSync(`docker compose exec -T php php artisan plans:set ${workspaceId} studio`, {
    cwd: '..',
    stdio: 'pipe',
  })
}

test('dona convida, integrante aceita, ganha permissão e é removida', async ({ browser }) => {
  test.setTimeout(240_000)
  const dona = await (await browser.newContext()).newPage()
  const bia = await (await browser.newContext()).newPage()
  const emailBia = emailUnico('bia')

  // Dona no Studio convida a Bia como integrante, sem permissões extras
  await cadastrar(dona, 'Ana Dona', emailUnico('dona'), 'Estúdio da Ana')
  const wsDona = (await workspaceAtual(dona))!
  planoStudio(wsDona)
  await dona.goto('/settings/team')
  await dona.getByTestId('invite-open').click()
  await dona.getByLabel('E-mail').fill(emailBia)
  await dona.getByRole('button', { name: 'Enviar convite' }).click()
  const link = await dona.getByTestId('invite-link').inputValue()
  expect(link).toMatch(/\/invite\/[A-Za-z0-9]{48}$/)
  await dona.getByRole('button', { name: 'Fechar' }).first().click()
  await expect(dona.locator(`[data-invitation="${emailBia}"]`)).toBeVisible()

  // Bia abre o link sem conta, cria a conta e volta para aceitar
  await bia.goto(new URL(link).pathname)
  await expect(bia.getByTestId('invitation')).toContainText('Estúdio da Ana')
  await bia.getByRole('link', { name: 'Criar conta e aceitar' }).click()
  await bia.getByLabel('Nome', { exact: true }).fill('Bia')
  await bia.getByLabel('E-mail').fill(emailBia)
  await bia.getByLabel('Senha', { exact: true }).fill(SENHA)
  await bia.getByLabel('Confirmar senha').fill(SENHA)
  await bia.getByLabel(/Li e aceito/).check()
  await bia.getByRole('button', { name: 'Criar conta' }).click()
  await bia.getByTestId('accept-invitation').click({ timeout: 15_000 })
  await expect(bia).toHaveURL('/dashboard')
  await expect(bia.getByText('Bem-vindo(a) ao estúdio Estúdio da Ana!')).toBeVisible()
  expect(await workspaceAtual(bia)).toBe(wsDona)

  // Sem permissão de financeiro: nada de valores, e a página volta ao início
  await expect(bia.getByTestId('kpi-revenue')).toHaveCount(0)
  await bia.goto('/finance')
  await expect(bia).toHaveURL('/dashboard')
  await bia.goto('/portfolio')
  await expect(bia.getByTestId('portfolio-readonly')).toBeVisible()
  await expect(bia.getByTestId('new-portfolio-item')).toHaveCount(0)

  // Dona libera o financeiro para a Bia
  await dona.reload()
  const linhaBia = dona.locator(`[data-member="${emailBia}"]`)
  await expect(linhaBia.getByTestId('member-role')).toHaveText('Integrante')
  await linhaBia.getByRole('button', { name: 'Ações para Bia' }).click()
  await dona.getByRole('menuitem', { name: 'Papel e permissões' }).click()
  await dona.getByRole('dialog').getByLabel('Financeiro').check()
  await dona.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(dona.getByText('Acesso atualizado.')).toBeVisible()
  await expect(linhaBia.getByTestId('member-permissions')).toHaveText('Financeiro')

  // Vale para a Bia (a sessão relê as permissões ao recarregar)
  await bia.goto('/finance')
  await expect(bia).toHaveURL('/finance')
  await expect(bia.getByRole('heading', { name: 'Financeiro' }).first()).toBeVisible()

  // Dona remove a Bia enquanto ela usa o app: no próximo pedido ela é avisada e volta ao próprio estúdio
  await bia.goto('/dashboard')
  await linhaBia.getByRole('button', { name: 'Ações para Bia' }).click()
  await dona.getByRole('menuitem', { name: 'Remover da equipe' }).click()
  await dona.getByRole('alertdialog').getByRole('button', { name: 'Remover da equipe' }).click()
  await expect(linhaBia).toHaveCount(0)

  await bia.getByRole('button', { name: 'Novo cliente' }).click()
  await bia
    .getByRole('dialog')
    .getByLabel('Nome', { exact: true })
    .fill('Cliente depois da remoção')
  await bia.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(bia.getByText(/Você não faz mais parte daquele estúdio/)).toBeVisible()
  await expect(bia).toHaveURL('/dashboard')
  // A tela é montada de novo no outro estúdio (o formulário do antigo fecha)
  await expect(bia.getByRole('dialog')).toHaveCount(0)
  expect(await workspaceAtual(bia)).not.toBe(wsDona)

  // Link já usado não vale mais
  await bia.goto(new URL(link).pathname)
  await expect(bia.getByTestId('invitation-invalid')).toBeVisible()
})

test('sem o Studio, a equipe mostra o convite para conhecer o plano', async ({ page }) => {
  await cadastrar(page, 'Caio', emailUnico('caio'))
  await page.goto('/settings/team')
  await expect(page.locator('[data-upsell="team"]')).toBeVisible()
  await expect(page.getByTestId('invite-open')).toHaveCount(0)
})
