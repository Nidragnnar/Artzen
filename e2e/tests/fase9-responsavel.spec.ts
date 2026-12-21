import { spawnSync } from 'node:child_process'
import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico } from './helpers'

// Dona atribui uma tarefa à integrante; ela acha pelo filtro "Comigo" e recebe o aviso

function tinker(codigo: string) {
  const r = spawnSync(
    'docker',
    ['compose', 'exec', '-T', 'php', 'php', 'artisan', 'tinker', `--execute=${codigo}`],
    { cwd: '..', encoding: 'utf8' },
  )
  expect(r.status, r.stderr).toBe(0)
}

test('dona atribui tarefa e comissão à integrante', async ({ browser }, info) => {
  test.setTimeout(180_000)
  const dona = await (await browser.newContext(info.project.use)).newPage()
  const bia = await (await browser.newContext(info.project.use)).newPage()
  const emailBia = emailUnico('bia')

  await cadastrar(dona, 'Ana Dona', emailUnico('dona'), 'Estúdio da Ana')
  const ws = (await dona.evaluate(() => localStorage.getItem('artzen.workspace')))!
  await cadastrar(bia, 'Bia', emailBia)
  tinker(
    `App\\Models\\Workspace::find('${ws}')->members()->attach(App\\Models\\User::where('email', '${emailBia}')->value('id'), ['role' => 'member', 'permissions' => []]);`,
  )

  // Tarefa nova já com responsável
  await dona.goto('/work-queue')
  await dona.getByRole('button', { name: 'Nova tarefa' }).first().click()
  const dialogo = dona.getByRole('dialog')
  await dialogo.getByLabel('Título').fill('Animar o pulo')
  await dialogo.getByLabel(/Responsável/).selectOption({ label: 'Bia' })
  await dialogo.getByRole('button', { name: 'Salvar' }).click()
  await expect(dona.getByText('Tarefa criada.')).toBeVisible()
  await dona.getByRole('button', { name: 'Nova tarefa' }).first().click()
  await dialogo.getByLabel('Título').fill('Revisar paleta')
  await dialogo.getByRole('button', { name: 'Salvar' }).click()
  await expect(dona.getByText('Tarefa criada.').first()).toBeVisible()

  const cartao = dona.getByTestId('task-card').filter({ hasText: 'Animar o pulo' })
  await expect(cartao.getByTestId('task-assignee')).toHaveText('Bia')

  // Bia entra no estúdio da Ana e filtra "Comigo"
  await bia.evaluate((id) => localStorage.setItem('artzen.workspace', id), ws)
  await bia.goto('/work-queue')
  await bia.getByRole('combobox', { name: 'Responsável' }).selectOption('me')
  await expect(bia.getByTestId('task-card')).toHaveCount(1)
  await expect(bia.getByTestId('task-card')).toContainText('Animar o pulo')
  await bia.getByRole('combobox', { name: 'Responsável' }).selectOption('none')
  await expect(bia.getByTestId('task-card')).toHaveCount(1)
  await expect(bia.getByTestId('task-card')).toContainText('Revisar paleta')

  // Comissão: dona marca a Bia na edição; aparece no detalhe e na lista
  tinker(
    `$c = App\\Models\\Client::withoutGlobalScopes()->forceCreate(['workspace_id' => '${ws}', 'name' => 'Cliente Teste']); App\\Models\\Commission::withoutGlobalScopes()->forceCreate(['workspace_id' => '${ws}', 'client_id' => $c->id, 'title' => 'Sprite do herói', 'status' => 'accepted', 'priority' => 'normal', 'currency' => 'BRL', 'price_amount' => 0, 'status_changed_at' => now()]);`,
  )
  await dona.goto('/commissions')
  await dona.getByRole('link', { name: 'Sprite do herói' }).first().click()
  await dona.getByRole('button', { name: 'Editar' }).click()
  await dona
    .getByRole('dialog')
    .getByLabel(/Responsável/)
    .selectOption({ label: 'Bia' })
  await dona.getByRole('dialog').getByRole('button', { name: 'Salvar' }).click()
  await expect(dona.getByText('Bia', { exact: true }).first()).toBeVisible()

  // Link do e-mail (?ws=) abre a comissão no estúdio certo
  const id = dona.url().split('/').pop()!
  await bia.evaluate(() => localStorage.removeItem('artzen.workspace'))
  await bia.goto(`/commissions/${id}?ws=${ws}`)
  await expect(bia.getByRole('heading', { name: 'Sprite do herói' })).toBeVisible()
  await expect(bia).not.toHaveURL(/ws=/)
})
