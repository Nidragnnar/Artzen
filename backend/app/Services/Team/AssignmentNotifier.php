<?php

namespace App\Services\Team;

use App\Mail\AssignedMail;
use App\Models\Commission;
use App\Models\Task;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisa por e-mail quem acabou de virar responsável por uma comissão ou tarefa.
 * Quem atribui a si mesmo não recebe aviso.
 */
class AssignmentNotifier
{
    public function __construct(private CurrentWorkspace $current) {}

    public function notify(Commission|Task $item): void
    {
        $changed = $item->wasRecentlyCreated || $item->wasChanged('assignee_id');
        $assigneeId = $item->assignee_id;
        $actor = request()->user();
        if (! $changed || $assigneeId === null || $actor?->getAuthIdentifier() === $assigneeId) {
            return;
        }

        $workspace = $this->current->workspace();
        $base = rtrim((string) config('app.url'), '/');
        // ?ws= abre o estúdio certo, mesmo que a pessoa esteja em outro no momento
        $url = $item instanceof Commission
            ? "$base/commissions/{$item->id}?ws={$workspace->id}"
            : "$base/work-queue?task={$item->id}&ws={$workspace->id}";
        $kind = $item instanceof Commission ? 'commission' : 'task';
        $title = (string) $item->title;
        $actorName = $actor instanceof User ? $actor->name : null;

        DB::afterCommit(function () use ($assigneeId, $workspace, $kind, $title, $actorName, $url) {
            $assignee = User::find($assigneeId);
            if ($assignee === null) {
                return;
            }
            try {
                Mail::to($assignee->email)->send(new AssignedMail($workspace->name, $kind, $title, $actorName, $url));
            } catch (Throwable $e) {
                Log::warning('Falha ao avisar responsável', ['tipo' => $kind, 'erro' => $e->getMessage()]);
            }
        });
    }
}
