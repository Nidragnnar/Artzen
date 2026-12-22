# Relatório — Fase 5: comercialização

Data: 2026-12-20. Critério da especificação: *produto preparado para receber clientes pagantes.* — **atendido em parte, por decisão da própria especificação**: planos, limites, assinatura, teste grátis, primeiros passos, página inicial e guia funcionam de ponta a ponta. A cobrança é manual (comando `plans:set`), porque a especificação pede para não implementar cobrança recorrente nesta etapa. O pagamento online (Stripe ou outro) é a próxima etapa.

Decisões técnicas em [ADR 0011](../adr/0011-fase-5-planos-e-comercializacao.md).

## O que foi implementado

### Backend
- **Tabela `subscriptions`** (uma vigente por workspace) e coluna `workspaces.onboarding_dismissed_at`.
- **Catálogo configurável** em `config/plans.php`: Free (US$ 0), Pro (US$ 5/mês), Studio (US$ 12/mês, "em breve").
- **Limites aplicados:** clientes, comissões ativas (criar, duplicar, desarquivar), armazenamento, trabalhos do portfólio.
- **Recursos do Pro aplicados:** criar link de acompanhamento, relatório anual, banner do portfólio e rodapé sem a marca.
- **API:** `GET /plans` (pública), `GET /billing`, `POST /billing/trial`, `POST /billing/cancel`, `GET /onboarding`, `POST /onboarding/dismiss`.
- **Comando** `php artisan plans:set` para ativar ou encerrar planos manualmente.
- **Histórico:** teste iniciado, plano ativado, encerrado e expirado.
- **Páginas públicas:** página inicial em `/` e guia em `/ajuda`.

### Frontend
- **Plano e uso** (`/settings/plan`, no menu da conta): plano atual, uso com barras, cartões dos planos, teste grátis e encerrar assinatura.
- **Aviso de limite** com o botão "Ver planos" em qualquer tela.
- **Convites do Pro** no lugar do recurso: link do cliente, relatório anual e banner.
- **Primeiros passos** no topo da Visão geral.
- Menu da conta com **Ajuda**. O painel passou para `/dashboard`.

## Verificação

| O quê | Resultado |
|---|---|
| Pest (backend) | 159 testes passando (24 novos: limites, assinatura, primeiros passos, páginas públicas) |
| Larastan e Pint | sem erros |
| Vitest, tipagem e lint | 50 testes passando, sem erros |
| Playwright (computador e celular) | 28 de 28 passando (4 novos da Fase 5; testes das fases 3 e 4 agora ligam o teste do Pro) |

Antes dos testes, fiz backup do banco; depois restaurei e limpei do armazenamento os arquivos de teste.

## Problemas encontrados e corrigidos
- O botão "Ver planos" do aviso não respondia com uma janela aberta: a janela bloqueava cliques fora dela.
- Com a suíte maior, os testes em paralelo batiam no limite de 120 pedidos por minuto da API. O limite agora é configurável.
- Formatação: preço saía "$5.00" e armazenamento "500,0 MB".

## Não testado
- Celular de verdade (só emulação) e leitor de tela.
- Expiração real depois de 14 dias: foi simulada nos testes do backend avançando o relógio.
- Dois pedidos simultâneos no limite exato: a trava existe, mas não há teste de concorrência.

## Pendências
- Pagamento online (Stripe ou outro) e emissão de recibo.
- Studio: convites de equipe e permissões.
- Termos de uso e política de privacidade: rascunho publicado ([ADR 0017](../adr/0017-termos-e-privacidade.md)); falta a revisão jurídica.
- ~~Exclusão e exportação de conta pelo próprio usuário (LGPD)~~: feito em 2026-12-21 (ADR 0014).

## Atualização: pagamento online (2026-12-20)

Implementado com Stripe (ADR 0012, guia em `docs/stripe.md`): checkout, portal de assinatura, webhook assinado e idempotente, tolerância de renovação e Stripe CLI opcional no Docker.

- Testado: 13 testes Pest com webhooks assinados como o Stripe assina (ativação, repetição, renovação, cancelamento no fim do período, falha de pagamento, isolamento entre estúdios, permissões, Stripe fora do ar); tela verificada no navegador com um evento simulado.
- Não testado: conta Stripe real (checkout, portal e Stripe CLI dependem da sua chave de teste).
