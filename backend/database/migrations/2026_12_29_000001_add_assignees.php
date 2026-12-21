<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Responsável por comissão e tarefa (alguém da equipe do estúdio; ADR 0015)
    public function up(): void
    {
        foreach (['commissions', 'tasks'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                // Conta excluída: a atribuição some, o trabalho fica
                $t->foreignUuid('assignee_id')->nullable()->after('workspace_id')->constrained('users')->nullOnDelete();
                $t->index(['workspace_id', 'assignee_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['commissions', 'tasks'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('assignee_id');
            });
        }
    }
};
