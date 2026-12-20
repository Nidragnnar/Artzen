<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cliente do Stripe do workspace (quem paga é o estúdio, não a pessoa)
        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('stripe_customer_id', 64)->nullable()->unique();
        });

        // Assinatura paga que não renova: fica ativa até o fim do período
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('cancel_at_period_end')->default(false);
            $table->index('provider_ref');
        });

        // Eventos do webhook já tratados: o Stripe pode reenviar o mesmo evento
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->string('id', 100)->primary();
            $table->string('type', 100);
            $table->timestampTz('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['provider_ref']);
            $table->dropColumn('cancel_at_period_end');
        });
        Schema::table('workspaces', fn (Blueprint $table) => $table->dropColumn('stripe_customer_id'));
    }
};
