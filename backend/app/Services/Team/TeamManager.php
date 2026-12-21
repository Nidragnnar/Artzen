<?php

namespace App\Services\Team;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Mail\OwnershipTransferredMail;
use App\Mail\TeamInvitationMail;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Equipe do estúdio (plano Studio): convites, papéis, permissões e saída.
 * Regras: dono e administrador gerenciam integrantes; só o dono mexe em administradores;
 * ninguém altera o próprio acesso; o dono não sai nem é removido, mas pode passar o estúdio a outra pessoa.
 */
class TeamManager
{
    public const INVITE_DAYS = 7;

    public function __construct(private WorkspacePlan $plans, private ActivityLogger $activity) {}

    /**
     * Cria o convite e envia o e-mail. Devolve o convite e o link (o token só existe aqui).
     *
     * @param  list<string>  $permissions
     * @return array{0: WorkspaceInvitation, 1: string, 2: bool}
     */
    public function invite(Workspace $workspace, User $by, WorkspaceRole $byRole, string $email, WorkspaceRole $role, array $permissions): array
    {
        $this->plans->requireFeature($workspace, 'team');
        $this->assertCanManageRole($byRole, $role);
        $email = Str::lower(trim($email));

        $token = Str::random(48);
        $invitation = DB::transaction(function () use ($workspace, $by, $email, $role, $permissions, $token) {
            // Trava o workspace e confere a vaga (integrantes + convites em aberto)
            $this->plans->ensure($workspace, 'members');

            if ($workspace->members()->whereRaw('lower(users.email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email' => __('plans.team.already_member')]);
            }
            // Convite vencido para o mesmo e-mail sai do caminho (o índice único só vale para os em aberto)
            WorkspaceInvitation::query()->where('workspace_id', $workspace->id)
                ->whereRaw('lower(email) = ?', [$email])
                ->whereNull('accepted_at')->whereNull('revoked_at')
                ->where('expires_at', '<=', now())
                ->update(['revoked_at' => now()]);
            if ($this->openInvitations($workspace)->whereRaw('lower(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email' => __('plans.team.already_invited')]);
            }

            $invitation = new WorkspaceInvitation;
            $invitation->forceFill([
                'workspace_id' => $workspace->id,
                'email' => $email,
                'role' => $role,
                'permissions' => $this->cleanPermissions($role, $permissions),
                'token_hash' => WorkspaceInvitation::hashToken($token),
                'invited_by' => $by->id,
                'expires_at' => now()->addDays(self::INVITE_DAYS),
            ])->save();
            $this->activity->log('team.invited', $invitation, ['email' => $email, 'role' => $role->value]);

            return $invitation;
        });

        $url = self::inviteUrl($token);
        $sent = $this->sendMail($invitation, $by, $url);

        return [$invitation, $url, $sent];
    }

    public function revoke(WorkspaceInvitation $invitation, WorkspaceRole $byRole): void
    {
        $this->assertCanManageRole($byRole, $invitation->role);
        if ($invitation->accepted_at !== null || $invitation->revoked_at !== null) {
            return;
        }
        $invitation->forceFill(['revoked_at' => now()])->save();
        $this->activity->log('team.invite_revoked', $invitation, ['email' => $invitation->email]);
    }

    /**
     * Convite em aberto pelo token (ou null se não existe, venceu, foi usado ou revogado).
     */
    public function findOpen(string $token): ?WorkspaceInvitation
    {
        $invitation = WorkspaceInvitation::query()->with(['workspace', 'inviter'])
            ->where('token_hash', WorkspaceInvitation::hashToken($token))
            ->first();

        return $invitation?->isOpen() ? $invitation : null;
    }

    /**
     * Aceita o convite com a conta logada (o e-mail precisa ser o convidado).
     */
    public function accept(string $token, User $user): Workspace
    {
        return DB::transaction(function () use ($token, $user) {
            $invitation = WorkspaceInvitation::query()
                ->where('token_hash', WorkspaceInvitation::hashToken($token))
                ->lockForUpdate()
                ->first();
            if ($invitation === null || ! $invitation->isOpen()) {
                throw ValidationException::withMessages(['token' => __('plans.team.invalid')]);
            }
            if (Str::lower($user->email) !== Str::lower($invitation->email)) {
                throw new AuthorizationException(__('plans.team.other_email', ['email' => $invitation->email]));
            }

            $workspace = $invitation->workspace;
            // Estúdio saiu do Studio depois do convite: não entra mais ninguém
            $this->plans->requireFeature($workspace, 'team');

            if (! $workspace->members()->whereKey($user->id)->exists()) {
                $workspace->members()->attach($user->id, [
                    'role' => $invitation->role->value,
                    'permissions' => $invitation->permissions,
                ]);
            }
            $invitation->forceFill(['accepted_at' => now(), 'accepted_by' => $user->id])->save();
            $this->activity->log('team.joined', $invitation, ['name' => $user->name, 'role' => $invitation->role->value]);

            return $workspace;
        });
    }

    /**
     * Altera papel e/ou permissões de um integrante.
     *
     * @param  ?list<string>  $permissions
     */
    public function update(Workspace $workspace, User $by, WorkspaceRole $byRole, User $target, ?WorkspaceRole $role, ?array $permissions): WorkspaceMember
    {
        return DB::transaction(function () use ($workspace, $by, $byRole, $target, $role, $permissions) {
            $member = $this->memberFor($workspace, $by, $target);
            $this->assertCanManageRole($byRole, $member->role);

            $newRole = $role ?? $member->role;
            if ($newRole === WorkspaceRole::Owner) {
                throw ValidationException::withMessages(['role' => __('plans.team.owner_fixed')]);
            }
            $this->assertCanManageRole($byRole, $newRole);

            $before = ['role' => $member->role->value, 'permissions' => $member->permissions ?? []];
            $member->forceFill([
                'role' => $newRole,
                'permissions' => $this->cleanPermissions($newRole, $permissions ?? ($member->permissions ?? [])),
            ])->save();
            $this->activity->log('team.member_updated', $member, [
                'name' => $target->name,
                'from' => $before,
                'to' => ['role' => $member->role->value, 'permissions' => $member->permissions],
            ]);

            return $member;
        });
    }

    public function remove(Workspace $workspace, User $by, WorkspaceRole $byRole, User $target): void
    {
        DB::transaction(function () use ($workspace, $by, $byRole, $target) {
            $member = $this->memberFor($workspace, $by, $target);
            $this->assertCanManageRole($byRole, $member->role);
            $member->delete();
            $this->unassign($workspace, $target);
            $this->activity->log('team.member_removed', $member, ['name' => $target->name]);
        });
    }

    /**
     * Passa o estúdio para outra pessoa da equipe. Quem era dono vira administrador.
     * Não depende do plano: estúdio que saiu do Studio também precisa poder mudar de dono.
     */
    public function transfer(Workspace $workspace, User $by, WorkspaceRole $byRole, User $target): void
    {
        if ($byRole !== WorkspaceRole::Owner) {
            throw new AuthorizationException(__('plans.team.transfer_owner_only'));
        }

        DB::transaction(function () use ($workspace, $by, $target) {
            // Trava o estúdio: duas transferências ao mesmo tempo não criam dois donos
            DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
            if (DB::table('workspaces')->where('id', $workspace->id)->value('owner_id') !== $by->id) {
                throw new AuthorizationException(__('plans.team.transfer_owner_only'));
            }

            $member = $this->memberFor($workspace, $by, $target);
            $old = WorkspaceMember::query()->where('workspace_id', $workspace->id)->where('user_id', $by->id)->lockForUpdate()->firstOrFail();

            $member->forceFill(['role' => WorkspaceRole::Owner, 'permissions' => []])->save();
            $old->forceFill(['role' => WorkspaceRole::Admin, 'permissions' => []])->save();
            $workspace->forceFill(['owner_id' => $target->id])->save();

            $this->activity->log('team.ownership_transferred', $member, ['name' => $target->name, 'from' => $by->name]);
        });

        try {
            Mail::to($target->email)->send(new OwnershipTransferredMail($workspace, $by, rtrim((string) config('app.url'), '/').'/settings/team'));
        } catch (Throwable $e) {
            Log::warning('Falha ao avisar novo dono do estúdio', ['estudio' => $workspace->id, 'erro' => $e->getMessage()]);
        }
    }

    public function leave(Workspace $workspace, User $user): void
    {
        DB::transaction(function () use ($workspace, $user) {
            $member = WorkspaceMember::query()->where('workspace_id', $workspace->id)->where('user_id', $user->id)->firstOrFail();
            if ($member->role === WorkspaceRole::Owner) {
                throw ValidationException::withMessages(['team' => __('plans.team.owner_cannot_leave')]);
            }
            $member->delete();
            $this->unassign($workspace, $user);
            $this->activity->log('team.left', $member, ['name' => $user->name]);
        });
    }

    /**
     * @return Builder<WorkspaceInvitation>
     */
    public function openInvitations(Workspace $workspace)
    {
        return WorkspaceInvitation::query()->where('workspace_id', $workspace->id)
            ->whereNull('accepted_at')->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    public static function inviteUrl(string $token): string
    {
        return rtrim((string) config('app.url'), '/').'/invite/'.$token;
    }

    // Quem sai da equipe deixa de ser responsável pelo que era dela neste estúdio (o trabalho fica)
    private function unassign(Workspace $workspace, User $user): void
    {
        foreach (['commissions', 'tasks'] as $table) {
            DB::table($table)->where('workspace_id', $workspace->id)->where('assignee_id', $user->id)->update(['assignee_id' => null]);
        }
    }

    // Vínculo de outra pessoa (não o próprio) que não seja o dono
    private function memberFor(Workspace $workspace, User $by, User $target): WorkspaceMember
    {
        if ($by->is($target)) {
            throw ValidationException::withMessages(['member' => __('plans.team.not_self')]);
        }
        $member = WorkspaceMember::query()->where('workspace_id', $workspace->id)->where('user_id', $target->id)->lockForUpdate()->firstOrFail();
        if ($member->role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['member' => __('plans.team.owner_fixed')]);
        }

        return $member;
    }

    // Administrador só cuida de integrantes; administradores são assunto do dono
    private function assertCanManageRole(WorkspaceRole $byRole, WorkspaceRole $role): void
    {
        if (! $byRole->canManageWorkspace()) {
            throw new AuthorizationException;
        }
        if ($role !== WorkspaceRole::Member && $byRole !== WorkspaceRole::Owner) {
            throw new AuthorizationException(__('plans.team.owner_only'));
        }
    }

    /**
     * Administrador já tem tudo; integrante guarda só permissões conhecidas, sem repetição.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    private function cleanPermissions(WorkspaceRole $role, array $permissions): array
    {
        if ($role !== WorkspaceRole::Member) {
            return [];
        }

        return array_values(array_intersect(WorkspacePermission::values(), $permissions));
    }

    // O convite vale mesmo se o e-mail falhar: o link aparece na tela para copiar
    private function sendMail(WorkspaceInvitation $invitation, User $by, string $url): bool
    {
        try {
            Mail::to($invitation->email)->send(new TeamInvitationMail($invitation->workspace, $by, $url, $invitation->role));

            return true;
        } catch (Throwable $e) {
            Log::warning('Falha ao enviar convite da equipe', ['convite' => $invitation->id, 'erro' => $e->getMessage()]);

            return false;
        }
    }
}
