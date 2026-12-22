<?php

namespace App\Services\Account;

use App\Models\DataExport;
use App\Models\User;
use App\Services\Billing\StripeGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Exclui a conta (LGPD) junto com os estúdios de que a pessoa é dona.
 *
 * Estúdio com outros integrantes bloqueia: apagar levaria o trabalho da equipe junto.
 * O dono passa o estúdio para alguém da equipe (TeamManager::transfer) ou remove a equipe.
 */
class AccountDeleter
{
    // Ordem de exclusão: filhos antes dos pais (não depende da ordem das cascatas do banco)
    private const TABLES = [
        'commission_share_links', 'commission_updates', 'task_subtasks', 'taggables',
        'portfolio_item_files', 'activity_logs', 'portfolio_profiles', 'portfolio_items',
        'tasks', 'transactions', 'files', 'commissions', 'clients', 'tags',
        'subscriptions', 'workspace_invitations', 'workspace_members',
    ];

    public function __construct(private StripeGateway $stripe) {}

    /**
     * Estúdios que a pessoa precisa resolver antes de excluir a conta.
     *
     * @return list<array{id: string, name: string, members: int}>
     */
    public function blockers(User $user): array
    {
        return DB::table('workspaces')
            ->where('owner_id', $user->id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($w) => [
                'id' => (string) $w->id,
                'name' => (string) $w->name,
                'members' => DB::table('workspace_members')->where('workspace_id', $w->id)->where('user_id', '!=', $user->id)->count(),
            ])
            ->filter(fn ($w) => $w['members'] > 0)
            ->values()
            ->all();
    }

    /**
     * Apaga a conta. Devolve os nomes dos estúdios apagados junto.
     *
     * @return list<string>
     */
    public function delete(User $user): array
    {
        if ($this->blockers($user) !== []) {
            throw ValidationException::withMessages(['account' => __('account.has_team')]);
        }

        $owned = DB::table('workspaces')->where('owner_id', $user->id)->get(['id', 'name', 'deleted_at']);
        $ids = $owned->pluck('id')->all();

        // 1. Assinaturas pagas: cancela no Stripe antes de apagar, senão ele continuaria cobrando
        $paid = DB::table('subscriptions')
            ->whereIn('workspace_id', $ids)
            ->where('provider', 'stripe')
            ->whereNotNull('provider_ref')
            ->whereNull('ended_at')
            ->pluck('provider_ref');
        if ($paid->isNotEmpty() && ! $this->stripe->enabled()) {
            throw ValidationException::withMessages(['account' => __('account.stripe_unavailable')]);
        }
        foreach ($paid->unique() as $ref) {
            try {
                $this->stripe->cancelSubscription((string) $ref);
            } catch (Throwable $e) {
                Log::error('Falha ao cancelar assinatura na exclusão da conta', ['usuario' => $user->id, 'assinatura' => $ref, 'erro' => $e->getMessage()]);
                throw ValidationException::withMessages(['account' => __('account.stripe_unavailable')]);
            }
        }

        // 2. Arquivos guardados (apagados do armazenamento depois do banco)
        $files = DB::table('files')->whereIn('workspace_id', $ids)->get(['disk', 'path', 'thumb_path']);
        $thumbs = $files->whereNotNull('thumb_path')->map(fn ($f) => (object) ['disk' => $f->disk, 'path' => $f->thumb_path]);
        $stored = $files->map(fn ($f) => (object) ['disk' => $f->disk, 'path' => $f->path])
            ->merge($thumbs)
            ->merge(DataExport::query()->where('user_id', $user->id)->whereNotNull('path')->get(['disk', 'path']))
            ->map(fn ($f) => ['disk' => (string) $f->disk, 'path' => (string) $f->path])
            ->all();

        // 3. Banco, tudo ou nada
        DB::transaction(function () use ($user, $ids) {
            foreach (self::TABLES as $table) {
                DB::table($table)->whereIn('workspace_id', $ids)->delete();
            }
            DB::table('workspaces')->whereIn('id', $ids)->delete();
            DB::table('personal_access_tokens')->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->delete();
            // Vínculos em estúdios de outras pessoas e exportações caem em cascata; autoria vira "sem autor"
            DB::table('users')->where('id', $user->id)->delete();
        });

        // 4. Armazenamento: falha aqui não desfaz a exclusão, só fica no log para limpeza
        foreach ($stored as $file) {
            try {
                Storage::disk($file['disk'])->delete($file['path']);
            } catch (Throwable $e) {
                Log::warning('Arquivo não apagado do armazenamento', ['caminho' => $file['path'], 'erro' => $e->getMessage()]);
            }
        }

        // Sem nome nem e-mail no log: a pessoa pediu para ser esquecida
        Log::info('Conta excluída', ['usuario' => $user->id, 'estudios' => count($ids)]);

        return $owned->whereNull('deleted_at')->pluck('name')->map(fn ($n) => (string) $n)->values()->all();
    }
}
