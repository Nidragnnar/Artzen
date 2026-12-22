import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico, linkDoEmail, SENHA } from './helpers'

// Confirmação de e-mail, esqueci minha senha e dados da conta (ADR 0018), com e-mails reais (Mailpit)

test('confirma o e-mail e cria nova senha pelo link', async ({ page, request }) => {
  const email = emailUnico('senha')
  await cadastrar(page, 'Ana', email)

  // Conta nova: aviso no topo até confirmar
  await expect(page.getByTestId('verify-banner')).toContainText(email)
  const confirmar = await linkDoEmail(request, email, /^Confirme seu e-mail/)
  await page.goto(confirmar)
  await expect(page).toHaveURL('/settings/account')
  await expect(page.getByText('E-mail confirmado.')).toBeVisible()
  await expect(page.getByTestId('account-email-status')).toHaveText('Confirmado')
  await page.goto('/dashboard')
  await expect(page.getByRole('heading', { name: 'Olá, Ana' })).toBeVisible()
  await expect(page.getByTestId('verify-banner')).toHaveCount(0)

  // Esqueci minha senha (saindo da conta)
  // No celular, o menu fica dentro da sidebar recolhida
  if (await page.getByTestId('user-menu').isHidden()) {
    await page.getByRole('button', { name: 'Recolher ou expandir menu' }).click()
  }
  await page.getByTestId('user-menu').click()
  await page.getByRole('menuitem', { name: 'Sair' }).click()
  await expect(page).toHaveURL(/\/login/)
  await page.getByRole('link', { name: 'Esqueci minha senha' }).click()
  await expect(page.getByRole('button', { name: 'Enviar link' })).toBeVisible()
  await page.getByLabel('E-mail').fill(email)
  await page.getByRole('button', { name: 'Enviar link' }).click()
  await expect(page.getByTestId('forgot-sent')).toContainText('Se existir uma conta')

  const novaSenha = 'outra-senha-42'
  await page.goto(await linkDoEmail(request, email, /^Crie uma nova senha/))
  await expect(page.getByText(`Escolha a nova senha da conta ${email}.`)).toBeVisible()
  await page.getByLabel('Nova senha').fill(novaSenha)
  await page.getByLabel('Confirmar senha').fill(novaSenha)
  await page.getByRole('button', { name: 'Salvar nova senha' }).click()
  await expect(page).toHaveURL(/\/login/)
  await expect(page.getByText('Senha criada. Entre com a nova senha.')).toBeVisible()

  // A senha antiga não entra mais; a nova, sim
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha').fill(SENHA)
  await page.getByRole('button', { name: 'Entrar' }).click()
  await expect(page.getByRole('alert').first()).toBeVisible()
  await page.getByLabel('Senha').fill(novaSenha)
  await page.getByRole('button', { name: 'Entrar' }).click()
  await expect(page).toHaveURL('/dashboard')
})

test('troca nome, e-mail e senha; outro aparelho sai da conta', async ({
  page,
  browser,
  request,
}) => {
  const email = emailUnico('conta')
  await cadastrar(page, 'Bia', email)

  // Outro aparelho com a mesma conta
  const outro = await browser.newContext()
  const celular = await outro.newPage()
  await celular.goto('/login')
  await celular.getByLabel('E-mail').fill(email)
  await celular.getByLabel('Senha').fill(SENHA)
  await celular.getByRole('button', { name: 'Entrar' }).click()
  await expect(celular).toHaveURL('/dashboard')

  await page.goto('/settings')
  await page.getByTestId('settings-account').click()
  await expect(page).toHaveURL('/settings/account')

  // Nome
  await page.getByLabel('Nome').fill('Bia Rocha')
  await page.getByRole('button', { name: 'Salvar nome' }).click()
  await expect(page.getByText('Nome salvo.')).toBeVisible()

  // E-mail: só muda depois de confirmar o novo
  const novo = emailUnico('novo')
  await page.getByLabel('Novo e-mail').fill(novo)
  await page.getByLabel('Senha atual').first().fill(SENHA)
  await page.getByRole('button', { name: 'Enviar confirmação' }).click()
  await expect(page.getByTestId('account-pending-email')).toContainText(novo)
  await expect(page.getByTestId('account-current-email')).toHaveText(email)
  await page.goto(await linkDoEmail(request, novo, /^Confirme seu novo e-mail/))
  await expect(page.getByText('E-mail trocado e confirmado.')).toBeVisible()
  await expect(page.getByTestId('account-current-email')).toHaveText(novo)
  await expect(page.getByTestId('account-pending-email')).toHaveCount(0)

  // Senha: errada não troca; certa troca e derruba o outro aparelho
  const senha = page.locator('form', { has: page.getByRole('button', { name: 'Trocar senha' }) })
  await senha.getByLabel('Senha atual').fill('errada-123')
  await senha.getByLabel('Nova senha').fill('nova-senha-77')
  await senha.getByLabel('Confirmar senha').fill('nova-senha-77')
  await senha.getByRole('button', { name: 'Trocar senha' }).click()
  await expect(senha.getByText('A senha não confere.')).toBeVisible()
  await senha.getByLabel('Senha atual').fill(SENHA)
  await senha.getByRole('button', { name: 'Trocar senha' }).click()
  await expect(page.getByText('Senha trocada.')).toBeVisible()

  // Este aparelho continua; o outro volta ao login
  await page.goto('/dashboard')
  await expect(page).toHaveURL('/dashboard')
  await celular.goto('/clients')
  await expect(celular).toHaveURL(/\/login/)
  await outro.close()
})
