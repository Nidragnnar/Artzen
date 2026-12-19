<?php

use App\Enums\CommissionUpdateType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('commission_id');
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->text('body')->nullable();
            $table->unsignedTinyInteger('progress_percent')->nullable();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            // Portal do cliente (Fase 4): só o que o artista liberar
            $table->boolean('visible_to_client')->default(false);
            $table->timestamps();

            $table->index(['commission_id', 'created_at']);
            $table->foreign(['commission_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('commissions')->cascadeOnDelete();
        });

        $types = implode("', '", array_column(CommissionUpdateType::cases(), 'value'));
        DB::statement("ALTER TABLE commission_updates ADD CONSTRAINT commission_updates_type_check CHECK (type IN ('$types'))");
        DB::statement('ALTER TABLE commission_updates ADD CONSTRAINT commission_updates_progress_check CHECK (progress_percent BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_updates');
    }
};
