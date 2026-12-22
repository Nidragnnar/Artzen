# Relatório — Visão consolidada de vários estúdios (2026-12-21)

Decisões no [ADR 0016](../adr/0016-visao-consolidada.md).

## O que foi feito

- Página "Todos os estúdios" no menu (só aparece com mais de um estúdio).
- Totais de todos os estúdios: comissões ativas e atrasadas, tarefas abertas e as que estão com a pessoa.
- Recebido no mês, por moeda, só dos estúdios em que a pessoa vê o financeiro.
- Um cartão por estúdio, com papel, plano, pessoas, números, o que está com a pessoa e um botão para abrir o estúdio.
- Próximos prazos de todos os estúdios juntos (atrasados primeiro), com o filtro "Só os meus"; cada um abre no estúdio certo.

## Testes

- Backend: 219 testes (4 novos: estúdios da pessoa sem os de fora, dinheiro só com permissão e soma por moeda, filtro "só os meus" e limites de prazo, login obrigatório). Análise estática sem erros.
- Frontend: 53 testes; tipagem, lint e build sem erros.
- Ponta a ponta: o teste novo (duas pessoas, dois estúdios, dinheiro escondido, filtro, abrir a tarefa no estúdio da outra pessoa) passa no computador e no celular. Na suíte completa, 41 de 42: o teste antigo da equipe estourou o tempo no celular com a máquina lenta (a suíte levou 6,9 min em vez de 3); rodando sozinho, passou.
- Telas conferidas por captura no computador e no celular; a página não rola para o lado.

## Corrigido no caminho

- "Com você" quebrava a linha no meio no celular; agora comissões e tarefas ficam uma em cada linha.
- O teste dependia do fuso do servidor (UTC) perto da meia-noite; agora usa o fuso do estúdio.

## Não testado

- Pessoa com muitos estúdios (os testes usam dois ou três).
- Celular de verdade e leitor de tela.
