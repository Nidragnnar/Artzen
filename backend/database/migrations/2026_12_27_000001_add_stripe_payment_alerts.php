<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Cobrança recusada na assinatura e ocorrências do Stripe (contestação, reembolso, alerta de fraude)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestampTz('payment_failed_at')->nullable();
        });

        Schema::create('billing_incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Estúdio pode não ser encontrado (cliente do Stripe sem estúdio): fica registrado mesmo assim
            $table->foreignUuid('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('stripe_id', 191);
            $table->string('charge_id', 191)->nullable();
            $table->string('customer_id', 64)->nullable();
            $table->bigInteger('amount')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('reason', 100)->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();

            $table->unique(['type', 'stripe_id']);
            $table->index('occurred_at');
        });

        DB::statement("ALTER TABLE billing_incidents ADD CONSTRAINT billing_incidents_type_check CHECK (type IN ('dispute', 'refund', 'early_fraud_warning'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_incidents');
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('payment_failed_at'));
    }
};
