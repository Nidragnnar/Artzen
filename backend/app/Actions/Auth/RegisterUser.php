<?php

namespace App\Actions\Auth;

use App\Actions\Workspaces\CreateWorkspace;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterUser
{
    public function __construct(private CreateWorkspace $createWorkspace) {}

    /**
     * Cria a conta e o primeiro workspace do usuário numa única transação.
     *
     * @param  array{name: string, email: string, password: string, workspace_name?: string|null}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            // Registro do aceite: quando e qual versão do texto
            $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => (string) config('legal.version')])->save();

            $workspaceName = $data['workspace_name'] ?? null;
            $workspaceName = $workspaceName ?: __('Estúdio de :name', ['name' => Str::before($user->name, ' ')]);

            $this->createWorkspace->handle($user, $workspaceName);

            return $user;
        });
    }
}
