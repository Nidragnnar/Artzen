# Relatório — Fase 3: financeiro e arquivos

Data: 2026-12-19. Critério da especificação: *o artista consegue acompanhar seu negócio financeiramente e organizar seus arquivos.* — **atendido**: pagamento parcial e completo de comissão → despesa → relatório mensal e anual → arquivo enviado, organizado e excluído → Visão geral com receita real. Verificado por teste ponta a ponta no computador e no celular.

Decisões técnicas em [ADR 0009](../adr/0009-fase-3-financeiro-e-arquivos.md).

## O que foi implementado

### Backend (13 rotas novas em `/api/v1`)
- **Lançamentos:** CRUD de receitas e despesas, com situação (recebido/pago, a receber/a pagar, cancelado), categoria, observações e ligação opcional com comissão ou cliente. Filtros: busca, tipo, situação, moeda, comissão, cliente e período.
- **Pagamentos de comissão:** recebido, a receber, falta receber e situação (não pago, pago em parte, pago) calculados; moeda e cliente herdados da comissão.
- **Relatório:** mensal e anual, por moeda; valor que falta receber das comissões fechadas.
- **Visão geral:** receita do mês, valor a receber e os últimos 6 meses (receita, comissões novas, tarefas concluídas).
- **Arquivos:** envio com validação pela assinatura dos bytes, armazenamento privado (S3), link assinado de 30 minutos que também exige sessão, download, renomear, ligar a comissão/cliente, tags, busca, filtros, exclusão (apaga do armazenamento), espaço ocupado.
- Histórico de auditoria para lançamentos e arquivos.

### Frontend
- Menu com **Financeiro** e **Arquivos**.
- **Financeiro:** troca Mensal/Anual com navegação entre períodos; cartões por moeda (recebido, a receber, despesas, lucro estimado, falta receber); gráfico e tabela anual; histórico com filtros; nova receita/despesa, editar e excluir.
- **Comissão:** cartão de Pagamentos (preço, recebido, falta receber, barra de progresso, lista) com "Registrar pagamento" e "Pagamento completo" (já preenchido com o que falta); cartão de Arquivos com envio direto.
- **Cliente:** histórico de pagamentos e arquivos do cliente.
- **Arquivos:** área de arrastar e soltar (vários arquivos, com progresso), grade com miniaturas (pixel art sem borrar), filtros por nome, tipo, comissão e tag, janela de detalhes com prévia, dados, organização, download e exclusão.
- **Visão geral:** receita do mês e a receber, gráfico de receita mensal (6 meses) e de evolução dos trabalhos, ação rápida "Registrar pagamento". O aviso "chega na Fase 3" saiu.
- No histórico, tarefa movida/editada e comissão editada/arquivada agora mostram o nome (pendência da Fase 2).

## Verificações

| Verificação | Resultado |
|---|---|
| Pest (backend) | 120 testes, 530 asserções — todos passando |
| Pint / Larastan nível 6 | sem erros |
| Vitest + tipagem + lint (frontend) | 44 testes passando, sem erros |
| Build de produção | ok |
| Playwright (computador + celular) | 20 testes passando, 3 rodadas seguidas (2 novos da Fase 3) |
| Armazenamento real (SeaweedFS) | envio, prévia e exclusão pelo navegador |
| Roteiro de sessão no ambiente real | logout não volta mais (200 antes, 401 depois) |

Testes de segurança e isolamento (backend): arquivo com bytes falsos ("virus.png") recusado; extensão não autorizada e arquivo acima do limite recusados; nome com `../` recusado; link sem assinatura, adulterado ou expirado dá 403; link válido nas mãos de outra conta dá 404; sem sessão, 401; lançamentos e arquivos de outro workspace dão 404; comissão de outro workspace é recusada como vínculo.

### Problemas encontrados e corrigidos durante a verificação
- **Logout podia voltar sozinho** (falha que existia desde a Fase 1, ficou visível agora com mais chamadas simultâneas). Detalhes no ADR 0009.
- Link de arquivo aberto sem sessão dava erro 500 em vez de 401 (valia para toda a API).
- Erros do PHP não eram gravados no log (permissão da pasta).
- A confirmação de excluir arquivo abria por baixo da janela do arquivo e não aceitava clique.
- O histórico financeiro podia ficar sem o lançamento recém-criado (dependia do relatório carregar primeiro).
- O cartão de Pagamentos cortava valores na coluna estreita da comissão.
- O relatório anual mostrava gráfico vazio enquanto carregava.
- O gráfico de contagens mostrava eixo "1, 1, 0".
- Salvar ou excluir esperava todas as listas recarregarem antes de liberar o botão.

O banco de desenvolvimento teve backup antes dos testes e foi restaurado depois; os arquivos de teste foram apagados do armazenamento.

## Limitações e pendências
- **Sem conversão de moeda** (por decisão da especificação): BRL e USD aparecem separados.
- Pagamentos são registrados à mão; não há gateway.
- **Limite de armazenamento por plano** não é aplicado ainda (Fase 5); só o limite por arquivo (50 MB).
- **Visibilidade de arquivos para o cliente** fica para a Fase 4 (portal do cliente).
- Prévia só para PNG, JPG, GIF e WEBP; PSD, ZIP, PDF e Aseprite aparecem como ícone e baixam.
- Os seletores de comissão (lançamento, arquivo, filtro) mostram as 100 mais recentes.
- O relatório anual não tem exportação (CSV/PDF).
- Testado no celular só por emulação; leitor de tela não foi testado.
- No ambiente com o código no disco `Z:`, os testes ponta a ponta precisaram de limites de tempo maiores (90 s por teste, 10 s por verificação).
