import { expect, test, type Browser, type TestInfo } from '@playwright/test'
import { cadastrar, emailUnico, testarPro } from './helpers'

// Fase 4: portal do cliente (link seguro, só o liberado) e portfólio público em /@slug

const PNG = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
  'base64',
)

// Visitante sem conta: navegador novo, sem cookies do artista (contexto novo não herda o baseURL)
async function visitante(browser: Browser, testInfo: TestInfo) {
  const context = await browser.newContext({
    locale: 'pt-BR',
    baseURL: testInfo.project.use.baseURL,
  })
  return { context, page: await context.newPage() }
}

test('portal do cliente mostra só o que foi liberado e o link pode ser revogado', async ({
  page,
  browser,
}, testInfo) => {
  await cadastrar(page, 'Júlia Sprites', emailUnico('portal'))
  await testarPro(page) // links de acompanhamento são do Pro

  await page.goto('/clients')
  await page.getByRole('button', { name: 'Novo cliente' }).first().click()
  await page.getByRole('dialog').getByLabel('Nome', { exact: true }).fill('Caio Cliente')
  await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByRole('heading', { name: 'Caio Cliente' })).toBeVisible()
  await page.getByRole('button', { name: 'Nova comissão' }).click()
  await page.getByLabel('Título').fill('Mago 32x32')
  await page.getByLabel('Preço').fill('750,00')
  await page.getByLabel('Observações internas').fill('Cliente pediu desconto, não dar.')
  await page.getByLabel('Informações de entrega').fill('PNG transparente + GIF animado.')
  await page.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByRole('heading', { name: 'Mago 32x32' })).toBeVisible()
  await page.getByTestId('change-status').click()
  await page.getByRole('menuitem', { name: 'Aceita' }).click()
  await expect(page.getByTestId('commission-status')).toHaveText('Aceita')

  // Uma atualização para o cliente e uma nota só minha
  await page.getByPlaceholder(/O que avançou/).fill('Rascunho aprovado, começando as cores.')
  await page.getByLabel('Progresso (%)').fill('50')
  await page.getByLabel('Mostrar ao cliente').check()
  await page.getByRole('button', { name: 'Adicionar', exact: true }).click()
  await expect(page.getByText('Atualização registrada.').first()).toBeVisible()
  await page.getByPlaceholder(/O que avançou/).fill('Nota privada: refazer o cajado.')
  await page.getByRole('button', { name: 'Adicionar', exact: true }).click()
  await expect(page.getByTestId('commission-updates').getByText('Nota privada')).toBeVisible()

  // Dois arquivos; só a prévia é liberada
  const arquivos = page.getByTestId('linked-files')
  for (const nome of ['previa-mago.png', 'rascunho-interno.png']) {
    await arquivos
      .getByTestId('file-input')
      .setInputFiles({ name: nome, mimeType: 'image/png', buffer: PNG })
    await expect(arquivos.getByRole('img', { name: nome })).toBeVisible()
  }
  await arquivos.getByRole('button', { name: /previa-mago\.png/ }).click()
  await page.getByRole('dialog').getByLabel('Liberar no portal do cliente').check()
  await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Arquivo atualizado.')).toBeVisible()
  await expect(arquivos.getByText('Cliente vê')).toHaveCount(1)

  // Link de acompanhamento: o endereço aparece uma vez
  const links = page.getByTestId('share-links')
  await links.getByLabel('Identificação').fill('Discord do Caio')
  await links.getByRole('button', { name: 'Criar link' }).click()
  const url = await page.getByTestId('new-share-link').getByRole('textbox').inputValue()
  expect(url).toMatch(/\/portal\/[A-Za-z0-9]{48}$/)
  await expect(links.getByText('Ativo')).toBeVisible()
  await page.screenshot({
    path: testInfo.outputPath('comissao-portal.png'),
    fullPage: true,
  })

  // Cliente abre sem conta
  const cliente = await visitante(browser, testInfo)
  await cliente.page.goto(url)
  const portal = cliente.page.getByTestId('client-portal')
  await expect(cliente.page.getByTestId('portal-title')).toHaveText('Mago 32x32')
  await expect(portal.getByText('Aceita').first()).toBeVisible()
  await expect(portal.getByText('50%', { exact: true })).toBeVisible()
  await expect(portal.getByText('Rascunho aprovado, começando as cores.')).toBeVisible()
  await expect(cliente.page.getByTestId('portal-delivery')).toContainText('PNG transparente')
  await expect(cliente.page.getByTestId('portal-files').getByText('previa-mago.png')).toBeVisible()
  await expect(portal.getByRole('img', { name: 'previa-mago.png' })).toBeVisible()
  const texto = await portal.innerText()
  for (const proibido of ['Nota privada', 'rascunho-interno', 'desconto', 'R$', '750']) {
    expect(texto).not.toContain(proibido)
  }
  const download = await cliente.page.request.get(
    (await portal.getByRole('link', { name: 'Baixar' }).getAttribute('href'))!,
  )
  expect(download.status()).toBe(200)
  await cliente.page.screenshot({
    path: testInfo.outputPath('portal-cliente.png'),
    fullPage: true,
  })

  // Revogado: o cliente perde o acesso
  await links.getByRole('button', { name: 'Revogar' }).click()
  await page.getByRole('alertdialog').getByRole('button', { name: 'Revogar' }).click()
  await expect(page.getByText('Link revogado.')).toBeVisible()
  await expect(links.getByText('Revogado')).toBeVisible()
  await cliente.page.reload()
  await expect(cliente.page.getByText('Este link não está mais ativo')).toBeVisible()
  await cliente.context.close()
})

test('portfólio público mostra só trabalhos públicos e some ao despublicar', async ({
  page,
  browser,
}, testInfo) => {
  await cadastrar(page, 'Otto Tiles', emailUnico('portfolio'))
  const slug = `otto-${testInfo.project.name}-${Date.now().toString(36)}`

  await page.goto('/portfolio')
  await expect(page.getByText('Nenhum trabalho no portfólio')).toBeVisible()

  // Trabalho público com capa enviada pelo seletor
  async function novoTrabalho(titulo: string, arquivo: string, privado = false) {
    await page.getByTestId('new-portfolio-item').click()
    const dialogo = page.getByTestId('portfolio-item-dialog')
    await dialogo.getByLabel('Título').fill(titulo)
    await dialogo.getByLabel('Categoria').fill('Tilesets')
    await dialogo.getByTestId('choose-cover').click()
    const seletor = page.getByTestId('image-picker')
    await seletor
      .getByTestId('file-input')
      .setInputFiles({ name: arquivo, mimeType: 'image/png', buffer: PNG })
    await expect(seletor.getByRole('button', { name: arquivo })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    await seletor.getByTestId('picker-confirm').click()
    await expect(dialogo.getByRole('img', { name: arquivo })).toBeVisible()
    if (privado) await dialogo.getByLabel('Público').uncheck()
    await dialogo.getByRole('button', { name: 'Salvar' }).click()
    await expect(page.getByText('Trabalho adicionado ao portfólio.').first()).toBeVisible()
  }
  await novoTrabalho('Floresta 16x16', 'floresta.png')
  await novoTrabalho('Projeto sob sigilo', 'sigilo.png', true)
  await expect(page.getByTestId('portfolio-items').getByRole('listitem')).toHaveCount(2)
  await expect(page.getByText('1 trabalho fora da página pública')).toBeVisible()

  // Página pública
  const perfil = page.getByTestId('portfolio-profile')
  await perfil.getByLabel('Endereço').fill(slug)
  await perfil.getByLabel('Nome de exibição').fill('Otto Tiles')
  await perfil.getByLabel('Biografia').fill('Tilesets para jogos indie.')
  await perfil.getByLabel('Página publicada').check()
  await perfil.getByRole('button', { name: 'Salvar' }).click()
  await expect(page.getByText('Página pública salva.')).toBeVisible()
  await expect(page.getByTestId('open-public-portfolio')).toHaveAttribute('href', `/@${slug}`)
  await page.screenshot({
    path: testInfo.outputPath('portfolio-editor.png'),
    fullPage: true,
  })

  const visita = await visitante(browser, testInfo)
  const resposta = await visita.page.goto(`/@${slug}`)
  expect(resposta?.status()).toBe(200)
  await expect(visita.page.getByRole('heading', { name: 'Otto Tiles' })).toBeVisible()
  await expect(visita.page.getByText('Floresta 16x16')).toBeVisible()
  await expect(visita.page.getByText('Projeto sob sigilo')).toHaveCount(0)
  await expect(visita.page.locator('meta[property="og:image"]')).toHaveCount(1)
  const capa = visita.page.getByRole('img', { name: 'Floresta 16x16' })
  await expect(capa).toBeVisible()
  // Imagem com carregamento preguiçoso: espera terminar
  await expect.poll(() => capa.evaluate((img: HTMLImageElement) => img.naturalWidth)).toBe(1)
  await visita.page.screenshot({
    path: testInfo.outputPath('portfolio-publico.png'),
    fullPage: true,
  })
  await visita.page.getByText('Floresta 16x16').click()
  await expect(visita.page.getByRole('heading', { name: 'Floresta 16x16' })).toBeVisible()

  // Despublicado: endereço some
  await perfil.getByLabel('Página publicada').uncheck()
  const salvo = page.waitForResponse(
    (r) => r.url().endsWith('/api/v1/portfolio') && r.request().method() === 'PUT',
  )
  await perfil.getByRole('button', { name: 'Salvar' }).click()
  expect((await salvo).status()).toBe(200)
  expect((await visita.page.goto(`/@${slug}`))?.status()).toBe(404)
  await visita.context.close()
})
