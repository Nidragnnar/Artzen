<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\PasswordResetMail;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * @property ?CarbonImmutable $terms_accepted_at aceite dos termos no cadastro (ADR 0017)
 * @property ?string $terms_version
 * @property ?string $pending_email troca de e-mail aguardando confirmação (ADR 0018)
 * @property-read WorkspaceMember $membership vínculo com o workspace consultado (via Workspace::members)
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    // Conta recém-criada (ainda não relida do banco) também sem troca de e-mail pendente
    protected $attributes = ['pending_email' => null];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'immutable_datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Workspaces dos quais o usuário participa (mais antigo primeiro).
     *
     * @return BelongsToMany<Workspace, $this, WorkspaceMember, 'membership'>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->using(WorkspaceMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'permissions', 'created_at'])
            ->withTimestamps()
            ->orderBy('workspace_members.created_at');
    }

    /**
     * Link de "esqueci minha senha" (tela do app, não a rota padrão do Laravel).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $url = rtrim((string) config('app.url'), '/').'/reset-password?'.http_build_query(['token' => $token, 'email' => $this->email]);
        try {
            Mail::to($this->email)->send(new PasswordResetMail($this->name, $url, (int) config('auth.passwords.users.expire')));
        } catch (Throwable $e) {
            Log::warning('Falha ao enviar link de nova senha', ['erro' => $e->getMessage()]);
        }
    }
}
