<?php

namespace App\Services\Billing;

use App\Models\User;
use App\Models\Workspace;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * Chamadas ao Stripe usadas pelo app (checkout e portal). Nos testes, trocada por uma versão falsa.
 */
class StripeGateway
{
    public const INTEGRATION_ID = 'artzen_assinatura_qfmzrtkw';

    private ?StripeClient $client = null;

    public function enabled(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * Página de pagamento do Stripe para assinar o plano. Devolve o endereço para onde levar o artista.
     */
    public function checkoutUrl(Workspace $workspace, string $plan, string $priceId, User $user, string $returnUrl): string
    {
        $metadata = ['workspace_id' => $workspace->id, 'plan' => $plan];

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'subscription',
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            // Reaproveita o cliente do estúdio; na primeira vez, o Stripe cria com o e-mail de quem assina
            ...($workspace->stripe_customer_id
                ? ['customer' => $workspace->stripe_customer_id]
                : ['customer_email' => $user->email]),
            'client_reference_id' => $workspace->id,
            // Rótulo fixo deste fluxo, para comparar no painel do Stripe
            'integration_identifier' => self::INTEGRATION_ID,
            'metadata' => $metadata,
            'subscription_data' => ['metadata' => $metadata],
            'locale' => 'pt-BR',
            'allow_promotion_codes' => true,
            'success_url' => $returnUrl.'?checkout=success',
            'cancel_url' => $returnUrl.'?checkout=canceled',
        ]);

        return (string) $session->url;
    }

    /**
     * Portal do Stripe: trocar cartão, ver recibos e cancelar.
     */
    public function portalUrl(string $customerId, string $returnUrl): string
    {
        $session = $this->client()->billingPortal->sessions->create([
            'customer' => $customerId,
            'return_url' => $returnUrl,
            'locale' => 'pt-BR',
        ]);

        return (string) $session->url;
    }

    /**
     * Cobrança do Stripe (para saber de qual cliente é uma contestação ou alerta de fraude).
     */
    public function charge(string $id): object
    {
        return $this->client()->charges->retrieve($id);
    }

    /**
     * Cancela uma assinatura na hora (exclusão da conta). Já cancelada ou inexistente conta como feito.
     */
    public function cancelSubscription(string $id): void
    {
        try {
            $this->client()->subscriptions->cancel($id);
        } catch (InvalidRequestException $e) {
            if ($e->getStripeCode() !== 'resource_missing' && ! str_contains($e->getMessage(), 'canceled')) {
                throw $e;
            }
        }
    }

    public function client(): StripeClient
    {
        return $this->client ??= new StripeClient((string) config('services.stripe.secret'));
    }
}
