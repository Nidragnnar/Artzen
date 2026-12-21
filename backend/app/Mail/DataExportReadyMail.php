<?php

namespace App\Mail;

use App\Models\DataExport;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Exportação dos dados pronta para baixar
class DataExportReadyMail extends Mailable
{
    public function __construct(public DataExport $export, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Seus dados do Artzen estão prontos para baixar');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.data-export-ready');
    }
}
