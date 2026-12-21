# ADR 0013 — Equipe e permissões (plano Studio)

Status: aceita (implementada em 2026-12-20)

## Contexto

O plano Studio prometia "múltiplos integrantes, permissões e gestão de equipe". As tabelas `workspaces` e `workspace_members` (com papéis `owner`, `admin`, `member`) existiam desde a Fase 1, mas não havia como convidar ninguém, e todo integrante podia tudo.

## Decisões

1. **Papéis fixos + 3 permissões para integrantes.** Dono e administrador têm tudo. O integrante trabalha em clientes, comissões, tarefas, arquivos e links de acompanhamento; o dono/administrador libera por pessoa:
   - `finance`: lançamentos, relatórios, valores da Visão geral, pagamentos da comissão e eventos financeiros do histórico;
   - `portfolio`: editar o portfólio público;
   - `delete`: excluir clientes, comissões, arquivos e lançamentos (lançamento pede também `finance`).
   Ficam em `workspace_members.permissions` (jsonb). Um sistema de permissões livre (por tela ou ação) seria mais flexível, mas difícil de entender para quem não programa.
2. **O preço da comissão continua visível para integrantes**: é necessário para conversar com o cliente. O que some é a situação de pagamento e todo o financeiro.
3. **Autorização no backend**: Policies e FormRequests consultam `CurrentWorkspace::can()`; a interface só esconde o que não pode usar. Sem permissão, a resposta é 403 antes da validação (não revela os campos do formulário).
4. **Hierarquia**: administrador cuida só de integrantes; convidar, promover, alterar ou remover administradores é do dono. Ninguém altera o próprio acesso; o dono não sai nem é removido; para deixar o estúdio, passa-o antes para outra pessoa (decisão 9).
5. **Convites por e-mail com token** (48 caracteres, guardado como hash SHA-256), válidos por 7 dias, um por e-mail em aberto por estúdio. Só a conta com o e-mail convidado aceita. O link aparece uma vez na tela, para o caso de o e-mail não chegar.
6. **Vagas**: o limite `members` do plano conta integrantes **e convites em aberto**. Equipe é recurso `team`, só do Studio. Estúdio que sai do Studio mantém quem já está (nada é apagado), mas não convida nem aceita convites novos.
7. **Studio passa a "disponível"** (assinatura pelo Stripe com `STRIPE_PRICE_STUDIO`, ou manual com `plans:set`).
8. **Perda de acesso em tempo real**: o middleware responde 404 `workspace_unavailable` para workspace que a pessoa não tem mais; a interface relê a sessão, troca para outro estúdio e avisa. Um 403 também relê as permissões. Trocar de workspace remonta a página.

9. **Passar o estúdio para outro dono** (2026-12-21). Só o dono, confirmando com a senha (`POST /team/members/{id}/transfer`, 5 tentativas por minuto). Quem recebe vira `owner` (e `workspaces.owner_id`); quem passou vira `admin` e pode sair depois. Numa transação com trava no estúdio: dois pedidos ao mesmo tempo não criam dois donos. Não depende do plano, porque um estúdio que saiu do Studio continua com a equipe e precisa poder mudar de dono. O novo dono recebe e-mail. Assinatura paga continua no cartão de antes até alguém trocar no portal do Stripe; os avisos de cobrança passam a ir para o novo dono. Isso também destrava a exclusão da conta de quem é dono de estúdio com equipe (ADR 0014).

## Consequências

- Um usuário pode participar de vários estúdios (já previsto na Fase 1); o seletor no topo do menu troca entre eles.
- Cada pessoa continua com o próprio estúdio criado no cadastro.
- Pendentes: "visão consolidada" de vários estúdios. Responsável por tarefas e comissões: feito no ADR 0015.
