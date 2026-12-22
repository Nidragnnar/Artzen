import { execSync } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import { readFileSync } from 'node:fs'
import { deflateSync } from 'node:zlib'
import { expect, test, type Page } from '@playwright/test'
import { cadastrar, emailUnico, SENHA } from './helpers'

// Segundo estúdio, reabrir comissão, planilha, miniaturas e interface em inglês (ADR 0019)

const workspaceAtual = (page: Page) => page.evaluate(() => localStorage.getItem('artzen.workspace'))

// Abre o seletor de estúdios; no celular ele fica dentro do menu lateral recolhido
async function abrirSeletor(page: Page, rotuloMenu = 'Recolher ou expandir menu') {
  const seletor = page.getByTestId('workspace-switcher')
  if (!(await seletor.isVisible())) await page.getByRole('button', { name: rotuloMenu }).click()
  await seletor.click()
}

// Cabeçalhos para chamar a API direto com a sessão da página (Sanctum SPA)
async function cabecalhos(page: Page) {
  const xsrf = (await page.context().cookies()).find((c) => c.name === 'XSRF-TOKEN')?.value ?? ''
  const headers = {
    Accept: 'application/json',
    Referer: new URL(page.url()).origin + '/',
    'X-XSRF-TOKEN': decodeURIComponent(xsrf),
  }
  const ws = (await (await page.request.get('/api/v1/workspace', { headers })).json()).data.id
  return { ...headers, 'X-Workspace-Id': ws as string }
}

// PNG de ruído (não comprime), grande o bastante para ganhar miniatura
function pngGrande(w = 1200, h = 900): Buffer {
  const crcTable = Array.from({ length: 256 }, (_, n) => {
    let c = n
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1
    return c >>> 0
  })
  const crc = (buf: Buffer) => {
    let c = 0xffffffff
    for (const b of buf) c = crcTable[(c ^ b) & 0xff]! ^ (c >>> 8)
    return (c ^ 0xffffffff) >>> 0
  }
  const chunk = (type: string, data: Buffer) => {
    const len = Buffer.alloc(4)
    len.writeUInt32BE(data.length)
    const body = Buffer.concat([Buffer.from(type), data])
    const sum = Buffer.alloc(4)
    sum.writeUInt32BE(crc(body))
    return Buffer.concat([len, body, sum])
  }
  const ihdr = Buffer.alloc(13)
  ihdr.writeUInt32BE(w, 0)
  ihdr.writeUInt32BE(h, 4)
  ihdr.set([8, 2, 0, 0, 0], 8)
  // Bytes aleatórios não comprimem: o arquivo fica com alguns MB
  const raw = randomBytes((w * 3 + 1) * h)
  for (let y = 0; y < h; y++) raw[y * (w * 3 + 1)] = 0
  return Buffer.concat([
    Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]),
    chunk('IHDR', ihdr),
    chunk('IDAT', deflateSync(raw)),
    chunk('IEND', Buffer.alloc(0)),
  ])
}

test('Free não cria outro estúdio; com plano pago cria e já entra nele', async ({ page }) => {
  test.setTimeout(120_000)
  await cadastrar(page, 'Ana Estúdios', emailUnico('estudios'), 'Pixel da Ana')

  // No Free: o servidor recusa e explica
  await abrirSeletor(page)
  await page.getByTestId('workspace-create').click()
  const dialogo = page.getByRole('dialog')
  await dialogo.getByLabel('Nome do estúdio').fill('Pixel Kids')
  await dialogo.getByRole('button', { name: 'Criar estúdio' }).click()
  await expect(
    page.getByText(/No plano Free você pode ter 1 estúdio próprio/).first(),
  ).toBeVisible()
  await dialogo.getByRole('button', { name: 'Cancelar' }).click()

  // Estúdio atual no Pro (ativação manual): agora cria
  execSync(`docker compose exec -T php php artisan plans:set ${await workspaceAtual(page)} pro`, {
    cwd: '..',
    stdio: 'pipe',
  })
  await abrirSeletor(page)
  await page.getByTestId('workspace-create').click()
  await dialogo.getByLabel('Nome do estúdio').fill('Pixel Kids')
  await dialogo.getByRole('button', { name: 'Criar estúdio' }).click()
  await expect(page.getByText('Estúdio Pixel Kids criado. Você já está nele.')).toBeVisible()
  await expect(page.getByTestId('workspace-name')).toHaveText('Pixel Kids')
  await expect(page.getByTestId('overview-workspace-name')).toHaveText('Pixel Kids')

  // Os dois aparecem no seletor
  await abrirSeletor(page)
  await expect(page.getByRole('menuitem', { name: 'Pixel da Ana' })).toBeVisible()
  await expect(page.getByRole('menuitem', { name: 'Pixel Kids' })).toBeVisible()
})

test('reabre comissão entregue, exporta a planilha e mostra miniatura', async ({
  page,
}, testInfo) => {
  test.setTimeout(180_000)
  await cadastrar(page, 'Bia Reabre', emailUnico('reabre'))
  const api = await cabecalhos(page)
  const cliente = (
    await (
      await page.request.post('/api/v1/clients', { headers: api, data: { name: 'Caio' } })
    ).json()
  ).data
  const comissao = (
    await (
      await page.request.post('/api/v1/commissions', {
        headers: api,
        data: {
          client_id: cliente.id,
          title: 'Retrato 64x64',
          price_amount: 12345,
          currency: 'BRL',
          status: 'accepted',
        },
      })
    ).json()
  ).data
  for (const status of ['in_progress', 'completed', 'delivered']) {
    const r = await page.request.post(`/api/v1/commissions/${comissao.id}/status`, {
      headers: api,
      data: { status },
    })
    expect(r.status()).toBe(200)
  }

  // Reabrir pela tela
  await page.goto(`/commissions/${comissao.id}`)
  await expect(page.getByTestId('commission-status')).toHaveText('Entregue')
  await page.getByTestId('change-status').click()
  await expect(page.getByText('Reabrir como')).toBeVisible()
  await page.getByRole('menuitem', { name: 'Em produção' }).click()
  await expect(page.getByTestId('commission-status')).toHaveText('Em produção')

  // Imagem grande enviada pela comissão: a grade pede a miniatura, que vira WebP na fila
  const arquivos = page.getByTestId('linked-files')
  await arquivos
    .getByTestId('file-input')
    .setInputFiles({ name: 'ilustracao.png', mimeType: 'image/png', buffer: pngGrande() })
  await expect(page.getByText('1 arquivo enviado.')).toBeVisible()
  const src = (await arquivos.getByRole('img', { name: 'ilustracao.png' }).getAttribute('src'))!
  expect(src).toContain('thumb=1')
  await expect
    .poll(
      async () =>
        (await page.request.get(src, { headers: { Referer: api.Referer } })).headers()[
          'content-type'
        ],
      {
        timeout: 30_000,
      },
    )
    .toBe('image/webp')

  // Planilha do mês: o pagamento registrado pela API aparece com vírgula decimal
  await page.request.post('/api/v1/transactions', {
    headers: api,
    data: {
      type: 'income',
      description: 'Sinal do retrato',
      amount: 5000,
      commission_id: comissao.id,
      occurred_on: new Date().toISOString().slice(0, 10),
    },
  })
  await page.goto('/finance')
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByTestId('finance-export').click(),
  ])
  expect(download.suggestedFilename()).toMatch(/^artzen-lancamentos-\d{4}-\d{2}\.csv$/)
  const csv = readFileSync(await download.path(), 'utf-8')
  expect(csv).toContain('Data;Tipo;Descrição;Categoria;Situação;Moeda;Valor;Comissão;Cliente')
  expect(csv).toContain(';Receita;"Sinal do retrato";;Pago;BRL;50,00;"Retrato 64x64";Caio')
  await page.screenshot({ path: testInfo.outputPath('financeiro.png'), fullPage: true })
})

test('interface em inglês: na entrada, nas configurações e nas mensagens do servidor', async ({
  page,
  browser,
}) => {
  test.setTimeout(120_000)
  const email = emailUnico('idioma')
  await cadastrar(page, 'Duda Idioma', email)

  // Configurações → Idioma
  await page.goto('/settings')
  await page.getByTestId('language-select').selectOption('en')
  await expect(page.getByRole('heading', { name: 'Settings', level: 2 })).toBeVisible()
  await page.goto('/dashboard')
  await expect(page.getByRole('heading', { name: 'Hi, Duda' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Commissions' }).first()).toBeAttached()

  // Mensagem do servidor (limite do Free) também em inglês
  await abrirSeletor(page, 'Collapse or expand menu')
  await page.getByTestId('workspace-create').click()
  await page.getByRole('dialog').getByLabel('Studio name').fill('Second')
  await page.getByRole('dialog').getByRole('button', { name: 'Create studio' }).click()
  await expect(page.getByText(/On the Free plan you can own 1 studio/).first()).toBeVisible()

  // Na tela de entrar, sem sessão: escolha fica guardada no aparelho
  const outra = await (await browser.newContext()).newPage()
  await outra.goto('/login')
  await expect(outra.getByText('Acesse seu espaço de trabalho.')).toBeVisible()
  await outra.getByTestId('auth-language').getByRole('button', { name: 'English' }).click()
  await expect(outra.getByText('Access your workspace.')).toBeVisible()
  await outra.getByLabel('Email').fill(email)
  await outra.getByLabel('Password').fill(SENHA + 'x')
  await outra.getByRole('button', { name: 'Sign in' }).click()
  await expect(outra.getByText(/do not match our records|credentials/i)).toBeVisible()
  await outra.reload()
  await expect(outra.getByText('Access your workspace.')).toBeVisible()
  await outra.close()
})
