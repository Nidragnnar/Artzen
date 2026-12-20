<?php

namespace App\Services\Activity;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use Illuminate\Database\Eloquent\Model;

/**
 * Grava o histórico de atividades (que também serve de auditoria).
 * Usado pelas Actions, nunca pelos controllers diretamente.
 */
class ActivityLogger
{
    // Nomes curtos e estáveis no banco (não dependem do nome da classe)
    private const SUBJECT_TYPES = [
        Client::class => 'client',
        Commission::class => 'commission',
        Task::class => 'task',
        Transaction::class => 'transaction',
        StoredFile::class => 'file',
        PortfolioProfile::class => 'portfolio',
        Subscription::class => 'subscription',
        WorkspaceInvitation::class => 'invitation',
        WorkspaceMember::class => 'member',
    ];

    private const TEXT_FIELDS = ['notes', 'internal_notes', 'description', 'references'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(string $event, Model $subject, array $properties = []): ActivityLog
    {
        $request = request();

        return ActivityLog::create([
            'workspace_id' => $subject->getAttribute('workspace_id'),
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'subject_type' => self::SUBJECT_TYPES[$subject::class],
            'subject_id' => $subject->getKey(),
            'client_id' => $this->clientIdOf($subject),
            'event' => $event,
            'properties' => $properties,
            'ip' => $request->ip(),
        ]);
    }

    /**
     * Campos alterados (antes → depois), para logs de edição. Ignora datas de controle.
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function changes(Model $model): array
    {
        $changes = [];
        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, ['updated_at', 'created_at'], true)) {
                continue;
            }
            // Textos longos e privados: registra só que mudaram
            $changes[$field] = in_array($field, self::TEXT_FIELDS, true)
                ? ['from' => null, 'to' => null]
                : ['from' => $model->getPrevious()[$field] ?? null, 'to' => $model->getAttributes()[$field] ?? null];
        }

        return $changes;
    }

    private function clientIdOf(Model $subject): ?string
    {
        return match (true) {
            $subject instanceof Client => $subject->id,
            $subject instanceof Commission => $subject->client_id,
            $subject instanceof Transaction, $subject instanceof StoredFile => $subject->client_id,
            default => null,
        };
    }
}
