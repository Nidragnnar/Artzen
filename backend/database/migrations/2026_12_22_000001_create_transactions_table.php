<?php

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Receitas e despesas numa tabela só; pagamento de comissão = receita ligada a ela (ADR 0009)
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('commission_id')->nullable();
            $table->uuid('client_id')->nullable();
            $table->string('type', 10);
            $table->string('status', 10)->default('paid');
            $table->string('description', 160);
            // Centavos, sempre positivo; o tipo diz se entra ou sai (ADR 0004)
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->date('occurred_on');
            $table->string('category', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'occurred_on']);
            $table->index(['workspace_id', 'commission_id']);
            $table->index(['workspace_id', 'client_id']);
        });

        // Comissão e cliente precisam ser do mesmo workspace
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_commission_fk FOREIGN KEY (commission_id, workspace_id) REFERENCES commissions (id, workspace_id) ON DELETE SET NULL (commission_id)');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_client_fk FOREIGN KEY (client_id, workspace_id) REFERENCES clients (id, workspace_id) ON DELETE SET NULL (client_id)');

        $types = implode("', '", array_column(TransactionType::cases(), 'value'));
        $statuses = implode("', '", array_column(TransactionStatus::cases(), 'value'));
        $currencies = implode("', '", array_column(Currency::cases(), 'value'));

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('$types'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check CHECK (status IN ('$statuses'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_currency_check CHECK (currency IN ('$currencies'))");
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
