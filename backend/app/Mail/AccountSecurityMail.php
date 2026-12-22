<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Aviso de segurança: senha trocada ou e-mail da conta trocado
class AccountSecurityMail extends Mailable
{
    /**
     * @param  'password'|'email'  $kind
     */
    public function __construct(public string $name, public string $kind, public string $url, public ?string $newEmail = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'password' ? 'Sua senha do Artzen foi trocada' : 'O e-mail da sua conta no Artzen foi trocado');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.account-security');
    }
}
