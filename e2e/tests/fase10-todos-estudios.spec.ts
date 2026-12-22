import { spawnSync } from 'node:child_process'
import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico } from './helpers'

// Pessoa que participa de dois estúdios vê os dois num lugar só e abre o prazo no estúdio certo

function tinker(codigo: string) {
  const r = spawnSync(
    'docker',
    ['compose', 'exec', '-T', 'php', 'php', 'artisan', 'tinker', `--execute=${codigo}`],
    { cwd: '..', encoding: 'utf8' },
  )
  expect(r.status, r.stderr).toBe(0)
}

test('visão consolidada de dois estúdios', async ({ browser }, info) => {
  test.setTimeout(180_000)
  const ana = await (await browser.newContext(info.project.use)).newPage()
  const bia = await (await browser.newContext(info.project.use)).newPage()
  const emailAna = emailUnico('ana')

  await cadastrar(ana, 'Ana', emailAna, 'Estúdio da Ana')
  const wsAna = (await ana.evaluate(() => localStorage.getItem('artzen.workspace')))!
  await cadastrar(bia, 'Bia', emailUnico('bia'), 'Estúdio da Bia')
  const wsBia = (await bia.evaluate(() => localStorage.getItem('artzen.workspace')))!

  // Só um estúdio: o item do menu não aparece
  if (!info.project.name.includes('celular')) {
    await expect(ana.getByRole('link', { name: 'Todos os estúdios' })).toHaveCount(0)
  }

  // Ana entra na equipe da Bia (sem financeiro) e cada estúdio ganha um prazo
  const anaId = `App\\Models\\User::where('email', '${emailAna}')->value('id')`
  tinker(
    `App\\Models\\Workspace::find('${wsBia}')->members()->attach(${anaId}, ['role' => 'member', 'permissions' => []]);` +
      `App\\Models\\Task::withoutGlobalScopes()->forceCreate(['workspace_id' => '${wsBia}', 'assignee_id' => ${anaId}, 'title' => 'Colorir o mapa', 'column' => 'todo', 'position' => 1, 'priority' => 'normal', 'due_date' => now(App\\Models\\Workspace::find('${wsBia}')->timezone)->subDay()->toDateString()]);` +
      `App\\Models\\Task::withoutGlobalScopes()->forceCreate(['workspace_id' => '${wsAna}', 'title' => 'Esboço do logo', 'column' => 'todo', 'position' => 1, 'priority' => 'normal', 'due_date' => now()->addDays(2)->toDateString()]);` +
      `App\\Models\\Transaction::withoutGlobalScopes()->forceCreate(['workspace_id' => '${wsBia}', 'type' => 'income', 'status' => 'paid', 'description' => 'Pagamento secreto', 'amount' => 777700, 'currency' => 'BRL', 'occurred_on' => now()->toDateString()]);`,
  )

  await ana.goto('/studios')
  await expect(ana.getByRole('heading', { name: 'Todos os estúdios', level: 2 })).toBeVisible()
  await expect(ana.locator('[data-studio]')).toHaveCount(2)
  const cartaoBia = ana.getByTestId('studio-Estúdio da Bia')
  await expect(cartaoBia).toContainText('Integrante')
  await expect(cartaoBia).toContainText('Sem acesso')
  await expect(cartaoBia.getByTestId('studio-mine')).toHaveText(/Comissões: 0\s*Tarefas: 1/)
  // Dinheiro do estúdio da Bia não aparece para quem não vê o financeiro
  await expect(ana.getByText('7.777,00')).toHaveCount(0)

  // Prazos dos dois estúdios juntos, atrasado primeiro
  const prazos = ana.getByTestId('studios-deadline')
  await expect(prazos).toHaveCount(2)
  await expect(prazos.first()).toContainText('Colorir o mapa')
  await expect(prazos.first()).toContainText('Estúdio da Bia')
  await expect(prazos.first()).toContainText('Atrasada')

  // "Só os meus" deixa só a tarefa da Ana
  await ana.getByLabel('Só os meus').check()
  await expect(prazos).toHaveCount(1)

  // Abrir o prazo troca para o estúdio da Bia e abre a tarefa
  await prazos.first().click()
  await expect(ana).toHaveURL(/\/work-queue$/)
  await expect(ana.getByRole('dialog').getByLabel('Título')).toHaveValue('Colorir o mapa')
  expect(await ana.evaluate(() => localStorage.getItem('artzen.workspace'))).toBe(wsBia)
})
