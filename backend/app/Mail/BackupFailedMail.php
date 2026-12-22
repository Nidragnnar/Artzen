<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Aviso ao responsável pelo servidor: a cópia diária do banco não foi feita
class BackupFailedMail extends Mailable
{
    public function __construct(public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Artzen: problema na cópia do banco');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.backup-failed');
    }
}
