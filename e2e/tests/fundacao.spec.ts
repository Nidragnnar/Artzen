import { expect, test } from '@playwright/test'

// Fase 0: frontend e API integrados, serviços respondendo de verdade

test('API responde o health com todos os serviços operando', async ({ request }) => {
  const response = await request.get('/api/v1/health')
  expect(response.status()).toBe(200)

  const body = await response.json()
  expect(body.data.status).toBe('ok')
  for (const service of ['database', 'redis', 'storage']) {
    expect(body.data.services[service].status).toBe('ok')
  }
})

test('API devolve erro em JSON padronizado para rota inexistente', async ({ request }) => {
  const response = await request.get('/api/v1/rota-que-nao-existe')
  expect(response.status()).toBe(404)
  expect(await response.json()).toMatchObject({ code: 'not_found' })
})

test('tela de status mostra os serviços vindos da API', async ({ page }, testInfo) => {
  await page.goto('/status')
  await expect(page).toHaveTitle(/ArtistHub/)
  await expect(page.getByRole('heading', { name: 'Status do sistema' })).toBeVisible()

  for (const service of ['database', 'redis', 'storage']) {
    await expect(page.getByTestId(`status-${service}`)).toHaveText('Operando')
  }

  await page.screenshot({ path: testInfo.outputPath('status-escuro.png'), fullPage: true })

  // Alterna para o tema claro
  await page.getByRole('button', { name: 'Usar tema claro' }).click()
  await expect(page.locator('html')).not.toHaveClass(/dark/)
  await page.screenshot({ path: testInfo.outputPath('status-claro.png'), fullPage: true })
})
