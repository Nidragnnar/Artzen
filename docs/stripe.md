# Pagamento online com Stripe

O Artzen cobra o plano Pro pelo Stripe: o artista paga na página segura do Stripe e gerencia a assinatura (cartão, recibos, cancelamento) no portal do Stripe. O Artzen nunca vê os dados do cartão.

Sem as variáveis abaixo, nada muda: o botão "Assinar com cartão" não aparece e vale o `BILLING_CONTACT` ou a ativação manual (`plans:set`).

## Ligar no ambiente local (modo de teste)

1. Crie uma conta em https://dashboard.stripe.com e fique no **modo de teste** (nenhuma cobrança é real).
2. Em *Developers → API keys*, copie a **Secret key** (`sk_test_...`) e cole em `backend/.env`:
   ```
   STRIPE_SECRET=sk_test_...
   ```
3. Crie o produto e o preço mensal do Pro (US$ 5,00, de `config/plans.php`):
   ```powershell
   docker compose exec php php artisan billing:stripe-setup
   ```
   O comando mostra a linha `STRIPE_PRICE_PRO=price_...`: copie para o `backend/.env`. Rodar de novo reaproveita o preço existente.
4. Ligue o encaminhador de webhooks (Stripe CLI dentro do Docker):
   ```powershell
   docker compose --profile stripe up -d stripe
   docker compose logs stripe
   ```
   O log mostra `Your webhook signing secret is whsec_...`: copie para o `backend/.env` como `STRIPE_WEBHOOK_SECRET=whsec_...`.
5. No Stripe, em *Settings → Billing → Customer portal*, salve a configuração do portal uma vez (o Stripe exige isso para o botão "Gerenciar assinatura").
6. Teste em http://localhost:8080/settings/plan → **Assinar com cartão**, com o cartão de teste `4242 4242 4242 4242`, qualquer validade futura e qualquer CVC.

## Em produção

- Use a chave `sk_live_...` e crie o preço no modo real com o mesmo comando.
- Em *Developers → Webhooks*, cadastre `https://SEU-DOMINIO/api/v1/webhooks/stripe` com os eventos `checkout.session.completed` e `customer.subscription.*` (created, updated, deleted, paused, resumed). Use o *signing secret* desse endpoint em `STRIPE_WEBHOOK_SECRET`.
- `APP_URL` precisa ser o endereço público: é para lá que o Stripe devolve o artista depois do pagamento.

## Como funciona

- **Assinar:** `POST /api/v1/billing/checkout` cria a sessão de pagamento e o app leva o artista ao Stripe.
- **Ativar:** o plano só muda quando chega o webhook `customer.subscription.created/updated` assinado. A volta do pagamento (`?checkout=success`) só mostra "Ativando o plano…" e confere por até 30 s.
- **Renovar:** cada renovação atualiza o fim do período. Se a renovação atrasar, o Pro continua por `PLANS_GRACE_DAYS` (3) dias.
- **Cancelar:** pelo portal. "Cancelar no fim do período" mantém o Pro até a data paga; cancelamento imediato, falta de pagamento ou estorno da assinatura voltam ao Free na hora (nada é apagado).
- **Eventos repetidos** do Stripe são ignorados (tabela `stripe_events`).
