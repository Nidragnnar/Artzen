<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permissões extras de quem é "integrante" (dono e administrador têm todas)
        Schema::table('workspace_members', function (Blueprint $table) {
            $table->jsonb('permissions')->default('[]');
        });

        // Convites para a equipe (plano Studio). O token só existe no link; aqui fica o hash
        Schema::create('workspace_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('email', 254);
            $table->string('role', 20);
            $table->jsonb('permissions')->default('[]');
            $table->string('token_hash', 64)->unique();
            $table->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->foreignUuid('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE workspace_invitations ADD CONSTRAINT workspace_invitations_role_check CHECK (role IN ('admin', 'member'))");
        // Um convite em aberto por e-mail em cada estúdio
        DB::statement('CREATE UNIQUE INDEX workspace_invitations_open_email ON workspace_invitations (workspace_id, lower(email)) WHERE accepted_at IS NULL AND revoked_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_invitations');
        Schema::table('workspace_members', fn (Blueprint $table) => $table->dropColumn('permissions'));
    }
};
