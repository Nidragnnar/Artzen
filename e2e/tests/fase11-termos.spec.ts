import { spawnSync } from 'node:child_process'
import { expect, test } from '@playwright/test'
import { emailUnico, SENHA } from './helpers'

// Cadastro exige o aceite; termos e política abrem como páginas públicas

test('termos e política no site e no cadastro', async ({ page }) => {
  // Páginas públicas, ligadas pelo rodapé
  await page.goto('/')
  await page.getByRole('contentinfo').getByRole('link', { name: 'Termos de uso' }).click()
  await expect(page.getByRole('heading', { name: 'Termos de uso', level: 1 })).toBeVisible()
  await expect(page.getByTestId('legal-draft')).toContainText('Rascunho')
  await page.getByRole('contentinfo').getByRole('link', { name: 'Privacidade' }).click()
  await expect(
    page.getByRole('heading', { name: 'Política de privacidade', level: 1 }),
  ).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Seus direitos' })).toBeVisible()

  // Sem marcar o aceite, não cria a conta
  const email = emailUnico('termos')
  await page.goto('/register')
  await page.getByLabel('Nome', { exact: true }).fill('Teo')
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha', { exact: true }).fill(SENHA)
  await page.getByLabel('Confirmar senha').fill(SENHA)
  await page.getByRole('button', { name: 'Criar conta' }).click()
  await expect(
    page.getByText('Para criar a conta, aceite os termos de uso e a política de privacidade.'),
  ).toBeVisible()
  await expect(page).toHaveURL(/\/register/)

  // Os links do aceite abrem em outra aba
  const [aba] = await Promise.all([
    page.waitForEvent('popup'),
    page.getByRole('link', { name: 'Política de privacidade' }).click(),
  ])
  await expect(aba).toHaveURL(/\/privacidade$/)
  await aba.close()

  await page.getByLabel(/Li e aceito/).check()
  await page.getByRole('button', { name: 'Criar conta' }).click()
  await expect(page).toHaveURL('/dashboard', { timeout: 15_000 })

  // Aceite gravado com a versão do texto
  const r = spawnSync(
    'docker',
    [
      'compose',
      'exec',
      '-T',
      'php',
      'php',
      'artisan',
      'tinker',
      `--execute=echo App\\Models\\User::where('email', '${email}')->value('terms_version');`,
    ],
    { cwd: '..', encoding: 'utf8' },
  )
  expect(r.stdout.trim()).toMatch(/^\d{4}-\d{2}-\d{2}$/)
})
