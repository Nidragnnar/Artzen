<?php

use App\Mail\AccountSecurityMail;
use App\Mail\PasswordResetMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

// Esqueci minha senha, dados da conta e confirmação de e-mail (ADR 0018)

beforeEach(function () {
    Mail::fake();
});

// Caminho e consulta de um link de e-mail, para abrir no teste
function caminho(string $url): string
{
    $parts = parse_url($url);

    return $parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
}

describe('esqueci minha senha', function () {
    it('responde igual para e-mail sem conta e não envia nada', function () {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ninguem@exemplo.com'])
            ->assertOk()
            ->assertJsonPath('message', __('account.reset_sent'));
        Mail::assertNothingSent();
    });

    it('envia o link, cria a nova senha uma vez só e confirma o e-mail', function () {
        $ana = User::factory()->unverified()->create(['email' => 'ana@exemplo.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => ' Ana@Exemplo.com '])
            ->assertOk()
            ->assertJsonPath('message', __('account.reset_sent'));

        $url = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $m) use (&$url) {
            $url = $m->url;

            return $m->hasTo('ana@exemplo.com');
        });
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        expect($url)->toStartWith(rtrim(config('app.url'), '/').'/reset-password?');

        $nova = ['token' => $q['token'], 'email' => $q['email'], 'password' => 'outra-senha-9', 'password_confirmation' => 'outra-senha-9'];
        $this->postJson('/api/v1/auth/reset-password', $nova)->assertOk();

        $ana->refresh();
        expect(Hash::check('outra-senha-9', $ana->password))->toBeTrue()
            ->and($ana->email_verified_at)->not->toBeNull();

        // O mesmo link não serve de novo
        $this->postJson('/api/v1/auth/reset-password', [...$nova, 'password' => 'mais-uma-7', 'password_confirmation' => 'mais-uma-7'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.token.0', __('account.reset_invalid'));
    });

    it('recusa link inventado ou senha fraca', function () {
        User::factory()->create(['email' => 'ana@exemplo.com']);
        $this->postJson('/api/v1/auth/reset-password', ['token' => 'inventado', 'email' => 'ana@exemplo.com', 'password' => 'outra-senha-9', 'password_confirmation' => 'outra-senha-9'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);
        $this->postJson('/api/v1/auth/reset-password', ['token' => 'x', 'email' => 'ana@exemplo.com', 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    });
});

describe('dados da conta', function () {
    it('troca o nome', function () {
        $ana = User::factory()->create();
        $this->actingAs($ana)->patchJson('/api/v1/account/profile', ['name' => '  Ana Lima '])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Lima');
    });

    it('troca a senha com a atual e avisa por e-mail', function () {
        $ana = User::factory()->create();
        $this->actingAs($ana);

        $this->putJson('/api/v1/account/password', ['current_password' => 'errada', 'password' => 'outra-senha-9', 'password_confirmation' => 'outra-senha-9'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', __('account.wrong_password'));
        Mail::assertNothingSent();

        $this->putJson('/api/v1/account/password', ['current_password' => 'password', 'password' => 'outra-senha-9', 'password_confirmation' => 'outra-senha-9'])
            ->assertNoContent();
        expect(Hash::check('outra-senha-9', $ana->fresh()->password))->toBeTrue();
        Mail::assertSent(AccountSecurityMail::class, fn (AccountSecurityMail $m) => $m->hasTo($ana->email) && $m->kind === 'password');
    });

    it('troca o e-mail só depois de confirmar o novo', function () {
        $ana = User::factory()->create(['email' => 'ana@exemplo.com']);
        User::factory()->create(['email' => 'bia@exemplo.com']);
        $this->actingAs($ana);

        $this->putJson('/api/v1/account/email', ['email' => 'nova@exemplo.com', 'current_password' => 'errada'])
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password']);
        $this->putJson('/api/v1/account/email', ['email' => 'ANA@exemplo.com', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', __('account.email_same'));
        $this->putJson('/api/v1/account/email', ['email' => 'bia@exemplo.com', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', __('account.email_taken'));

        $this->putJson('/api/v1/account/email', ['email' => 'Nova@Exemplo.com', 'current_password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@exemplo.com')
            ->assertJsonPath('data.pending_email', 'nova@exemplo.com');

        $url = null;
        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $m) use (&$url) {
            $url = $m->url;

            return $m->hasTo('nova@exemplo.com') && $m->change;
        });

        // Abre o link sem estar logado: o e-mail muda e o antigo recebe aviso
        auth()->forgetGuards();
        $this->flushSession();
        $this->get(caminho($url))->assertRedirect('/settings/account?email=changed');
        $ana->refresh();
        expect($ana->email)->toBe('nova@exemplo.com')
            ->and($ana->pending_email)->toBeNull()
            ->and($ana->email_verified_at)->not->toBeNull();
        Mail::assertSent(AccountSecurityMail::class, fn (AccountSecurityMail $m) => $m->hasTo('ana@exemplo.com') && $m->kind === 'email' && $m->newEmail === 'nova@exemplo.com');

        // O mesmo link de novo não muda nada
        $this->get(caminho($url))->assertRedirect('/settings/account?email=verified');
    });

    it('desiste da troca pendente e o link enviado deixa de valer', function () {
        $ana = User::factory()->create(['email' => 'ana@exemplo.com']);
        $this->actingAs($ana)->putJson('/api/v1/account/email', ['email' => 'nova@exemplo.com', 'current_password' => 'password'])->assertOk();
        $url = null;
        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $m) use (&$url) {
            $url = $m->url;

            return true;
        });

        $this->deleteJson('/api/v1/account/email/pending')->assertOk()->assertJsonPath('data.pending_email', null);
        $this->get(caminho($url))->assertRedirect('/settings/account?email=invalid');
        expect($ana->fresh()->email)->toBe('ana@exemplo.com');
    });

    it('não troca para um e-mail que outra conta pegou nesse meio-tempo', function () {
        $ana = User::factory()->create(['email' => 'ana@exemplo.com']);
        $this->actingAs($ana)->putJson('/api/v1/account/email', ['email' => 'nova@exemplo.com', 'current_password' => 'password'])->assertOk();
        $url = null;
        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $m) use (&$url) {
            $url = $m->url;

            return true;
        });
        User::factory()->create(['email' => 'nova@exemplo.com']);

        $this->get(caminho($url))->assertRedirect('/settings/account?email=taken');
        expect($ana->fresh()->email)->toBe('ana@exemplo.com');
    });
});

describe('confirmação de e-mail', function () {
    it('o cadastro envia o link e ele confirma o e-mail', function () {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ana', 'email' => 'ana@exemplo.com', 'password' => 'senha-forte-1', 'password_confirmation' => 'senha-forte-1', 'accept_terms' => true,
        ])->assertCreated()->assertJsonPath('data.user.email_verified', false);

        $url = null;
        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $m) use (&$url) {
            $url = $m->url;

            return $m->hasTo('ana@exemplo.com') && ! $m->change;
        });

        $this->get(caminho($url))->assertRedirect('/settings/account?email=verified');
        expect(User::firstWhere('email', 'ana@exemplo.com')->email_verified_at)->not->toBeNull();
    });

    it('recusa link vencido ou adulterado', function () {
        $ana = User::factory()->unverified()->create();
        $vencido = URL::temporarySignedRoute('auth.verification.verify', now()->subMinute(), ['user' => $ana->id, 'hash' => sha1($ana->email)]);
        $this->get(caminho($vencido))->assertRedirect('/settings/account?email=expired');

        // Hash de outro endereço com assinatura válida também não confirma
        $outro = URL::temporarySignedRoute('auth.verification.verify', now()->addHour(), ['user' => $ana->id, 'hash' => sha1('x@exemplo.com')]);
        $this->get(caminho($outro))->assertRedirect('/settings/account?email=invalid');
        expect($ana->fresh()->email_verified_at)->toBeNull();
    });

    it('reenvia o link e avisa quando já está confirmado', function () {
        $ana = User::factory()->unverified()->create(['email' => 'ana@exemplo.com']);
        $this->actingAs($ana)->postJson('/api/v1/account/email/verification')
            ->assertOk()
            ->assertJsonPath('message', __('account.verification_sent', ['email' => 'ana@exemplo.com']));
        Mail::assertSent(VerifyEmailMail::class, 1);

        $bia = User::factory()->create();
        $this->actingAs($bia)->postJson('/api/v1/account/email/verification')
            ->assertOk()
            ->assertJsonPath('message', __('account.already_verified'));
        Mail::assertSent(VerifyEmailMail::class, 1);
    });
});
