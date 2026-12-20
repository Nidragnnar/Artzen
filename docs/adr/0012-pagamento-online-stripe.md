# ADR 0012 — Pagamento online com Stripe

Status: aceita (implementada em 2026-12-20; aguarda teste com conta Stripe real)

## Contexto

A Fase 5 deixou planos, limites e assinaturas prontos, com ativação manual. O próximo passo é cobrar o Pro com cartão, de forma recorrente, sem o Artzen guardar dados de cartão.

## Decisões

1. **Stripe Checkout + Customer Portal (páginas hospedadas pelo Stripe).** Nada de formulário de cartão no Artzen: menos risco (PCI), menos código e telas já traduzidas.
2. **SDK oficial `stripe/stripe-php`, sem Laravel Cashier.** O Cashier traz a própria tabela `subscriptions` e assume que quem paga é o usuário; aqui quem paga é o workspace e a tabela já existe (ADR 0011). O SDK fica atrás de `StripeGateway`, trocado por uma versão falsa nos testes.
3. **O webhook é a única fonte de ativação.** A volta do checkout não ativa nada (a URL pode ser aberta por qualquer um). Os eventos `customer.subscription.*` trazem o estado inteiro da assinatura, então reprocessar é seguro; ids de evento já tratados ficam em `stripe_events`.
4. **Cliente do Stripe por workspace** (`workspaces.stripe_customer_id`). Metadados `workspace_id` e `plan` vão na sessão e na assinatura; o plano é deduzido pelo id do preço.
5. **Situações do Stripe:** `active`, `trialing` e `past_due` mantêm o plano; `canceled`, `unpaid`, `incomplete`, `incomplete_expired` e `paused` não. Renovação atrasada tem 3 dias de tolerância (`PLANS_GRACE_DAYS`), exceto quando o artista já pediu para não renovar.
6. **Assinatura paga se gerencia só no portal.** O "Cancelar" do Artzen recusa assinaturas do Stripe (senão o Stripe continuaria cobrando) e um segundo checkout é recusado.
7. **Teste grátis + Stripe:** assinar durante o teste encerra o teste e começa a cobrança na hora (o teste do Artzen não vira teste do Stripe).
8. **Só dono e administrador** abrem checkout e portal. Falha do Stripe (chave errada, fora do ar) vira 503 `payment_unavailable` com mensagem clara, e o motivo vai para o log.
9. **Stripe CLI opcional no Docker** (perfil `stripe`) para receber webhooks no computador, e o comando `billing:stripe-setup` cria o preço a partir de `config/plans.php`.

## Consequências

- Preço muda em `config/plans.php` + `billing:stripe-setup` (cria um preço novo; assinaturas antigas continuam no preço antigo até migrar pelo Stripe).
- Studio segue "Em breve": tem `STRIPE_PRICE_STUDIO`, mas só aparece para pagar quando `available` for `true`.
- Impostos, nota fiscal e moeda BRL não foram tratados (cobrança em USD, como a especificação).
