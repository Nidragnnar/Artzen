<?php

use App\Enums\ContactPlatform;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email')->nullable();
            $table->string('username', 80)->nullable();
            $table->string('contact_platform', 20)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'name']);
            $table->index(['workspace_id', 'email']);
            $table->index(['workspace_id', 'created_at']);
            // Alvo das chaves compostas: garante que o vínculo é do mesmo workspace
            $table->unique(['id', 'workspace_id']);
        });

        $platforms = implode("', '", array_column(ContactPlatform::cases(), 'value'));
        DB::statement("ALTER TABLE clients ADD CONSTRAINT clients_contact_platform_check CHECK (contact_platform IN ('$platforms'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
