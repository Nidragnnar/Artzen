<?php

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Hash;

function cadastro(array $dados = []): array
{
    return array_merge([
        'name' => 'Ana Souza',
        'email' => 'ana@exemplo.com',
        'password' => 'senha-forte-1',
        'password_confirmation' => 'senha-forte-1',
        'accept_terms' => true,
    ], $dados);
}

describe('cadastro', function () {
    it('cria conta, workspace e vínculo de dono, e já entra', function () {
        $this->postJson('/api/v1/auth/register', cadastro(['workspace_name' => 'Pixel da Ana']))
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'ana@exemplo.com')
            ->assertJsonPath('data.workspaces.0.name', 'Pixel da Ana')
            ->assertJsonPath('data.workspaces.0.role', 'owner')
            ->assertJsonPath('data.workspaces.0.plan.code', 'free')
            ->assertJsonMissingPath('data.user.password');

        $user = User::firstWhere('email', 'ana@exemplo.com');
        expect(Hash::check('senha-forte-1', $user->password))->toBeTrue()
            ->and($user->password)->not->toBe('senha-forte-1');

        $workspace = Workspace::firstWhere('owner_id', $user->id);
        expect($workspace->roleOf($user)?->value)->toBe('owner');

        $this->assertAuthenticatedAs($user, 'web');
        // Aceite dos termos registrado com a versão do texto
        expect($user->terms_accepted_at)->not->toBeNull()
            ->and($user->terms_version)->toBe(config('legal.version'));
    });

    it('exige aceitar os termos', function () {
        $this->postJson('/api/v1/auth/register', cadastro(['accept_terms' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.accept_terms.0', 'Para criar a conta, aceite os termos de uso e a política de privacidade.');
        expect(User::count())->toBe(0);
    });

    it('dá um nome padrão ao primeiro workspace', function () {
        $this->postJson('/api/v1/auth/register', cadastro())
            ->assertCreated()
            ->assertJsonPath('data.workspaces.0.name', 'Estúdio de Ana');
    });

    it('normaliza o e-mail e recusa duplicado', function () {
        $this->postJson('/api/v1/auth/register', cadastro(['email' => '  Ana@Exemplo.COM ']))->assertCreated();
        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->postJson('/api/v1/auth/register', cadastro())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        expect(User::count())->toBe(1);
    });

    it('exige senha com letras e números, confirmada', function (array $dados) {
        $this->postJson('/api/v1/auth/register', cadastro($dados))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    })->with([
        'curta' => [['password' => 'abc1', 'password_confirmation' => 'abc1']],
        'sem número' => [['password' => 'somenteletras', 'password_confirmation' => 'somenteletras']],
        'sem confirmação' => [['password_confirmation' => 'outra-coisa-1']],
    ]);

    it('limita cadastros por IP', function () {
        config(['auth.register_per_minute' => 2]);

        $this->postJson('/api/v1/auth/register', cadastro(['email' => 'a1@exemplo.com']))->assertCreated();
        $this->postJson('/api/v1/auth/register', cadastro(['email' => 'a2@exemplo.com']))->assertCreated();
        $this->postJson('/api/v1/auth/register', cadastro(['email' => 'a3@exemplo.com']))
            ->assertTooManyRequests()
            ->assertJsonPath('code', 'too_many_requests');

        expect(User::count())->toBe(2);
    });

    it('mostra mensagens de validação em português', function () {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'O campo e-mail é obrigatório.');
    });
});

describe('login e logout', function () {
    beforeEach(function () {
        $this->user = User::factory()->create(['email' => 'bia@exemplo.com', 'password' => 'senha-forte-1']);
        Workspace::factory()->create(['owner_id' => $this->user->id]);
    });

    it('entra com e-mail e senha corretos', function () {
        $this->postJson('/api/v1/auth/login', ['email' => 'BIA@exemplo.com', 'password' => 'senha-forte-1'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $this->user->id)
            ->assertJsonCount(1, 'data.workspaces');

        $this->assertAuthenticatedAs($this->user, 'web');
    });

    it('recusa senha errada sem revelar se o e-mail existe', function () {
        $errada = $this->postJson('/api/v1/auth/login', ['email' => 'bia@exemplo.com', 'password' => 'errada-123'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'E-mail ou senha incorretos.');

        $inexistente = $this->postJson('/api/v1/auth/login', ['email' => 'ninguem@exemplo.com', 'password' => 'errada-123'])
            ->assertUnprocessable();

        expect($errada->json('errors'))->toEqual($inexistente->json('errors'));
        $this->assertGuest('web');
    });

    it('bloqueia após 5 tentativas erradas', function () {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'bia@exemplo.com', 'password' => 'errada-123'])
                ->assertUnprocessable();
        }

        // Mesmo com a senha certa, fica bloqueado por enquanto
        $this->postJson('/api/v1/auth/login', ['email' => 'bia@exemplo.com', 'password' => 'senha-forte-1'])
            ->assertTooManyRequests()
            ->assertJsonPath('code', 'too_many_requests')
            ->assertHeader('Retry-After');
    });

    it('sai e perde o acesso', function () {
        $this->postJson('/api/v1/auth/login', ['email' => 'bia@exemplo.com', 'password' => 'senha-forte-1'])->assertOk();
        $this->getJson('/api/v1/auth/me')->assertOk();

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    });

    it('requisição atrasada que regrava a sessão antiga não revive o login', function () {
        // Navegador: mesma origem (Sanctum usa a sessão) e cookie de sessão em toda requisição
        $navegador = fn (string $id) => $this->withCredentials()
            ->withHeader('Referer', 'http://localhost/')
            ->withCookie(config('session.cookie'), $id);

        $this->withCredentials()->withHeader('Referer', 'http://localhost/')
            ->postJson('/api/v1/auth/login', ['email' => 'bia@exemplo.com', 'password' => 'senha-forte-1'])
            ->assertOk();
        $sessao = app('session.store');
        $idAntigo = $sessao->getId();
        $dadosAntigos = $sessao->all();
        $this->app['auth']->forgetGuards();

        $navegador($idAntigo)->postJson('/api/v1/auth/logout')->assertNoContent();

        // Requisição que começou antes do logout e terminou depois: regrava os dados
        // autenticados no ID antigo, e o navegador volta a mandar esse cookie
        $sessao->setId($idAntigo);
        foreach ($dadosAntigos as $chave => $valor) {
            $sessao->put($chave, $valor);
        }
        $sessao->save();
        $this->app['auth']->forgetGuards();

        $navegador($idAntigo)->getJson('/api/v1/auth/me')->assertUnauthorized();
    });

    it('exige autenticação para consultar a sessão', function () {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    });
});
