<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->foreignUuid('owner_id')->constrained('users')->restrictOnDelete();
            $table->char('default_currency', 3)->default('BRL');
            $table->string('timezone', 64)->default('America/Sao_Paulo');
            $table->timestamps();
            $table->softDeletes();

            $table->index('owner_id');
        });

        DB::statement("ALTER TABLE workspaces ADD CONSTRAINT workspaces_default_currency_check CHECK (default_currency IN ('BRL', 'USD'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
