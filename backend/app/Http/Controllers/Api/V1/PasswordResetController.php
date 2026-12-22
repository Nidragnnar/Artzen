<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * "Esqueci minha senha": link por e-mail e criação da nova senha (ADR 0018).
 */
class PasswordResetController extends Controller
{
    /**
     * Envia o link para criar uma nova senha. A resposta é sempre a mesma, para não revelar se o e-mail tem conta.
     *
     * @unauthenticated
     */
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        Password::broker()->sendResetLink(['email' => mb_strtolower(trim($data['email']))]);

        return response()->json(['message' => __('account.reset_sent')]);
    }

    /**
     * Cria a nova senha com o token do e-mail. Sessões abertas em outros aparelhos deixam de valer.
     *
     * @unauthenticated
     */
    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::broker()->reset(
            ['email' => mb_strtolower(trim($data['email'])), 'token' => $data['token'], 'password' => $data['password']],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
                // O link chegou no e-mail da conta: isso também confirma o e-mail
                $user->email_verified_at ??= now();
                $user->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => __('account.reset_invalid')]);
        }

        return response()->json(['message' => __('account.reset_done')]);
    }
}
