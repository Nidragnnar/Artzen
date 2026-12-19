<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Links de acompanhamento do cliente: só o hash do token fica no banco
        Schema::create('commission_share_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('commission_id');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('label', 60)->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_accessed_at')->nullable();
            $table->integer('access_count')->default(0);
            $table->timestamps();

            $table->index(['workspace_id', 'commission_id']);
        });

        DB::statement('ALTER TABLE commission_share_links ADD CONSTRAINT commission_share_links_commission_fk FOREIGN KEY (commission_id, workspace_id) REFERENCES commissions (id, workspace_id) ON DELETE CASCADE');

        // O artista escolhe o que o cliente vê
        Schema::table('files', function (Blueprint $table) {
            $table->boolean('client_visible')->default(false);
        });
        Schema::table('commissions', function (Blueprint $table) {
            $table->text('delivery_info')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commissions', fn (Blueprint $table) => $table->dropColumn('delivery_info'));
        Schema::table('files', fn (Blueprint $table) => $table->dropColumn('client_visible'));
        Schema::dropIfExists('commission_share_links');
    }
};
