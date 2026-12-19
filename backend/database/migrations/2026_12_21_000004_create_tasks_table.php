<?php

use App\Enums\Priority;
use App\Enums\TaskColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('commission_id')->nullable();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('column', 20)->default('backlog');
            // Posição com espaçamento: soltar entre dois cartões usa o ponto médio (ADR 0008)
            $table->double('position');
            $table->string('priority', 10)->default('normal');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'column', 'position']);
            $table->index(['workspace_id', 'due_date']);
            $table->index(['workspace_id', 'commission_id']);
            $table->unique(['id', 'workspace_id']);
        });

        // Comissão do mesmo workspace; se ela for apagada de vez, a tarefa fica sem vínculo
        DB::statement('ALTER TABLE tasks ADD CONSTRAINT tasks_commission_fk FOREIGN KEY (commission_id, workspace_id) REFERENCES commissions (id, workspace_id) ON DELETE SET NULL (commission_id)');

        $columns = implode("', '", array_column(TaskColumn::cases(), 'value'));
        $priorities = implode("', '", array_column(Priority::cases(), 'value'));
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_column_check CHECK (\"column\" IN ('$columns'))");
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_priority_check CHECK (priority IN ('$priorities'))");

        Schema::create('task_subtasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->uuid('task_id');
            $table->string('title', 200);
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'position']);
            $table->foreign(['task_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('tasks')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_subtasks');
        Schema::dropIfExists('tasks');
    }
};
