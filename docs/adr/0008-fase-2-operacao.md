# ADR 0008 — Fase 2: escopo de workspace, fluxo de status, quadro e histórico

Status: aceito · Data: 2026-12-19

## Contexto
A Fase 2 cria os primeiros dados de negócio (clientes, comissões, atualizações, tarefas e subtarefas). Todos pertencem a um workspace e não podem vazar para outro. A especificação também pede fluxo de status com transições validadas, quadro com arrastar e soltar persistido e logs de auditoria.

## Decisões

### 1. Escopo de workspace automático
- Trait `BelongsToWorkspace` (models `Client`, `Commission`, `Task`): escopo global que filtra pelo workspace resolvido e preenche `workspace_id` ao criar.
- Sem workspace resolvido (console, seeders, testes de unidade) o escopo não filtra. Nas rotas da API o workspace sempre existe, porque o middleware roda antes.
- `ResolveWorkspace` foi colocado **antes** de `SubstituteBindings` na prioridade de middlewares. Assim o route model binding já usa o escopo: id de outro workspace na URL vira **404**, sem revelar que o registro existe.
- Policies repetem a checagem (defesa em profundidade). Referências vindas do formulário (`client_id`, `commission_id`) são validadas dentro do workspace.
- No banco, chaves estrangeiras compostas `(x_id, workspace_id)` impedem ligar uma comissão a um cliente de outro workspace mesmo que o código falhe.

### 2. Fluxo de status da comissão
Transições permitidas (`App\Enums\CommissionStatus::transitions()`):

| De | Para |
|---|---|
| Consulta | Orçamento, Aceita, Cancelada |
| Orçamento | Aguardando pagamento, Aceita, Consulta, Cancelada |
| Aguardando pagamento | Aceita, Orçamento, Cancelada |
| Aceita | Em produção, Cancelada |
| Em produção | Revisão, Concluída, Cancelada |
| Revisão | Em produção, Concluída, Cancelada |
| Concluída | Entregue, Revisão, Cancelada |
| Entregue / Cancelada | — (finais) |

- **Mudança em relação ao diagrama proposto no documento 00:** dois atalhos foram acrescentados. *Consulta → Aceita* (pedido fechado na conversa, sem orçamento formal) e *Em produção → Concluída* (trabalho sem etapa de revisão).
- Status muda só pelo endpoint próprio (`POST /commissions/{id}/status`), nunca pelo PUT. Cada mudança gera uma atualização do tipo `status_change` (que não pode ser apagada) e um registro no histórico.
- Pagamento não altera status (regra da especificação). O resumo financeiro entra na Fase 3.
- Status finais não reabrem; para refazer um trabalho, usa-se **Duplicar** (cria uma cópia como Consulta). *Revisto no [ADR 0019](0019-estudios-reabrir-planilha-miniaturas-ingles.md): entregue reabre para produção e cancelada volta a consulta.*
- **Arquivar** só para Concluída, Entregue ou Cancelada; comissão arquivada não muda de status até ser desarquivada.

### 3. Exclusões
- Cliente com comissão ativa não pode ser excluído (erro de validação com explicação).
- Clientes, comissões e tarefas usam soft delete. A comissão mostra o nome do cliente mesmo se ele for excluído.
- Excluir uma comissão desliga as tarefas dela (ficam no quadro, sem comissão), em vez de apagá-las.

### 4. Ordem do quadro
- `tasks.position` é `double`. Ao mover, o cliente envia a coluna e os vizinhos (`after_id`, `before_id`); o backend calcula o ponto médio. Inserção no fim usa a última posição + 1000.
- Quando o espaço entre vizinhos fica menor que 0,0001, a coluna é renumerada (1000, 2000, …) na mesma transação.
- Vizinhos de outra coluna ou de outro workspace são recusados.
- No frontend, o cartão muda de lugar na hora e a lista é recarregada do servidor depois (o banco é a fonte da verdade).
- Alternativa sem arrastar: menu do cartão com "Mover para" e Subir/Descer (teclado e leitor de tela).

### 5. Histórico (auditoria)
- Tabela `activity_logs`: quem, quando, IP, evento, objeto e propriedades (de → para dos campos alterados).
- Campos de texto livre (descrição, observações, notas) são registrados só como "alterado", sem o conteúdo, para não duplicar dados pessoais no log (LGPD).
- O histórico aparece no cliente, na comissão e na Visão geral.

### 6. Visão geral
Indicadores vêm de `GET /api/v1/dashboard`, calculados no banco: comissões ativas, novos pedidos, atrasadas (prazo antes de hoje no fuso do workspace), tarefas abertas e atrasadas, clientes, distribuição por status, próximos prazos (14 dias), últimos clientes e atividade recente. Receita e valores pendentes ficam para a Fase 3.

## Consequências
- Todo model novo de negócio deve usar `BelongsToWorkspace` e ter teste de acesso cruzado.
- Limites do plano Free (5 comissões ativas, 10 clientes) **ainda não são aplicados**; entram na Fase 5.