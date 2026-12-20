# Relatório — Equipe e permissões do Studio (2026-12-20)

Decisões no [ADR 0013](../adr/0013-equipe-e-permissoes.md).

## O que foi feito

- Convites por e-mail (Mailpit no ambiente local), página pública do convite, aceite com a conta do e-mail convidado.
- Tela Equipe (Configurações e menu da conta): integrantes, papéis, permissões, convites em aberto, remover e sair.
- Permissões aplicadas no backend: financeiro, portfólio e exclusões; histórico e Visão geral escondem valores para quem não vê o financeiro.
- Studio disponível para assinar; limite de 5 vagas contando convites em aberto.
- Quem é removido durante o uso é avisado e levado ao próprio estúdio.

## Testes

- Backend: 184 testes (12 novos de equipe: convite, aceite, e-mail errado, vencido, revogado, limite, permissões, hierarquia, saída, isolamento entre estúdios, estúdio que saiu do Studio).
- Frontend: 53 testes (3 novos de permissões); tipagem, lint e build sem erros.
- Ponta a ponta: 32 testes, no computador e no celular, incluindo duas pessoas reais (convite → cadastro → aceite → permissão liberada → remoção durante o uso).

## Não testado

- Celular de verdade e leitor de tela.
- E-mail chegando numa caixa real (só no Mailpit local).
- Estúdio com várias pessoas usando ao mesmo tempo por muito tempo.

## Limitações

- O dono não pode transferir o estúdio.
- Não há "responsável" por tarefa ou comissão.
- Permissões alteradas valem no próximo pedido da pessoa ao servidor; telas abertas atualizam ao recarregar ou no próximo 403.
