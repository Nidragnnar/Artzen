<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Mail\AccountSecurityMail;
use App\Models\User;
use App\Services\Account\EmailVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Dados da própria conta: nome, e-mail (com confirmação) e senha (ADR 0018).
 */
class ProfileController extends Controller
{
    public function __construct(private EmailVerifier $verifier) {}

    /**
     * Troca o nome.
     */
    public function update(Request $request): UserResource
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $user = $this->user($request);
        $user->forceFill(['name' => trim($data['name'])])->save();

        return new UserResource($user);
    }

    /**
     * Troca a senha. Pede a atual; outros aparelhos saem da conta, este continua.
     */
    public function password(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);
        $user = $this->user($request);
        $this->checkPassword($user, $data['current_password']);

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $this->verifier->notify($user->email, new AccountSecurityMail($user->name, 'password', rtrim((string) config('app.url'), '/').'/forgot-password'));

        return response()->noContent();
    }

    /**
     * Pede a troca de e-mail. O novo só passa a valer depois de confirmado pelo link enviado a ele.
     */
    public function email(Request $request): UserResource
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
        $user = $this->user($request);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::notIn([$user->email])],
            'current_password' => ['required', 'string'],
        ], ['email.not_in' => __('account.email_same')]);
        $this->checkPassword($user, $data['current_password']);

        // Mensagem própria: o e-mail de outra pessoa não deve parecer erro genérico
        if (User::query()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => __('account.email_taken')]);
        }

        $user->forceFill(['pending_email' => $data['email']])->save();
        $this->verifier->send($user);

        return new UserResource($user);
    }

    /**
     * Desiste da troca de e-mail pendente.
     */
    public function cancelEmail(Request $request): UserResource
    {
        $user = $this->user($request);
        $user->forceFill(['pending_email' => null])->save();

        return new UserResource($user);
    }

    /**
     * Reenvia o link de confirmação (do e-mail atual ou do novo, se há troca pendente).
     */
    public function resend(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $target = $this->verifier->target($user);
        if ($target === null) {
            return response()->json(['message' => __('account.already_verified')]);
        }
        $this->verifier->send($user);

        return response()->json(['message' => __('account.verification_sent', ['email' => $target])]);
    }

    /**
     * Link do e-mail de confirmação. Não pede login: a assinatura e o hash do endereço são a credencial.
     *
     * @unauthenticated
     */
    public function verify(Request $request, string $user, string $hash): RedirectResponse
    {
        $account = User::query()->find($user);
        $result = match (true) {
            ! $request->hasValidSignature() => 'expired',
            $account === null => 'invalid',
            default => $this->verifier->verify($account, $hash),
        };

        return redirect('/settings/account?email='.$result);
    }

    private function checkPassword(User $user, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('account.wrong_password')]);
        }
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
