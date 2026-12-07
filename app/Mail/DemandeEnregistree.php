<?php

namespace App\Mail;

use App\Models\Demande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemandeEnregistree extends Mailable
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
            subject: 'Demande enregistrée - ' . $this->demande->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.demande-enregistree',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}