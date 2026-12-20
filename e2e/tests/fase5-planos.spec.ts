import { expect, test, type Page } from '@playwright/test'
import { cadastrar, emailUnico } from './helpers'

// Fase 5: página inicial pública, primeiros passos, limites do Free, teste grátis e cancelamento

// Cria clientes direto pela API, com a sessão e o CSRF do próprio navegador
async function criarClientes(page: Page, quantos: number) {
  const xsrf = (await page.context().cookies()).find((c) => c.name === 'XSRF-TOKEN')?.value ?? ''
  for (let i = 1; i <= quantos; i++) {
    const r = await page.request.post('/api/v1/clients', {
      data: { name: `Cliente ${i}` },
      // Origem do próprio app: o Sanctum só aceita a sessão vinda dele
      headers: {
        'X-XSRF-TOKEN': decodeURIComponent(xsrf),
        Accept: 'application/json',
        Referer: new URL(page.url()).origin + '/',
      },
    })
    expect(r.status(), await r.text()).toBe(201)
  }
}

test('página inicial pública leva ao cadastro e mostra os planos', async ({ page }, testInfo) => {
  await page.goto('/')
  await expect(page.getByRole('heading', { level: 1 })).toContainText('Seu estúdio criativo')
  const pro = page.locator('[data-plan="pro"]')
  await expect(pro).toContainText('US$ 5')
  await expect(pro).toContainText('Links de acompanhamento para clientes')
  await page.screenshot({ path: testInfo.outputPath('inicio.png'), fullPage: true })

  await page.goto('/ajuda')
  await expect(page.getByRole('heading', { name: 'Guia do Artzen' })).toBeVisible()

  await page.goto('/')
  await page.getByRole('link', { name: 'Criar conta grátis' }).first().click()
  await expect(page).toHaveURL('/register')
})

test('primeiros passos, limite do Free, teste do Pro e cancelamento', async ({
  page,
}, testInfo) => {
  await cadastrar(page, 'Lia Pixel', emailUnico('planos'))

  // Primeiros passos calculados pelos dados
  const passos = page.getByTestId('onboarding')
  await expect(passos).toContainText('0 de 5 concluídos')
  await criarClientes(page, 10)
  await page.reload()
  await expect(passos.locator('[data-step="client"]')).toHaveAttribute('data-done', 'true')
  await expect(passos).toContainText('1 de 5 concluídos')
  await page.screenshot({ path: testInfo.outputPath('primeiros-passos.png'), fullPage: true })

  // Logado, a página inicial leva ao painel
  await page.goto('/')
  await expect(page).toHaveURL('/dashboard')

  // 11º cliente no Free: aviso com atalho para os planos
  await page.goto('/clients')
  await page.getByRole('button', { name: 'Novo cliente' }).first().click()
  await page.getByRole('dialog').getByLabel('Nome', { exact: true }).fill('Onze')
  await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  // Mensagem no formulário e no aviso (este com o atalho)
  await expect(
    page.getByRole('dialog').getByText('Seu plano permite até 10 clientes.', { exact: false }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Ver planos' }).click()
  await expect(page).toHaveURL('/settings/plan')
  await expect(page.locator('[data-limit="clients"]')).toContainText('10 de 10')
  await page.screenshot({ path: testInfo.outputPath('plano-free.png'), fullPage: true })

  // Teste grátis do Pro: sem limite de clientes
  await page.getByTestId('start-trial').click()
  await expect(page.getByText('Teste grátis do Pro iniciado. Aproveite!')).toBeVisible()
  await expect(page.getByTestId('plan-status')).toContainText('Teste grátis até')
  await expect(page.locator('[data-limit="clients"]')).toContainText('Ilimitado')
  await criarClientes(page, 1)
  await page.screenshot({ path: testInfo.outputPath('plano-pro.png'), fullPage: true })

  // Encerrar: volta ao Free, dados ficam, e o teste não pode ser repetido
  await page.getByRole('button', { name: 'Encerrar assinatura' }).click()
  await page.getByRole('alertdialog').getByRole('button', { name: 'Encerrar assinatura' }).click()
  await expect(page.getByText('Assinatura encerrada.', { exact: false })).toBeVisible()
  await expect(page.locator('[data-limit="clients"]')).toContainText('11 de 10')
  await expect(page.getByText('O teste grátis já foi usado neste estúdio.')).toBeVisible()
  await expect(page.getByTestId('start-trial')).toHaveCount(0)

  // Esconder os primeiros passos
  await page.goto('/dashboard')
  await page.getByTestId('onboarding-dismiss').click()
  await expect(page.getByTestId('onboarding')).toHaveCount(0)
  await page.reload()
  await expect(page.getByRole('heading', { level: 2 })).toBeVisible()
  await expect(page.getByTestId('onboarding')).toHaveCount(0)
})
