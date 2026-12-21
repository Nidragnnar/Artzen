<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Confirmação de que a conta foi excluída
class AccountDeletedMail extends Mailable
{
    /**
     * @param  list<string>  $workspaces  nomes dos estúdios apagados junto
     */
    public function __construct(public string $name, public array $workspaces) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sua conta no Artzen foi excluída');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.account-deleted');
    }
}
