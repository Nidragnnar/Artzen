import { spawnSync } from 'node:child_process'
import { expect, test } from '@playwright/test'
import { cadastrar, emailUnico, SENHA } from './helpers'

// Dono passa o estúdio para alguém da equipe, vira administrador e pode sair

function tinker(codigo: string) {
  const r = spawnSync(
    'docker',
    ['compose', 'exec', '-T', 'php', 'php', 'artisan', 'tinker', `--execute=${codigo}`],
    {
      cwd: '..',
      encoding: 'utf8',
    },
  )
  expect(r.status, r.stderr).toBe(0)
}

test('dona passa o estúdio para a integrante e sai da equipe', async ({ browser }) => {
  test.setTimeout(180_000)
  const dona = await (await browser.newContext()).newPage()
  const bia = await (await browser.newContext()).newPage()
  const emailDona = emailUnico('dona')
  const emailBia = emailUnico('bia')

  await cadastrar(dona, 'Ana Dona', emailDona, 'Estúdio da Ana')
  const ws = (await dona.evaluate(() => localStorage.getItem('artzen.workspace')))!
  await cadastrar(bia, 'Bia', emailBia)
  // Bia entra direto na equipe (o convite tem teste próprio)
  tinker(
    `App\\Models\\Workspace::find('${ws}')->members()->attach(App\\Models\\User::where('email', '${emailBia}')->value('id'), ['role' => 'member', 'permissions' => []]);`,
  )

  // Enquanto tem equipe, a dona não consegue excluir a conta
  await dona.goto('/settings/privacy')
  await expect(dona.getByTestId('delete-blocked')).toContainText('Estúdio da Ana')

  // Equipe → menu da Bia → Passar o estúdio
  await dona.goto('/settings/team')
  await expect(dona.getByTestId('owner-leave-hint')).toBeVisible()
  const linhaBia = dona.locator(`[data-member="${emailBia}"]`)
  await linhaBia.getByRole('button', { name: 'Ações para Bia' }).click()
  await dona.getByTestId('transfer-open').click()
  await expect(dona.getByRole('alertdialog')).toContainText(
    'Passar o estúdio Estúdio da Ana para Bia?',
  )

  // Senha errada não passa
  await dona.getByTestId('transfer-password').fill('senha-errada')
  await dona.getByTestId('transfer-confirm').click()
  await expect(dona.getByText('A senha não confere.')).toBeVisible()

  await dona.getByTestId('transfer-password').fill(SENHA)
  await dona.getByTestId('transfer-confirm').click()
  await expect(
    dona.getByText('Bia agora é dono do estúdio. Você ficou como administrador.'),
  ).toBeVisible()
  await expect(linhaBia.getByTestId('member-role')).toHaveText('Dono')
  await expect(dona.locator(`[data-member="${emailDona}"]`).getByTestId('member-role')).toHaveText(
    'Administrador',
  )

  // Para a Bia, o estúdio aparece como dela
  await bia.goto('/settings/team')
  await bia.evaluate((id) => localStorage.setItem('artzen.workspace', id), ws)
  await bia.reload()
  await expect(bia.locator(`[data-member="${emailBia}"]`).getByTestId('member-role')).toHaveText(
    'Dono',
  )
  await expect(bia.getByTestId('leave')).toHaveCount(0)

  // A antiga dona já pode sair da equipe e não tem mais estúdio bloqueando a exclusão
  await dona.getByTestId('leave').click()
  await dona.getByRole('alertdialog').getByRole('button', { name: 'Sair da equipe' }).click()
  await expect(dona.getByText(/Você saiu do estúdio/)).toBeVisible()
  await dona.goto('/settings/privacy')
  await expect(dona.getByTestId('delete-card')).toBeVisible()
  await expect(dona.getByTestId('delete-blocked')).toHaveCount(0)
})
