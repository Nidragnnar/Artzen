<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Histórico de atividades e auditoria numa tabela só (docs/00, 2.9)
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type', 40);
            $table->uuid('subject_id');
            // Cliente relacionado, para montar o histórico do cliente sem varrer tudo
            $table->uuid('client_id')->nullable();
            $table->string('event', 60);
            $table->jsonb('properties')->default('{}');
            $table->ipAddress('ip')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['workspace_id', 'subject_type', 'subject_id']);
            $table->index(['workspace_id', 'client_id', 'created_at']);
            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
