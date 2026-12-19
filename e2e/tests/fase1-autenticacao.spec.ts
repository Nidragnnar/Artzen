import { expect, test, type Page } from '@playwright/test'

// Fase 1: cadastro, login, logout, workspace e isolamento — contra a API real
// Cada teste cria contas novas com e-mail único (o banco de desenvolvimento tem backup antes da execução)

const SENHA = 'pixelart2026'

function emailUnico(prefixo: string) {
  return `${prefixo}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}@e2e.teste`
}

async function cadastrar(page: Page, nome: string, email: string, estudio?: string) {
  await page.goto('/register')
  await page.getByLabel('Nome', { exact: true }).fill(nome)
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha', { exact: true }).fill(SENHA)
  await page.getByLabel('Confirmar senha').fill(SENHA)
  if (estudio) await page.getByLabel(/Nome do estúdio/).fill(estudio)
  await page.getByRole('button', { name: 'Criar conta' }).click()
  // Primeira visita após subir o ambiente pode demorar (Vite compila sob demanda)
  await expect(page).toHaveURL('/', { timeout: 15_000 })
}

async function abrirMenuUsuario(page: Page) {
  // No celular, o menu fica dentro da sidebar recolhida
  if (await page.getByTestId('user-menu').isHidden()) {
    await page.getByRole('button', { name: 'Recolher ou expandir menu' }).click()
  }
  await page.getByTestId('user-menu').click()
}

test('cadastro leva ao workspace e a sessão sobrevive a recarregar a página', async ({
  page,
}, testInfo) => {
  const email = emailUnico('cadastro')
  await cadastrar(page, 'Ana Pixel', email, 'Pixel da Ana')

  await expect(page.getByRole('heading', { name: 'Olá, Ana' })).toBeVisible()
  await expect(page.getByTestId('overview-workspace-name')).toHaveText('Pixel da Ana')
  await page.screenshot({ path: testInfo.outputPath('visao-geral.png'), fullPage: true })

  await page.reload()
  await expect(page.getByRole('heading', { name: 'Olá, Ana' })).toBeVisible()
})

test('sair, errar a senha e entrar de novo', async ({ page }) => {
  const email = emailUnico('login')
  await cadastrar(page, 'Bruno Sprite', email)

  await abrirMenuUsuario(page)
  await page.getByTestId('logout').click()
  await expect(page).toHaveURL('/login')
  await expect(page.getByText('Você saiu da sua conta.')).toBeVisible()

  // Área protegida não abre sem sessão
  await page.goto('/settings')
  await expect(page).toHaveURL('/login?redirect=/settings')

  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha').fill('senha-errada-1')
  await page.getByRole('button', { name: 'Entrar' }).click()
  await expect(page.getByText('E-mail ou senha incorretos.')).toBeVisible()

  await page.getByLabel('Senha').fill(SENHA)
  await page.getByRole('button', { name: 'Entrar' }).click()

  // Volta para onde queria ir
  await expect(page).toHaveURL('/settings')
  await expect(page.getByRole('heading', { name: 'Configurações', level: 2 })).toBeVisible()
})

test('renomear o workspace atualiza a sidebar', async ({ page }, testInfo) => {
  await cadastrar(page, 'Carla Tiles', emailUnico('config'))

  await page.goto('/settings')
  const nome = page.getByLabel('Nome do workspace')
  await expect(nome).toHaveValue('Estúdio de Carla')
  await nome.fill('Tiles da Carla')
  await page.getByLabel('Moeda padrão').selectOption('USD')
  await page.getByRole('button', { name: 'Salvar' }).click()

  await expect(page.getByText('Configurações salvas.')).toBeVisible()
  await page.screenshot({ path: testInfo.outputPath('configuracoes.png'), fullPage: true })

  await page.goto('/')
  await expect(page.getByTestId('overview-workspace-name')).toHaveText('Tiles da Carla')
  await expect(page.getByText('Dólar americano (USD)')).toBeVisible()
})

test('um artista não acessa o workspace de outro', async ({ browser, baseURL }) => {
  const contextoA = await browser.newContext()
  const contextoB = await browser.newContext()
  const paginaA = await contextoA.newPage()
  const paginaB = await contextoB.newPage()

  await cadastrar(paginaA, 'Diana Voxel', emailUnico('isolamento-a'), 'Estúdio da Diana')
  await cadastrar(paginaB, 'Eduardo Bits', emailUnico('isolamento-b'), 'Estúdio do Edu')

  const headers = { Accept: 'application/json', Referer: `${baseURL}/` }
  const workspaceA = await (await paginaA.request.get('/api/v1/workspace', { headers })).json()

  // B tenta ler o workspace de A pelo cabeçalho: 404, sem revelar que existe
  const tentativa = await paginaB.request.get('/api/v1/workspace', {
    headers: { ...headers, 'X-Workspace-Id': workspaceA.data.id },
  })
  expect(tentativa.status()).toBe(404)

  // E a lista de B só tem o workspace dele
  const listaB = await (await paginaB.request.get('/api/v1/workspaces', { headers })).json()
  expect(listaB.data.map((w: { name: string }) => w.name)).toEqual(['Estúdio do Edu'])

  await contextoA.close()
  await contextoB.close()
})
