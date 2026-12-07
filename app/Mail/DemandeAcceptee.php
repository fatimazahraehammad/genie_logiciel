<?php

namespace App\Mail;

use App\Models\Demande;
use App\Services\DocumentPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemandeAcceptee extends Mailable
{
    use Queueable, SerializesModels;

    public $demande;

    public function __construct(Demande $demande)
    {
        $this->demande = $demande;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Demande acceptée - ' . $this->demande->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.demande-acceptee',
        );
    }

    public function attachments(): array
    {
        $demande = $this->demande;

        return [
            Attachment::fromData(function () use ($demande) {
                return app(DocumentPdfService::class)->generer($demande);
            }, $demande->type_document . '.pdf')->withMime('application/pdf'),
        ];
    }
}