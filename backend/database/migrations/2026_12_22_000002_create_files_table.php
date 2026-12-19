<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Biblioteca de arquivos: o conteúdo fica no S3 privado; aqui só os metadados
        Schema::create('files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('commission_id')->nullable();
            $table->uuid('client_id')->nullable();
            $table->string('disk', 20);
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->string('extension', 12);
            $table->bigInteger('size_bytes');
            $table->char('checksum_sha256', 64);
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['workspace_id', 'commission_id']);
            $table->index(['workspace_id', 'client_id']);
            $table->unique(['id', 'workspace_id']);
        });

        DB::statement('ALTER TABLE files ADD CONSTRAINT files_commission_fk FOREIGN KEY (commission_id, workspace_id) REFERENCES commissions (id, workspace_id) ON DELETE SET NULL (commission_id)');
        DB::statement('ALTER TABLE files ADD CONSTRAINT files_client_fk FOREIGN KEY (client_id, workspace_id) REFERENCES clients (id, workspace_id) ON DELETE SET NULL (client_id)');
        DB::statement('ALTER TABLE files ADD CONSTRAINT files_size_check CHECK (size_bytes >= 0)');

        // Tags por workspace; por enquanto usadas só em arquivos (portfólio usa na Fase 4)
        Schema::create('tags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('slug', 40);
            $table->timestamps();

            $table->unique(['workspace_id', 'slug']);
            $table->unique(['id', 'workspace_id']);
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->uuid('tag_id');
            $table->uuid('workspace_id');
            $table->string('taggable_type', 30);
            $table->uuid('taggable_id');

            $table->primary(['tag_id', 'taggable_type', 'taggable_id']);
            $table->index(['taggable_type', 'taggable_id']);
            $table->foreign(['tag_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('tags')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('files');
    }
};
