<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Assinaturas do workspace. O catálogo (preços e limites) fica em config/plans.php;
        // aqui guardamos o plano e o preço da época, para histórico e cobrança futura
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 20);
            $table->string('status', 20);
            $table->string('provider', 20);
            $table->string('provider_ref', 191)->nullable();
            $table->bigInteger('price_amount');
            $table->char('currency', 3);
            $table->timestampTz('started_at');
            $table->timestampTz('current_period_end')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });

        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_check CHECK (status IN ('trialing', 'active', 'canceled', 'expired'))");
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_provider_check CHECK (provider IN ('trial', 'manual', 'stripe'))");
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_currency_check CHECK (currency IN ('BRL', 'USD'))");
        // No máximo uma assinatura vigente por workspace
        DB::statement("CREATE UNIQUE INDEX subscriptions_one_current ON subscriptions (workspace_id) WHERE status IN ('trialing', 'active')");

        // Primeiros passos: o artista pode esconder a lista
        Schema::table('workspaces', function (Blueprint $table) {
            $table->timestampTz('onboarding_dismissed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', fn (Blueprint $table) => $table->dropColumn('onboarding_dismissed_at'));
        Schema::dropIfExists('subscriptions');
    }
};
