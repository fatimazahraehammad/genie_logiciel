<?php

namespace App\Services;

use App\Models\Demande;
use Barryvdh\DomPDF\Facade\Pdf;
use InvalidArgumentException;

class DocumentPdfService
{
   
    public function generer(Demande $demande): string
    {
        $vue = match ($demande->type_document) {
            'attestation_scolarite' => 'pdf.attestation_scolarite',
            'attestation_reussite'  => 'pdf.attestation_reussite',
            'releve_notes'          => 'pdf.releve_notes',
            'convention_stage'      => 'pdf.convention_stage',
            default => throw new InvalidArgumentException(
                'Type de document inconnu : ' . $demande->type_document
            ),
        };

        
        $demande->loadMissing([
            'etudiant.inscriptions',
            'etudiant.notes',
            'convention',
        ]);

            return Pdf::loadView($vue, ['demande' => $demande])
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4')
            ->output();
    }
}