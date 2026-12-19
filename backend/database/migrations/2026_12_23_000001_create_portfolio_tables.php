<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Um perfil público por workspace, em /@slug
        Schema::create('portfolio_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug', 30)->unique();
            $table->string('display_name', 80);
            $table->text('bio')->nullable();
            $table->uuid('avatar_file_id')->nullable();
            $table->uuid('banner_file_id')->nullable();
            $table->jsonb('social_links')->default('[]');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE portfolio_profiles ADD CONSTRAINT portfolio_profiles_avatar_fk FOREIGN KEY (avatar_file_id, workspace_id) REFERENCES files (id, workspace_id) ON DELETE SET NULL (avatar_file_id)');
        DB::statement('ALTER TABLE portfolio_profiles ADD CONSTRAINT portfolio_profiles_banner_fk FOREIGN KEY (banner_file_id, workspace_id) REFERENCES files (id, workspace_id) ON DELETE SET NULL (banner_file_id)');
        DB::statement("ALTER TABLE portfolio_profiles ADD CONSTRAINT portfolio_profiles_slug_check CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$')");

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->string('category', 60)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_public')->default(true);
            $table->integer('position')->default(0);
            $table->uuid('cover_file_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'position']);
            $table->unique(['id', 'workspace_id']);
        });

        DB::statement('ALTER TABLE portfolio_items ADD CONSTRAINT portfolio_items_cover_fk FOREIGN KEY (cover_file_id, workspace_id) REFERENCES files (id, workspace_id) ON DELETE SET NULL (cover_file_id)');

        // Imagens extras do trabalho, em ordem
        Schema::create('portfolio_item_files', function (Blueprint $table) {
            $table->uuid('portfolio_item_id');
            $table->uuid('file_id');
            $table->uuid('workspace_id');
            $table->integer('position')->default(0);

            $table->primary(['portfolio_item_id', 'file_id']);
            $table->foreign(['portfolio_item_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('portfolio_items')->cascadeOnDelete();
            $table->foreign(['file_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('files')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_item_files');
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('portfolio_profiles');
    }
};
