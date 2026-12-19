<?php

use App\Enums\CommissionStatus;
use App\Enums\Currency;
use App\Enums\Priority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id');
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('category', 60)->nullable();
            // Valor em centavos, com a moeda explícita (ADR 0004)
            $table->bigInteger('price_amount')->default(0);
            $table->char('currency', 3);
            $table->date('due_date')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('inquiry');
            $table->text('internal_notes')->nullable();
            $table->jsonb('references')->default('[]');
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'due_date']);
            $table->index(['workspace_id', 'client_id']);
            $table->index(['workspace_id', 'created_at']);
            $table->unique(['id', 'workspace_id']);

            // Cliente precisa ser do mesmo workspace
            $table->foreign(['client_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('clients')->restrictOnDelete();
        });

        $statuses = implode("', '", array_column(CommissionStatus::cases(), 'value'));
        $priorities = implode("', '", array_column(Priority::cases(), 'value'));
        $currencies = implode("', '", array_column(Currency::cases(), 'value'));

        DB::statement("ALTER TABLE commissions ADD CONSTRAINT commissions_status_check CHECK (status IN ('$statuses'))");
        DB::statement("ALTER TABLE commissions ADD CONSTRAINT commissions_priority_check CHECK (priority IN ('$priorities'))");
        DB::statement("ALTER TABLE commissions ADD CONSTRAINT commissions_currency_check CHECK (currency IN ('$currencies'))");
        DB::statement('ALTER TABLE commissions ADD CONSTRAINT commissions_price_check CHECK (price_amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};
