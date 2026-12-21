import { spawnSync } from 'node:child_process'
import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico, SENHA } from './helpers'

// LGPD: baixar os dados (ZIP montado pela fila) e excluir a conta com a senha

test('baixa os dados e exclui a conta', async ({ page }) => {
  test.setTimeout(180_000)
  const email = emailUnico('lgpd')
  await cadastrar(page, 'Lia Privacidade', email, 'Estúdio da Lia')

  // Um cliente para ter o que exportar
  await page.goto('/clients')
  await page.getByRole('button', { name: 'Novo cliente' }).first().click()
  const dialogo = page.getByRole('dialog')
  await dialogo.getByLabel('Nome', { exact: true }).fill('Cliente da Lia')
  await dialogo.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Cliente cadastrado.')).toBeVisible()

  // Configurações → Privacidade e dados
  await page.goto('/settings')
  await page.getByTestId('settings-privacy').click()
  await expect(page).toHaveURL('/settings/privacy')
  await expect(page.getByTestId('delete-card')).toContainText('Estúdio da Lia')

  // Pede a exportação; a fila monta o ZIP e a lista atualiza sozinha
  await page.getByTestId('export-request').click()
  await expect(page.getByText('Pedido recebido.')).toBeVisible()
  const linha = page.getByTestId('export-row').first()
  await expect(linha).toContainText('Pronto', { timeout: 60_000 })

  // Download pelo navegador, com a sessão
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByTestId('export-download').click(),
  ])
  expect(download.suggestedFilename()).toMatch(/^artzen-dados-\d{4}-\d{2}-\d{2}\.zip$/)
  const caminho = await download.path()
  expect(caminho).toBeTruthy()

  // Segundo pedido logo em seguida é recusado
  await page.getByTestId('export-request').click()
  await expect(page.getByText(/Já existe uma exportação recente/)).toBeVisible()

  // Senha errada não exclui
  await page.getByTestId('delete-open').click()
  await page.getByTestId('delete-password').fill('senha-errada')
  await page.getByTestId('delete-confirm').click()
  await expect(page.getByText('A senha não confere.')).toBeVisible()

  // Senha certa: conta excluída e volta ao login
  await page.getByTestId('delete-password').fill(SENHA)
  await page.getByTestId('delete-confirm').click()
  await expect(page).toHaveURL('/login', { timeout: 15_000 })
  await expect(page.getByText('Sua conta foi excluída.')).toBeVisible()

  // A conta não existe mais
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha').fill(SENHA)
  await page.getByRole('button', { name: 'Entrar' }).click()
  await expect(page.getByRole('alert').first()).toBeVisible()
  await expect(page).toHaveURL('/login')
})

test('estúdio com equipe impede a exclusão', async ({ browser }) => {
  test.setTimeout(180_000)
  const dona = await (await browser.newContext()).newPage()
  await cadastrar(dona, 'Duda Dona', emailUnico('duda'), 'Estúdio da Duda')
  const ws = await dona.evaluate(() => localStorage.getItem('artzen.workspace'))

  // Outra conta entra direto na equipe (o convite já tem teste próprio)
  const outra = await (await browser.newContext()).newPage()
  const emailOutra = emailUnico('equipe')
  await cadastrar(outra, 'Eva Equipe', emailOutra)
  const codigo = `App\\Models\\Workspace::find('${ws}')->members()->attach(App\\Models\\User::where('email', '${emailOutra}')->value('id'), ['role' => 'member', 'permissions' => []]);`
  const r = spawnSync(
    'docker',
    ['compose', 'exec', '-T', 'php', 'php', 'artisan', 'tinker', `--execute=${codigo}`],
    {
      cwd: '..',
      encoding: 'utf8',
    },
  )
  expect(r.status, r.stderr).toBe(0)

  await dona.goto('/settings/privacy')
  await expect(dona.getByTestId('delete-blocked')).toContainText('Estúdio da Duda: um integrante')
  await expect(dona.getByTestId('delete-open')).toBeDisabled()
})
