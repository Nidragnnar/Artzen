<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Link para criar uma nova senha ("esqueci minha senha")
class PasswordResetMail extends Mailable
{
    public function __construct(public string $name, public string $url, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Crie uma nova senha no Artzen');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.password-reset');
    }
}
