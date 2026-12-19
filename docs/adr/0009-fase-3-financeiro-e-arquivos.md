# ADR 0009 — Fase 3: financeiro, pagamentos e biblioteca de arquivos

Status: aceito · Data: 2026-12-19

## Contexto
A Fase 3 registra receitas, despesas e pagamentos de comissões e guarda arquivos dos clientes. A especificação exige BRL e USD desde a modelagem, nenhuma conversão de moeda sem cotação confiável, pagamento independente do andamento do trabalho, validação de tipo de arquivo no backend e nenhuma URL pública permanente para arquivos privados.

## Decisões

### 1. Uma tabela `transactions` para tudo
- `type`: `income` (receita) ou `expense` (despesa). `status`: `pending` (a receber / a pagar), `paid` (recebido / pago) ou `cancelled`.
- Valor sempre positivo, em centavos (`bigint`), com moeda explícita (`currency`). CHECKs no banco garantem tipo, situação, moeda e valor > 0.
- Pagamento de comissão = receita ligada à comissão. Ela herda **o cliente e a moeda da comissão**; a validação recusa moeda ou cliente diferentes.
- Comissão com lançamentos não troca de moeda nem de cliente (evita relatório inconsistente).
- Chaves estrangeiras compostas `(commission_id, workspace_id)` e `(client_id, workspace_id)`, com `ON DELETE SET NULL` só na coluna ligada: excluir a comissão mantém o dinheiro no histórico.

### 2. Situação de pagamento é calculada, não guardada
- `paid` = soma das receitas **recebidas** da comissão; `pending` = soma das receitas **a receber**; `remaining` = max(preço − recebido, 0).
- `PaymentStatus`: não pago, pago em parte, pago. Calculado com `withSum` nas consultas (sem coluna duplicada para ficar desatualizada).
- Pagamento **nunca** muda o status de trabalho (regra da especificação). A tela repete isso ao lado dos pagamentos.

### 3. Relatórios por moeda, nunca somados
- Totais do período por moeda: recebido, a receber, despesas pagas, a pagar e lucro estimado (recebido − despesas pagas). Cancelados ficam fora.
- "Falta receber das comissões" = soma de (preço − recebido) das comissões aceitas em diante, não arquivadas.
- Relatório anual: 12 meses por moeda (só valores efetivados). Gráfico mostra uma moeda por vez, num único eixo.
- Não há conversão BRL ↔ USD. Quando as duas moedas existem, aparecem lado a lado.

### 4. Arquivos privados com link assinado de curta duração
- Conteúdo vai para o disco S3 (SeaweedFS no desenvolvimento) em `workspaces/{workspace}/files/{uuid}.{ext}`. O nome original fica só no banco.
- Tipo validado pela **assinatura dos bytes** (`FileInspector`), não pelo MIME que o navegador informa. Aceitos: PNG, JPG/JPEG, GIF, WEBP, PSD, ZIP, PDF, Aseprite (`config/files.php`). Limite padrão 50 MB por arquivo (`FILES_MAX_UPLOAD_MB`).
- O conteúdo é servido por uma **rota assinada relativa** que expira em 30 minutos (`FILES_LINK_MINUTES`) **e** exige sessão de alguém do workspace do arquivo. Link vazado sem sessão responde 401; sessão de outro estúdio, 404.
- Fora as imagens de prévia, tudo sai como download (`attachment`), com `nosniff` e CSP restritiva: um arquivo enviado não roda como página.
- Excluir apaga o objeto do armazenamento e marca o registro como excluído.
- Tags polimórficas (`tags` + `taggables`, com `workspace_id`), prontas para o portfólio da Fase 4.
- Limite de armazenamento por plano fica para a Fase 5; visibilidade para o cliente, para a Fase 4.

### 5. Correções de segurança encontradas nesta fase
- **Logout que voltava sozinho.** Uma requisição que já estava em andamento no momento do logout terminava depois, regravava a sessão antiga no Redis e devolvia o cookie antigo ao navegador: a pessoa aparecia logada de novo. Agora o logout registra o ID antigo como revogado (`RejectRevokedSession`, prioridade entre iniciar a sessão e autenticar) e qualquer requisição com ele é tratada como deslogada. Reproduzido no ambiente real (200 antes, 401 depois) e coberto por teste.
- **Erro 500 sem sessão.** Requisição à API sem sessão e sem `Accept: application/json` (ex.: link de download colado numa aba nova) tentava redirecionar para uma rota de login inexistente. Agora responde 401.

### 6. Ambiente de desenvolvimento
- PHP-FPM com 16 processos (padrão era 5), porque cada tela faz várias chamadas e o código fica no disco do Windows.
- O entrypoint passa `storage/` e `bootstrap/cache/` para `www-data`: antes, erros do PHP-FPM não chegavam ao log.
- Cores dos gráficos: paleta validada para daltonismo (verificada com script, nos temas claro e escuro); verde e vermelho ficam reservados para situação (recebido, atrasado).
