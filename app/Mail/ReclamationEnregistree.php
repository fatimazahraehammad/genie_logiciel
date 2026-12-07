<?php

namespace App\Mail;

use App\Models\Reclamation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReclamationEnregistree extends Mailable
{
    use Queueable, SerializesModels;

    public $reclamation;

    public function __construct(Reclamation $reclamation)
    {
        $this->reclamation = $reclamation;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Réclamation enregistrée - ' . $this->reclamation->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.reclamation-enregistree',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}