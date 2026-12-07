<?php

namespace App\Mail;

use App\Models\Reclamation;
use App\Services\DocumentPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReclamationRepondue extends Mailable
{
    use Queueable, SerializesModels;

    public $reclamation;
    public $avecDocumentCorrige;

    public function __construct(Reclamation $reclamation, bool $avecDocumentCorrige)
    {
        $this->reclamation = $reclamation;
        $this->avecDocumentCorrige = $avecDocumentCorrige;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Réponse à votre réclamation - ' . $this->reclamation->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.reclamation-repondue',
        );
    }

    public function attachments(): array
    {
        if (!$this->avecDocumentCorrige) {
            return [];
        }

        $demande = $this->reclamation->demande;

        return [
            Attachment::fromData(function () use ($demande) {
                return app(DocumentPdfService::class)->generer($demande);
            }, $demande->type_document . '_corrige.pdf')->withMime('application/pdf'),
        ];
    }
}