<?php

namespace App\Services\Account;

use App\Mail\AccountSecurityMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Confirmação de e-mail (cadastro e troca de e-mail). O link assinado leva o hash do endereço
 * confirmado: se o e-mail mudou depois de enviado, o link antigo deixa de valer (ADR 0018).
 */
class EmailVerifier
{
    // Para onde vai o link: o e-mail novo, se há troca pendente; senão, o atual
    public function target(User $user): ?string
    {
        if ($user->pending_email !== null) {
            return $user->pending_email;
        }

        return $user->email_verified_at === null ? $user->email : null;
    }

    public function send(User $user): void
    {
        $target = $this->target($user);
        if ($target === null) {
            return;
        }
        $minutes = (int) config('auth.verification_expire');
        $url = URL::temporarySignedRoute('auth.verification.verify', now()->addMinutes($minutes), ['user' => $user->id, 'hash' => sha1($target)]);

        try {
            Mail::to($target)->send(new VerifyEmailMail($user->name, $url, $user->pending_email !== null, intdiv($minutes, 60)));
        } catch (Throwable $e) {
            Log::warning('Falha ao enviar confirmação de e-mail', ['erro' => $e->getMessage()]);
        }
    }

    /**
     * @return 'verified'|'changed'|'invalid'|'taken'
     */
    public function verify(User $user, string $hash): string
    {
        // Troca de e-mail: o novo endereço passa a valer agora
        if ($user->pending_email !== null && hash_equals(sha1($user->pending_email), $hash)) {
            $old = $user->email;
            $new = $user->pending_email;
            $result = DB::transaction(function () use ($user, $new) {
                if (User::query()->where('email', $new)->whereKeyNot($user->id)->lockForUpdate()->exists()) {
                    $user->forceFill(['pending_email' => null])->save();

                    return 'taken';
                }
                $user->forceFill(['email' => $new, 'pending_email' => null, 'email_verified_at' => now()])->save();

                return 'changed';
            });
            if ($result === 'changed') {
                $this->notify($old, new AccountSecurityMail($user->name, 'email', (string) (config('legal.contact') ?: config('app.url')), $new));
            }

            return $result;
        }

        if (hash_equals(sha1($user->email), $hash)) {
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return 'verified';
        }

        return 'invalid';
    }

    public function notify(string $email, AccountSecurityMail $mail): void
    {
        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            Log::warning('Falha ao enviar aviso de segurança', ['erro' => $e->getMessage()]);
        }
    }
}
