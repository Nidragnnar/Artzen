<?php

namespace App\Console\Commands;

use App\Services\Billing\PlanCatalog;
use App\Services\Billing\StripeGateway;
use Illuminate\Console\Command;

/**
 * Cria no Stripe o produto e o preço mensal de cada plano pago (a partir de config/plans.php)
 * e mostra as linhas para colocar no .env. Rodar de novo reaproveita o que já existe.
 */
class StripeSetup extends Command
{
    protected $signature = 'billing:stripe-setup';

    protected $description = 'Cria os preços mensais dos planos no Stripe e mostra as variáveis do .env';

    public function handle(StripeGateway $gateway, PlanCatalog $catalog): int
    {
        if (! $gateway->enabled()) {
            $this->error('Defina STRIPE_SECRET no .env antes (chave sk_test_... do modo de teste).');

            return self::FAILURE;
        }
        $stripe = $gateway->client();
        $lines = [];

        foreach ($catalog->all() as $code => $plan) {
            if ($plan['price']['amount'] <= 0) {
                continue;
            }
            // Chave estável por plano, valor e moeda: mudar o preço na config cria um preço novo
            $lookup = sprintf('artzen_%s_%d_%s_month', $code, $plan['price']['amount'], strtolower($plan['price']['currency']));
            $price = $stripe->prices->all(['lookup_keys' => [$lookup], 'limit' => 1])->data[0] ?? null;

            if ($price === null) {
                $price = $stripe->prices->create([
                    'lookup_key' => $lookup,
                    'currency' => strtolower($plan['price']['currency']),
                    'unit_amount' => $plan['price']['amount'],
                    'recurring' => ['interval' => 'month'],
                    'product_data' => ['name' => "Artzen {$plan['name']}"],
                ]);
                $this->info("Criado: {$plan['name']} ({$price->id})");
            } else {
                $this->line("Já existia: {$plan['name']} ({$price->id})");
            }
            $lines[] = 'STRIPE_PRICE_'.strtoupper($code).'='.$price->id;
        }

        $this->newLine();
        $this->line('Coloque no backend/.env:');
        foreach ($lines as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}
