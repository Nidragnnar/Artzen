<?php

use App\Mail\PaymentFailedMail;
use App\Models\BillingIncident;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\StripeGateway;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\AuthenticationException;

beforeEach(function () {
    config([
        'services.stripe.secret' => 'sk_test_falso',
        'services.stripe.webhook_secret' => 'whsec_teste',
        'plans.plans.pro.stripe_price' => 'price_pro',
        'plans.plans.studio.stripe_price' => 'price_studio',
    ]);
    [$this->ana, $this->ws] = artista('Ana');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->ws->id);

    // Stripe falso: registra o que o app pediu, sem rede
    $this->gateway = new class extends StripeGateway
    {
        public array $calls = [];

        public function checkoutUrl(Workspace $workspace, string $plan, string $priceId, User $user, string $returnUrl): string
        {
            $this->calls[] = compact('plan', 'priceId', 'returnUrl') + ['customer' => $workspace->stripe_customer_id];

            return 'https://checkout.stripe.com/c/pay/cs_test_1';
        }

        public function portalUrl(string $customerId, string $returnUrl): string
        {
            $this->calls[] = ['portal' => $customerId];

            return 'https://billing.stripe.com/p/session/test_1';
        }

        public function charge(string $id): object
        {
            $this->calls[] = ['charge' => $id];

            return (object) ['id' => $id, 'object' => 'charge', 'customer' => 'cus_123', 'amount' => 500, 'currency' => 'usd'];
        }
    };
    app()->instance(StripeGateway::class, $this->gateway);
});

// Envia um evento assinado como o Stripe faz (cabeçalho Stripe-Signature com HMAC)
function eventoStripe(string $type, array $object, ?string $id = null, string $secret = 'whsec_teste')
{
    $payload = json_encode([
        'id' => $id ?? 'evt_'.uniqid(),
        'object' => 'event',
        'type' => $type,
        'created' => time(),
        'data' => ['object' => $object],
    ]);
    $t = time();
    $sig = hash_hmac('sha256', "$t.$payload", $secret);

    return test()->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t=$t,v1=$sig",
    ], $payload);
}

function assinaturaStripe(array $extra = []): array
{
    return array_replace_recursive([
        'id' => 'sub_123',
        'object' => 'subscription',
        'customer' => 'cus_123',
        'status' => 'active',
        'cancel_at_period_end' => false,
        'cancel_at' => null,
        'metadata' => ['workspace_id' => test()->ws->id, 'plan' => 'pro'],
        'items' => ['object' => 'list', 'data' => [[
            'id' => 'si_1', 'object' => 'subscription_item',
            'price' => ['id' => 'price_pro', 'object' => 'price'],
            'current_period_end' => now()->addMonth()->timestamp,
        ]]],
    ], $extra);
}

it('abre o checkout do Pro e mostra os planos pagáveis', function () {
    $this->getJson('/api/v1/billing')->assertJsonPath('data.stripe.plans', ['pro', 'studio'])->assertJsonPath('data.stripe.portal', false);

    $this->postJson('/api/v1/billing/checkout', ['plan' => 'pro'])
        ->assertOk()->assertJsonPath('data.url', 'https://checkout.stripe.com/c/pay/cs_test_1');
    expect($this->gateway->calls[0])->toMatchArray(['plan' => 'pro', 'priceId' => 'price_pro', 'returnUrl' => 'http://localhost:8080/settings/plan']);

    // Studio também se assina; Free não se paga
    $this->postJson('/api/v1/billing/checkout', ['plan' => 'studio'])->assertOk();
    expect($this->gateway->calls[1])->toMatchArray(['plan' => 'studio', 'priceId' => 'price_studio']);
    $this->postJson('/api/v1/billing/checkout', ['plan' => 'free'])->assertUnprocessable();
});

it('sem Stripe configurado não oferece checkout', function () {
    config(['services.stripe.secret' => null]);

    $this->getJson('/api/v1/billing')->assertJsonPath('data.stripe.plans', []);
    $this->postJson('/api/v1/billing/checkout', ['plan' => 'pro'])->assertUnprocessable();
});

it('integrante comum não abre checkout nem portal', function () {
    $carla = User::factory()->create();
    $this->ws->members()->attach($carla->id, ['role' => 'member']);
    $this->actingAs($carla);

    $this->postJson('/api/v1/billing/checkout', ['plan' => 'pro'])->assertForbidden();
    $this->postJson('/api/v1/billing/portal')->assertForbidden();
});

it('recusa webhook sem assinatura válida', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe(), secret: 'whsec_outro')->assertStatus(400);

    expect(Subscription::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('ativa o Pro quando o Stripe confirma o pagamento', function () {
    eventoStripe('checkout.session.completed', [
        'id' => 'cs_1', 'object' => 'checkout.session', 'mode' => 'subscription',
        'customer' => 'cus_123', 'client_reference_id' => $this->ws->id, 'metadata' => ['workspace_id' => $this->ws->id],
    ])->assertOk();
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();

    $this->getJson('/api/v1/billing')
        ->assertJsonPath('data.plan.code', 'pro')
        ->assertJsonPath('data.subscription.provider', 'stripe')
        ->assertJsonPath('data.stripe.portal', true);
    expect($this->ws->refresh()->stripe_customer_id)->toBe('cus_123');

    // Sem limite de clientes
    Client::factory()->for($this->ws)->count(10)->create();
    $this->postJson('/api/v1/clients', ['name' => 'Onze'])->assertCreated();

    // Já pagante: novo checkout não, cancelar aqui também não (é no portal)
    $this->postJson('/api/v1/billing/checkout', ['plan' => 'pro'])->assertUnprocessable();
    $this->postJson('/api/v1/billing/cancel')->assertUnprocessable();
    $this->postJson('/api/v1/billing/portal')->assertOk()->assertJsonPath('data.url', 'https://billing.stripe.com/p/session/test_1');
});

it('o mesmo evento reenviado não duplica a assinatura', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe(), 'evt_repetido')->assertOk();
    eventoStripe('customer.subscription.created', assinaturaStripe(), 'evt_repetido')->assertOk();
    eventoStripe('customer.subscription.updated', assinaturaStripe())->assertOk();

    expect(Subscription::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('renovação estende o período e cancelamento no fim do período é respeitado', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();
    $novoFim = now()->addMonths(2)->startOfSecond();
    eventoStripe('customer.subscription.updated', assinaturaStripe([
        'cancel_at_period_end' => true,
        'items' => ['data' => [['current_period_end' => $novoFim->timestamp]]],
    ]))->assertOk();

    $this->getJson('/api/v1/billing')
        ->assertJsonPath('data.subscription.cancel_at_period_end', true)
        ->assertJsonPath('data.subscription.current_period_end', $novoFim->toIso8601ZuluString());

    // Quem cancelou perde o Pro no fim do período, sem tolerância
    $this->travelTo($novoFim->addHour());
    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');
});

it('pagamento atrasado mantém o Pro por alguns dias; cancelado volta ao Free', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();

    // Renovação não confirmada ainda: tolerância de 3 dias
    $this->travel(1)->months();
    $this->travel(1)->days();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'pro');

    eventoStripe('customer.subscription.deleted', assinaturaStripe(['status' => 'canceled']))->assertOk();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');
});

it('pagamento que falhou na primeira cobrança não ativa nada', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe(['status' => 'incomplete']))->assertOk();

    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');
});

it('assinar pelo Stripe encerra o teste grátis em andamento', function () {
    $this->postJson('/api/v1/billing/trial')->assertNoContent();
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();

    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.status', 'active')->assertJsonPath('data.subscription.provider', 'stripe');
    expect(Subscription::query()->withoutGlobalScopes()->where('provider', 'trial')->value('status'))->toBe('canceled');
});

it('evento de outro estúdio não mexe no meu', function () {
    [, $wsBruno] = artista('Bruno');
    eventoStripe('customer.subscription.created', assinaturaStripe(['metadata' => ['workspace_id' => $wsBruno->id], 'customer' => 'cus_bruno']))->assertOk();

    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');
    expect(Subscription::query()->withoutGlobalScopes()->where('workspace_id', $wsBruno->id)->exists())->toBeTrue();
});

it('não expõe o id do preço do Stripe no catálogo público', function () {
    $this->getJson('/api/v1/plans')->assertOk()->assertJsonMissingPath('data.1.stripe_price');
});

it('Stripe fora do ar ou chave errada vira mensagem clara, sem erro 500', function () {
    app()->forgetInstance(StripeGateway::class);
    config(['services.stripe.secret' => 'sk_test_invalida']);
    $gateway = new class extends StripeGateway
    {
        public function checkoutUrl(Workspace $workspace, string $plan, string $priceId, User $user, string $returnUrl): string
        {
            throw AuthenticationException::factory('Invalid API Key provided');
        }
    };
    app()->instance(StripeGateway::class, $gateway);

    $this->postJson('/api/v1/billing/checkout', ['plan' => 'pro'])
        ->assertStatus(503)->assertJsonPath('code', 'payment_unavailable');
});

// Fatura do Stripe na API atual (assinatura dentro de parent.subscription_details)
function faturaStripe(array $extra = []): array
{
    return array_replace_recursive([
        'id' => 'in_'.uniqid(),
        'object' => 'invoice',
        'customer' => 'cus_123',
        'parent' => ['type' => 'subscription_details', 'subscription_details' => ['subscription' => 'sub_123']],
    ], $extra);
}

it('cartão recusado avisa o dono uma vez e some quando o pagamento passa', function () {
    Mail::fake();
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();

    eventoStripe('invoice.payment_failed', faturaStripe())->assertOk();
    eventoStripe('invoice.payment_failed', faturaStripe())->assertOk();
    Mail::assertSent(PaymentFailedMail::class, 1);
    Mail::assertSent(PaymentFailedMail::class, fn ($m) => $m->hasTo($this->ana->email) && str_ends_with($m->url, '/settings/plan'));
    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.payment_failed', true)->assertJsonPath('data.plan.code', 'pro');

    eventoStripe('invoice.paid', faturaStripe())->assertOk();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.payment_failed', false);
});

it('assinatura em atraso pelo Stripe também marca a recusa; ativa de novo limpa', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();
    eventoStripe('customer.subscription.updated', assinaturaStripe(['status' => 'past_due']))->assertOk();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.payment_failed', true);

    eventoStripe('customer.subscription.updated', assinaturaStripe(['status' => 'active']))->assertOk();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.payment_failed', false);
});

it('fatura de outro cliente não marca minha assinatura', function () {
    Mail::fake();
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();
    eventoStripe('invoice.payment_failed', faturaStripe(['customer' => 'cus_outro']))->assertOk();

    Mail::assertNothingSent();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.subscription.payment_failed', false);
});

it('registra contestação, reembolso e alerta de fraude ligados ao estúdio', function () {
    eventoStripe('customer.subscription.created', assinaturaStripe())->assertOk();

    eventoStripe('charge.dispute.created', ['id' => 'dp_1', 'object' => 'dispute', 'charge' => 'ch_1', 'amount' => 500, 'reason' => 'fraudulent'])->assertOk();
    eventoStripe('charge.refunded', ['id' => 'ch_2', 'object' => 'charge', 'customer' => 'cus_123', 'amount' => 500, 'amount_refunded' => 200, 'currency' => 'usd'])->assertOk();
    eventoStripe('radar.early_fraud_warning.created', ['id' => 'issfr_1', 'object' => 'radar.early_fraud_warning', 'charge' => 'ch_3', 'fraud_type' => 'made_with_stolen_card'])->assertOk();

    $rows = BillingIncident::query()->orderBy('type')->get();
    expect($rows->pluck('type')->all())->toBe(['dispute', 'early_fraud_warning', 'refund'])
        ->and($rows->pluck('workspace_id')->unique()->all())->toBe([$this->ws->id])
        ->and($rows->firstWhere('type', 'refund')->amount)->toBe(200)
        ->and($rows->firstWhere('type', 'dispute')->reason)->toBe('fraudulent')
        ->and($rows->firstWhere('type', 'early_fraud_warning')->currency)->toBe('USD')
        ->and(collect($this->gateway->calls)->pluck('charge')->filter()->values()->all())->toBe(['ch_1', 'ch_3']);

    // Ocorrências não aparecem para o estúdio, só para quem opera o Artzen
    $this->artisan('billing:incidents')->expectsOutputToContain('Contestação')->assertSuccessful();
});

it('metadata não liga a assinatura a outro estúdio que já tem cliente no Stripe', function () {
    [, $outro] = artista('Bruno');
    $outro->forceFill(['stripe_customer_id' => 'cus_bruno'])->save();

    eventoStripe('customer.subscription.created', assinaturaStripe(['customer' => 'cus_estranho', 'metadata' => ['workspace_id' => $outro->id]]))->assertOk();
    expect(Subscription::query()->withoutGlobalScopes()->where('workspace_id', $outro->id)->exists())->toBeFalse();
});
