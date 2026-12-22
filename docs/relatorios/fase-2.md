# Relatório — Fase 2: operação principal

Data: 2026-12-19. Critério da especificação: *um artista consegue gerenciar seu fluxo de trabalho de ponta a ponta.* — **atendido**: cliente → comissão → status → atualizações → tarefas no quadro → Visão geral, verificado no navegador e por teste ponta a ponta.

Decisões técnicas em [ADR 0008](../adr/0008-fase-2-operacao.md).

## O que foi implementado

### Backend (38 rotas novas em `/api/v1`)
- **Clientes:** CRUD, busca (nome, e-mail, usuário), filtro por plataforma, ordenação, paginação, lista resumida para formulários, histórico.
- **Comissões:** CRUD, mudança de status com transições validadas, duplicar, arquivar/desarquivar, atualizações (nota e/ou progresso), histórico. Filtros: busca, status, cliente, prioridade, arquivadas, atrasadas; ordenação por criação, prazo, preço, título e última mudança de status.
- **Work Queue:** tarefas com 5 colunas, mover/reordenar persistido, prioridade, prazo, ligação com comissão, subtarefas.
- **Visão geral:** indicadores reais calculados no banco.
- **Histórico de auditoria** (`activity_logs`) nas operações importantes.
- Isolamento por workspace em três camadas: escopo automático, Policies e chaves estrangeiras compostas no banco.

### Frontend
- Menu lateral com Clientes, Comissões e Work Queue.
- **Clientes:** lista (tabela no computador, cartões no celular), busca, filtros, ordenação, paginação; detalhe com informações, observações privadas, comissões do cliente, histórico; criar, editar, excluir com confirmação.
- **Comissões:** lista com filtros; formulário com cliente, preço em BRL/USD, prazo, prioridade, status inicial, descrição, referências (um link por linha) e observações internas; detalhe com "Mudar status" (só transições permitidas), progresso, linha do tempo de atualizações, tarefas ligadas, histórico, duplicar, arquivar e excluir.
- **Work Queue:** Kanban com arrastar e soltar e menu alternativo por teclado; Lista com troca de coluna na linha; Calendário mensal pelos prazos; janela da tarefa com subtarefas. A visualização escolhida fica salva no navegador.
- **Visão geral:** 5 indicadores clicáveis, próximos prazos, comissões por status, atividade recente, últimos clientes e ações rápidas (nova comissão, novo cliente, nova tarefa).

## Verificações

| Verificação | Resultado |
|---|---|
| Pest (backend) | 94 testes, 395 asserções — todos passando |
| Pint / Larastan nível 6 | sem erros |
| Vitest + tipagem + lint (frontend) | 43 testes passando, sem erros |
| Build de produção | ok |
| Playwright (computador + celular) | 18 testes passando (4 novos da Fase 2) |
| Teste manual no navegador | fluxo completo, arrastar e soltar, calendário, subtarefas, celular |

Testes de isolamento (backend): ler, editar, excluir, mudar status, mover tarefa, alterar subtarefa e apagar atualização de outro workspace dão 404; usar cartão de outro workspace como vizinho também; `client_id`/`commission_id` de outro workspace são recusados; vizinho de outra coluna no quadro é recusado.

O teste ponta a ponta do quadro arrasta um cartão de verdade (no computador), recarrega a página e confere que a posição foi gravada.

### Problemas encontrados e corrigidos durante a verificação
- O quadro Kanban alargava a página inteira em telas médias; agora rola por dentro.
- No celular, o título da comissão era espremido até sumir.
- O campo de preço aceitava letras em silêncio ("abc,12" virava R$ 0,12); agora recusa.
- Título do calendário saía "Dezembro De 2026".
- Seletor de coluna da Lista ficava estreito demais.

O banco de desenvolvimento teve backup antes dos testes e foi restaurado depois.

## Limitações e pendências
- **Pagamentos e arquivos** ainda não existem: a comissão avisa que pagamentos entram na Fase 3; "Registrar pagamento" não aparece nas ações rápidas.
- **Limites do plano Free** (5 comissões ativas, 10 clientes) não são aplicados ainda (Fase 5).
- Status finais (Entregue, Cancelada) não reabrem; usa-se Duplicar. **Feito depois:** reabrir ([ADR 0019](../adr/0019-estudios-reabrir-planilha-miniaturas-ingles.md)).
- A Work Queue carrega até 1000 tarefas de uma vez (aviso aparece se chegar ao limite); a lista de clientes nos formulários também vai até 1000.
- Os seletores de comissão (filtro da Work Queue e janela da tarefa) mostram as 100 mais recentes.
- No histórico, eventos de tarefa movida/editada não mostram o nome da tarefa, só a mudança.
- Gráficos de receita mensal e evolução ficam para a Fase 3 (dependem do financeiro). A distribuição por status usa barras simples.
- Testado no celular só por emulação; leitor de tela não foi testado.