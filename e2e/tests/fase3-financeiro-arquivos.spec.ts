import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico, testarPro } from './helpers'

// Fase 3: pagamento parcial e completo de uma comissão, despesa, relatório e biblioteca de arquivos

// PNG 1x1 de verdade (o backend confere a assinatura do arquivo)
const PNG = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
  'base64',
)

test('pagamentos, financeiro e arquivos de ponta a ponta', async ({ page }, testInfo) => {
  await cadastrar(page, 'Helena Pixel', emailUnico('financeiro'))

  // Cliente e comissão aceita de R$ 500,00
  await page.goto('/clients')
  await page.getByRole('button', { name: 'Novo cliente' }).first().click()
  await page.getByRole('dialog').getByLabel('Nome', { exact: true }).fill('Igor Retratos')
  await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByRole('heading', { name: 'Igor Retratos' })).toBeVisible()
  await page.getByRole('button', { name: 'Nova comissão' }).click()
  await page.getByLabel('Título').fill('Retrato 64x64')
  await page.getByLabel('Preço').fill('500,00')
  await page.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByRole('heading', { name: 'Retrato 64x64' })).toBeVisible()
  await page.getByTestId('change-status').click()
  await page.getByRole('menuitem', { name: 'Aceita' }).click()
  await expect(page.getByTestId('commission-status')).toHaveText('Aceita')

  // Pagamento parcial (sinal de R$ 200,00): status do trabalho não muda
  const pagamentos = page.getByTestId('commission-payments')
  await expect(pagamentos.getByTestId('payment-status')).toHaveText('Não pago')
  await pagamentos.getByRole('button', { name: 'Registrar pagamento' }).click()
  const dialogo = page.getByRole('dialog')
  await expect(dialogo.getByLabel('Moeda')).toBeDisabled()
  await dialogo.getByLabel('Valor').fill('200,00')
  await dialogo.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Lançamento registrado.')).toBeVisible()
  await expect(pagamentos.getByTestId('payment-status')).toHaveText('Pago em parte')
  await expect(pagamentos.getByTestId('payment-paid')).toHaveText('R$ 200,00')
  await expect(pagamentos.getByTestId('payment-remaining')).toHaveText('R$ 300,00')
  await expect(page.getByTestId('commission-status')).toHaveText('Aceita')

  // Pagamento completo já vem com o que falta
  await pagamentos.getByRole('button', { name: 'Pagamento completo' }).click()
  await expect(page.getByRole('dialog').getByLabel('Valor')).toHaveValue('300,00')
  await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(pagamentos.getByTestId('payment-status')).toHaveText('Pago')
  await expect(page.getByTestId('commission-status')).toHaveText('Aceita')

  // Arquivo enviado pela comissão; arquivo falso é recusado
  const arquivos = page.getByTestId('linked-files')
  await arquivos.getByTestId('file-input').setInputFiles({
    name: 'retrato.png',
    mimeType: 'image/png',
    buffer: PNG,
  })
  await expect(page.getByText('1 arquivo enviado.')).toBeVisible()
  await expect(arquivos.getByRole('img', { name: 'retrato.png' })).toBeVisible()
  await arquivos.getByTestId('file-input').setInputFiles({
    name: 'falso.png',
    mimeType: 'image/png',
    buffer: Buffer.from('não sou uma imagem'),
  })
  await expect(page.getByText(/Não foi possível enviar falso\.png/)).toBeVisible()
  await page.screenshot({ path: testInfo.outputPath('comissao-pagamentos.png'), fullPage: true })

  // Prévia vem do armazenamento privado por link assinado, só com a sessão do estúdio
  const src = await arquivos.getByRole('img', { name: 'retrato.png' }).getAttribute('src')
  expect(src).toContain('signature=')
  const buscar = (url: string) =>
    page.evaluate(async (u) => {
      const r = await fetch(u)
      return { status: r.status, type: r.headers.get('content-type') }
    }, url)
  expect(await buscar(src!)).toEqual({ status: 200, type: 'image/png' })
  expect((await buscar(src!.split('?')[0]!)).status).toBe(403)
  // Link copiado e aberto fora da sessão
  const semSessao = await page.request.get(src!, { headers: { Cookie: '' } })
  expect(semSessao.status()).toBe(401)

  // Despesa no Financeiro e totais do mês
  await page.goto('/finance')
  await page.getByRole('button', { name: 'Nova despesa' }).click()
  const despesa = page.getByRole('dialog')
  await despesa.getByLabel('Descrição').fill('Licença do Aseprite')
  await despesa.getByLabel('Valor').fill('70,00')
  await despesa.getByLabel(/Categoria/).fill('Software')
  await despesa.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Lançamento registrado.')).toBeVisible()

  const resumo = page.getByTestId('finance-summary-BRL')
  await expect(resumo.getByTestId('received')).toHaveText('R$ 500,00')
  await expect(resumo.getByTestId('profit')).toHaveText('R$ 430,00')
  await expect(resumo.getByTestId('receivable')).toHaveText('R$ 0,00')
  await expect(page.getByTestId('transactions').getByRole('listitem')).toHaveCount(3)

  // Filtro do histórico
  await expect(page.getByRole('dialog')).toBeHidden()
  await page.getByLabel('Tipo').selectOption('expense')
  await expect(page.getByTestId('transactions').getByRole('listitem')).toHaveCount(1)
  await page.screenshot({ path: testInfo.outputPath('financeiro.png'), fullPage: true })

  // Relatório anual: no Free mostra o convite; com o teste do Pro, o relatório
  await page.getByRole('tab', { name: 'Anual' }).click()
  await expect(page.locator('[data-upsell="finance_annual"]')).toBeVisible()
  await testarPro(page)
  await page.goto('/finance')
  await page.getByRole('tab', { name: 'Anual' }).click()
  await expect(page.getByTestId('year-table').getByRole('row')).toHaveCount(13)
  await expect(page.getByTestId('year-table')).toContainText('R$ 430,00')
  await page.screenshot({ path: testInfo.outputPath('financeiro-anual.png'), fullPage: true })

  // Biblioteca: renomear com tag, filtrar e excluir
  await page.goto('/files')
  await expect(page.getByTestId('usage')).toContainText('1 arquivos')
  await page.getByTestId('file-grid').getByRole('button').first().click()
  const detalhes = page.getByRole('dialog')
  await detalhes.getByLabel('Nome').fill('retrato-final.png')
  await detalhes.getByLabel(/Tags/).fill('entrega, final')
  await detalhes.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Arquivo atualizado.')).toBeVisible()
  await expect(page.getByTestId('file-grid')).toContainText('retrato-final.png')
  await expect(page.getByRole('dialog')).toBeHidden()
  await page.getByLabel('Tags').selectOption('entrega')
  await expect(page.getByTestId('file-grid').getByRole('listitem')).toHaveCount(1)
  await page.screenshot({ path: testInfo.outputPath('arquivos.png'), fullPage: true })

  await page.getByTestId('file-grid').getByRole('button').first().click()
  await page.getByRole('dialog').getByRole('button', { name: 'Excluir' }).click()
  await page.getByRole('alertdialog').getByRole('button', { name: 'Excluir' }).click()
  await expect(page.getByText('Arquivo excluído.')).toBeVisible()
  await expect(page.getByText('Nenhum arquivo encontrado com esses filtros.')).toBeVisible()

  // Visão geral com receita real do mês
  await page.goto('/dashboard')
  await expect(page.getByTestId('kpi-revenue').getByTestId('kpi-value')).toHaveText('R$ 500,00')
  await expect(page.getByTestId('revenue-chart')).toBeVisible()
  await page.screenshot({ path: testInfo.outputPath('visao-geral.png'), fullPage: true })
})
