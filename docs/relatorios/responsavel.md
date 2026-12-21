# Relatório — Responsável por tarefas e comissões (2026-12-21)

Decisões no [ADR 0015](../adr/0015-responsavel-por-tarefas-e-comissoes.md).

## O que foi feito

- Campo "Responsável" nos formulários de comissão e de tarefa (só aparece com mais de uma pessoa no estúdio).
- Nome do responsável no cartão do quadro, na lista de tarefas, na lista de comissões e no detalhe da comissão.
- Filtro por responsável ("Comigo", "Sem responsável" ou uma pessoa) em Comissões e na Work Queue.
- E-mail para quem vira responsável, com link que abre no estúdio certo (`?ws=`) e, na Work Queue, a tarefa direto (`?task=`).
- Quem sai ou é removido da equipe deixa de ser responsável pelo que era dele naquele estúdio; o trabalho fica.

## Testes

- Backend: 215 testes (6 novos: atribuir com e-mail, trocar e tirar, não avisar a si mesmo nem em outra edição, recusar quem não é da equipe ou é de outro estúdio, filtros, saída/remoção da equipe, conta excluída). Análise estática sem erros.
- Frontend: 53 testes; tipagem, lint e build sem erros.
- Ponta a ponta: 40 de 40 (computador e celular). O teste novo tem duas pessoas: a dona cria uma tarefa para a Bia, a Bia acha pelo filtro "Comigo" e "Sem responsável", a dona marca a Bia numa comissão e o link com `?ws=` abre a comissão no estúdio certo.
- E-mail conferido no Mailpit.
- Telas conferidas por captura: quadro, diálogo da tarefa (preenche o responsável ao editar), lista de comissões no computador e no celular.

## Corrigido no caminho

- Assunto do e-mail dizia "responsável por a comissão"; agora "pela comissão".
- O filtro "Todos os responsáveis" ficava cortado; o campo foi alargado.

## Não testado

- Celular de verdade e leitor de tela.
- E-mail numa caixa de entrada real (só Mailpit).
- Estúdio com muitas pessoas (os testes usam duas ou três).

## Pendente

- Visão consolidada de vários estúdios.
- Aviso dentro do app e lembrete de prazo para o responsável.
