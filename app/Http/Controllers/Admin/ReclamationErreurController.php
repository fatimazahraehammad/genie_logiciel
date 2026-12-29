<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Reclamation;
use App\Services\CorrectionDocumentService;
use App\Services\DocumentPdfService;
use App\Services\MailService;
use Illuminate\Http\Request;

class ReclamationErreurController extends Controller
{
    public function show(int $id)
    {
        return view('admin.reclamation-erreur', ['selection' => $this->reclamation($id)]);
    }

    public function apercu(int $id, DocumentPdfService $pdf)
    {
        $demande = $this->reclamation($id)->demande;

        abort_unless($demande->statut === 'acceptee', 404);

        return response($pdf->generer($demande), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $demande->code . '_apercu.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function valider(int $id, CorrectionDocumentService $correction)
    {
        $reclamation = $this->reclamation($id);
        $analyse = $correction->analyser($reclamation);

        if ($analyse['etat'] !== 'different') {
            return back()->with('erreur', 'Il n’y a aucune correction à valider pour cette réclamation.');
        }

        if (! $this->traiter($reclamation, 'Votre document a été corrigé.')) {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        $demande = $analyse['demande'];

        $envoye = $this->envoyer(
            $reclamation,
            'Document corrigé - ' . $demande->code,
            'emails.erreur-corrigee',
            ['demande' => $demande],
            $this->piece($demande, '_corrige')
        );

        return $this->retour($envoye, 'Correction validée. Le document corrigé a été envoyé à l’étudiant.');
    }

    public function refuser(Request $request, int $id, CorrectionDocumentService $correction)
    {
        $reclamation = $this->reclamation($id);

        $raison = $request->validate(
            ['raison' => ['required', 'string', 'max:500']],
            [
                'raison.required' => 'La raison du refus est obligatoire.',
                'raison.max' => 'La raison est trop longue (500 caractères maximum).',
            ]
        )['raison'];

        if ($correction->analyser($reclamation)['etat'] === 'identique') {
            return back()->with('erreur', 'Aucune différence : utilisez « Aucune erreur trouvée ».');
        }

        if (! $this->traiter($reclamation, $raison)) {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        $envoye = $this->envoyer(
            $reclamation,
            'Réclamation refusée - ' . $reclamation->code,
            'emails.erreur-refusee'
        );

        return $this->retour($envoye, 'Réclamation refusée. L’étudiant a été informé par email.');
    }

    public function aucuneErreur(int $id, CorrectionDocumentService $correction)
    {
        $reclamation = $this->reclamation($id);
        $analyse = $correction->analyser($reclamation);

        if ($analyse['etat'] !== 'identique') {
            return back()->with('erreur', 'Les données ont changé ou aucun document n’a été envoyé.');
        }

        $demande = $analyse['demande'];
        $service = $demande->type_document === 'convention_stage' ? 'service des stages' : 'service de scolarité';
        $message = 'Votre document correspond aux données enregistrées. Pour toute remarque, veuillez vous adresser au '
            . $service . ' de l’école.';

        if (! $this->traiter($reclamation, $message)) {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        $envoye = $this->envoyer(
            $reclamation,
            'Réponse à votre réclamation - ' . $reclamation->code,
            'emails.aucune-erreur',
            ['demande' => $demande],
            $this->piece($demande)
        );

        return $this->retour($envoye, 'Réponse envoyée : aucune erreur trouvée.');
    }

    private function reclamation(int $id): Reclamation
    {
        $service = auth('admin')->user()->service;

        return Reclamation::with(['etudiant', 'demande'])
            ->where('motif', 'erreur')
            ->whereHas('demande', fn ($q) => $q->duService($service))
            ->findOrFail($id);
    }

    private function traiter(Reclamation $reclamation, string $reponse): bool
    {
        $modifiees = Reclamation::where('num_reclamation', $reclamation->num_reclamation)
            ->where('statut', 'en_attente_traitement')
            ->update([
                'statut' => 'traitee',
                'reponse' => $reponse,
                'date_reponse' => now(),
                'id_admin' => auth('admin')->id(),
            ]);

        $reclamation->refresh();

        return $modifiees === 1;
    }

    private function piece(Demande $demande, string $suffixe = ''): array
    {
        return [[
            'nom' => $demande->type_document . $suffixe . '.pdf',
            'contenu' => fn () => app(DocumentPdfService::class)->generer($demande),
        ]];
    }

    private function envoyer(Reclamation $reclamation, string $sujet, string $vue, array $donnees = [], array $pieces = []): bool
    {
        return app(MailService::class)->envoyer(
            $reclamation->etudiant->email,
            $sujet,
            $vue,
            ['reclamation' => $reclamation] + $donnees,
            $pieces
        );
    }

    private function retour(bool $envoye, string $succes)
    {
        return $envoye
            ? back()->with('succes', $succes)
            : back()->with('erreur', 'Réclamation traitée, mais l’email n’a pas pu être envoyé.');
    }
}
