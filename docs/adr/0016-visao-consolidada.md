# ADR 0016 — Visão consolidada de vários estúdios

Status: aceita (implementada em 2026-12-21)

## Contexto

A especificação lista "visão consolidada" no plano Studio. Com equipes (ADR 0013), uma pessoa pode participar de vários estúdios, mas só via um por vez: para saber o que estava atrasado em cada um, precisava trocar de estúdio várias vezes. Era o último pendente do ADR 0013.

## Decisões

1. **Página "Todos os estúdios"** (`/studios`), no menu só para quem participa de mais de um estúdio. Mostra: totais somados, um cartão por estúdio (papel, plano, pessoas, comissões ativas e atrasadas, tarefas abertas e atrasadas, o que está com a pessoa, recebido no mês) e os prazos de todos juntos.
2. **Isolamento igual ao de sempre.** `GET /api/v1/studios/overview` fica fora do middleware de estúdio, mas não consulta nada sem filtro: percorre os estúdios da pessoa e, para cada um, define o estúdio atual com o papel e as permissões dela ali. Assim as consultas usam o mesmo escopo global e as mesmas regras da Visão geral. Estúdio de que a pessoa não participa nunca entra.
3. **Dinheiro só onde a pessoa vê o financeiro.** Nos outros estúdios o cartão mostra "Sem acesso". O total soma por moeda, só desses estúdios; BRL e USD nunca se misturam e nada é convertido.
4. **Prazos:** comissões em andamento (sem as concluídas) e tarefas abertas, atrasadas ou com prazo nos próximos 14 dias. "Hoje" é calculado no fuso de cada estúdio. O filtro "Só os meus" usa o responsável (ADR 0015). Até 40 itens.
5. **Abrir no estúdio certo.** Cada prazo leva `?ws=`; o roteador troca de estúdio antes de abrir a comissão ou a tarefa. O botão "Abrir este estúdio" troca e vai para a Visão geral dele.
6. **Sem plano específico.** Quem participa de mais de um estúdio já depende de alguém ter o Studio para convidar; exigir o Studio de novo da pessoa convidada não faria sentido.

## Consequências

- Sem gráficos nem histórico consolidado: a página é um painel de acompanhamento, não um relatório.
- O custo cresce com o número de estúdios (algumas consultas por estúdio). Para quem participa de poucos, é imediato; com dezenas, pode precisar de cache.
