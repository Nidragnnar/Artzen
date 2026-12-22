<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Link para confirmar o e-mail (cadastro ou troca de e-mail)
class VerifyEmailMail extends Mailable
{
    public function __construct(public string $name, public string $url, public bool $change, public int $hours) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->change ? 'Confirme seu novo e-mail no Artzen' : 'Confirme seu e-mail no Artzen');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.verify-email');
    }
}
