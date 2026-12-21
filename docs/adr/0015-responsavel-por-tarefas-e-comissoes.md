# ADR 0015 — Responsável por tarefas e comissões

Status: aceita (implementada em 2026-12-21)

## Contexto

Com a equipe do Studio (ADR 0013), várias pessoas trabalham no mesmo estúdio, mas não havia como dizer quem cuida de cada comissão ou tarefa. Era um dos pendentes do ADR 0013.

## Decisões

1. **Um responsável, opcional.** Coluna `assignee_id` em `commissions` e `tasks`, apontando para `users`. Uma pessoa por item: dividir trabalho é feito com tarefas e subtarefas, e um único nome deixa claro quem responde.
2. **Só quem está na equipe do estúdio.** A validação confere `workspace_members` do estúdio ativo; ninguém de fora (nem dono de outro estúdio) pode ser marcado.
3. **Quem sai perde as atribuições daquele estúdio; o trabalho fica.** Ao sair ou ser removido, `TeamManager` põe `assignee_id = null` nas comissões e tarefas daquele estúdio. Conta excluída: o banco faz o mesmo (`nullOnDelete`).
4. **Aviso por e-mail** para quem virou responsável, ao criar ou trocar. Não avisa quem marca a si mesmo, nem quando outro campo muda. O link leva `?ws=` para abrir no estúdio certo mesmo que a pessoa esteja em outro; a Work Queue abre a tarefa por `?task=`.
5. **Filtro nas listas:** "Comigo" (`assignee=me`), "Sem responsável" (`none`) ou uma pessoa. Na Work Queue e em Comissões.
6. **Sem plano específico.** Atribuir não depende do Studio: um estúdio que saiu do Studio continua com a equipe e precisa organizar o trabalho que já existe. O campo só aparece quando há mais de uma pessoa no estúdio.
7. **Qualquer pessoa que pode editar o item pode trocar o responsável.** As permissões de edição continuam as do ADR 0013; não há papel novo.

## Consequências

- A visão consolidada de vários estúdios continua pendente.
- Não há aviso dentro do app (só e-mail) nem lembrete de prazo para o responsável.
