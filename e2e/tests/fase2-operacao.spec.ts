import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico } from './helpers'

// Fase 2: cliente → comissão → status → atualização → tarefa no quadro, contra a API real

test('fluxo do artista de ponta a ponta', async ({ page, isMobile }, testInfo) => {
  await cadastrar(page, 'Fernanda Pixel', emailUnico('fluxo'))

  // Cliente
  await page.goto('/clients')
  await page.getByRole('button', { name: 'Novo cliente' }).first().click()
  const dialogo = page.getByRole('dialog')
  await dialogo.getByLabel('Nome', { exact: true }).fill('Gabriel Sprites')
  await dialogo.getByLabel(/Plataforma de contato/).selectOption('discord')
  await dialogo.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByRole('heading', { name: 'Gabriel Sprites' })).toBeVisible()
  await expect(page.getByText('Cliente cadastrado.')).toBeVisible()

  // Comissão a partir do cliente (cliente já vem escolhido)
  await page.getByRole('button', { name: 'Nova comissão' }).click()
  await page.getByLabel('Título').fill('Tileset de floresta')
  await page.getByLabel('Preço').fill('320,00')
  await page.getByLabel(/Referências visuais/).fill('isso não é link')
  await page.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Linha 1: use um link')).toBeVisible()
  await page.getByLabel(/Referências visuais/).fill('https://example.com/ref.png')
  await page.getByRole('button', { name: 'Salvar' }).click()

  await expect(page.getByRole('heading', { name: 'Tileset de floresta' })).toBeVisible()
  await expect(page.getByText('R$ 320,00').first()).toBeVisible()
  await expect(page.getByTestId('commission-status')).toHaveText('Consulta')

  // Só transições válidas: de Consulta não dá para ir direto a Entregue
  await page.getByTestId('change-status').click()
  await expect(page.getByRole('menuitem', { name: 'Entregue' })).toHaveCount(0)
  await page.getByRole('menuitem', { name: 'Aceita' }).click()
  await expect(page.getByTestId('commission-status')).toHaveText('Aceita')

  // Atualização com progresso
  await page.getByPlaceholder(/O que avançou/).fill('Paleta definida')
  await page.getByLabel('Progresso (%)').fill('30')
  await page.getByRole('button', { name: 'Adicionar', exact: true }).click()
  await expect(page.getByTestId('commission-updates')).toContainText('Paleta definida')
  await expect(page.getByText('30%').first()).toBeVisible()

  // Tarefa ligada à comissão
  await page.getByRole('button', { name: 'Criar tarefa' }).click()
  await page.getByLabel('Título').fill('Tiles de grama')
  await page.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Tarefa criada.')).toBeVisible()
  await page.screenshot({ path: testInfo.outputPath('comissao.png'), fullPage: true })

  // Work Queue: mover pelo menu do cartão (alternativa ao arrastar) e conferir que gravou
  await page.goto('/work-queue')
  await page.getByRole('tab', { name: 'Kanban' }).click()
  const backlog = page.getByTestId('column-backlog')
  await expect(backlog.getByText('Tiles de grama')).toBeVisible()
  await page.getByRole('button', { name: 'Ações: Tiles de grama' }).click()
  await page.getByRole('menuitem', { name: 'Em andamento' }).click()
  await expect(page.getByTestId('column-in_progress').getByText('Tiles de grama')).toBeVisible()

  await page.reload()
  await expect(page.getByTestId('column-in_progress').getByText('Tiles de grama')).toBeVisible()

  // Arrastar e soltar (só no computador)
  if (!isMobile) {
    await page
      .getByTestId('task-card')
      .filter({ hasText: 'Tiles de grama' })
      .dragTo(page.getByTestId('column-review'))
    await expect(page.getByTestId('column-review').getByText('Tiles de grama')).toBeVisible()
    await page.reload()
    await expect(page.getByTestId('column-review').getByText('Tiles de grama')).toBeVisible()
  }
  await page.screenshot({ path: testInfo.outputPath('kanban.png'), fullPage: true })

  // Visão geral com números do banco
  await page.goto('/dashboard')
  await expect(page.getByTestId('kpi-active').getByTestId('kpi-value')).toHaveText('1')
  await expect(page.getByTestId('kpi-clients').getByTestId('kpi-value')).toHaveText('1')
  await expect(page.getByTestId('kpi-tasks').getByTestId('kpi-value')).toHaveText('1')
  await page.screenshot({ path: testInfo.outputPath('visao-geral.png'), fullPage: true })
})

test('busca e filtros da lista de comissões', async ({ page }) => {
  await cadastrar(page, 'Helena Voxel', emailUnico('filtros'))
  // Chamadas diretas à API usam o cookie da sessão + token CSRF (Sanctum SPA)
  const xsrf = (await page.context().cookies()).find((c) => c.name === 'XSRF-TOKEN')?.value ?? ''
  const headers = {
    Accept: 'application/json',
    Referer: new URL(page.url()).origin + '/',
    'X-XSRF-TOKEN': decodeURIComponent(xsrf),
  }
  const ws = (await (await page.request.get('/api/v1/workspace', { headers })).json()).data.id
  const api = { ...headers, 'X-Workspace-Id': ws }

  // Monta os dados pela API (rápido) e confere a tela
  const cliente = (
    await (
      await page.request.post('/api/v1/clients', { headers: api, data: { name: 'Igor' } })
    ).json()
  ).data
  for (const [title, status] of [
    ['Retrato pixel', 'inquiry'],
    ['Sprite animado', 'accepted'],
  ]) {
    const r = await page.request.post('/api/v1/commissions', {
      headers: api,
      data: { client_id: cliente.id, title, price_amount: 10000, currency: 'BRL', status },
    })
    expect(r.status()).toBe(201)
  }

  await page.goto('/commissions')
  await expect(page.getByText('Retrato pixel').filter({ visible: true })).toBeVisible()
  await expect(page.getByText('Sprite animado').filter({ visible: true })).toBeVisible()

  await page.getByRole('searchbox').fill('retrato')
  await expect(page.getByText('Sprite animado')).toHaveCount(0)
  await expect(page.getByText('Retrato pixel').filter({ visible: true })).toBeVisible()

  await page.getByRole('searchbox').fill('')
  await page.getByLabel('Status', { exact: true }).selectOption('accepted')
  await expect(page.getByText('Retrato pixel')).toHaveCount(0)
  await expect(page.getByText('Sprite animado').filter({ visible: true })).toBeVisible()
})
