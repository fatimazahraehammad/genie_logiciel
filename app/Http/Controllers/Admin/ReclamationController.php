<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Reclamation;
use App\Services\DocumentPdfService;
use App\Services\MailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReclamationController extends Controller
{
    private const ONGLETS = [
        'attestation_scolarite' => 'Attestation de scolarité',
        'attestation_reussite'  => 'Attestation de réussite',
        'releve_notes'          => 'Relevé de notes',
    ];

    public function index(Request $request)
    {
        $onglets = auth('admin')->user()->service === 'scolarite' ? self::ONGLETS : [];
        $reclamations = $this->reclamationsDuService()->get();
        $type = null;

        if ($onglets) {
            $type = $request->query('type');

            if (! array_key_exists($type, $onglets)) {
                $demandee = $reclamations->firstWhere('num_reclamation', (int) $request->query('id'));
                $type = $demandee?->demande->type_document ?? array_key_first($onglets);
            }

            $reclamations = $reclamations->where('demande.type_document', $type)->values();
        }

        $selection = $request->filled('id')
            ? $reclamations->firstWhere('num_reclamation', (int) $request->query('id'))
            : $reclamations->first();

        $verification = $selection ? $this->verifier($selection) : null;

        return view('admin.reclamations', compact('reclamations', 'selection', 'verification', 'onglets', 'type'));
    }

    // Réponse libre (refus, ou retard non justifié)
    public function repondre(Request $request, int $id)
    {
        $request->validate(
            ['reponse' => 'required|string'],
            ['reponse.required' => 'Veuillez écrire une réponse.']
        );

        $reclamation = $this->trouver($id);

        if ($reclamation->statut === 'traitee') {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        // Un retard justifié se traite seulement par Valider ou Refuser
        if ($this->retardJustifie($reclamation)) {
            return back()->with('erreur', 'Retard justifié : validez ou refusez la demande.');
        }

        $this->cloturer($reclamation, $request->reponse);

        return $this->retourListe($reclamation, $this->envoyerReponse($reclamation), 'Réponse envoyée.', 'Réponse enregistrée');
    }

    // Aperçu du document, affiché dans le navigateur (retard)
    public function apercu(int $id)
    {
        $reclamation = $this->trouver($id);
        abort_unless($reclamation->motif === 'retard', 404);

        $demande = $reclamation->demande;

        try {
            $pdf = app(DocumentPdfService::class)->generer($demande);
        } catch (Throwable $e) {
            Log::warning('Génération PDF impossible : ' . $e->getMessage());

            return response('Impossible de générer l’aperçu du document.', 500);
        }

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $demande->code . '.pdf"',
        ]);
    }

    public function valider(int $id)
    {
        $reclamation = $this->trouver($id);
        abort_unless($reclamation->motif === 'retard', 404);

        if (! $this->traiterDemande($reclamation, ['statut' => 'acceptee'])) {
            return back()->with('erreur', 'Cette réclamation ou sa demande a déjà été traitée.');
        }

        $demande = $reclamation->demande->refresh();
        $this->cloturer($reclamation, 'Votre demande ' . $demande->code . ' a été acceptée.');

        $envoye = app(MailService::class)->envoyer(
            $reclamation->etudiant->email,
            'Demande acceptée - ' . $demande->code,
            'emails.demande-acceptee',
            ['demande' => $demande],
            [[
                'nom'     => $demande->type_document . '.pdf',
                'contenu' => fn () => app(DocumentPdfService::class)->generer($demande),
            ]]
        );

        return $this->retourListe($reclamation, $envoye, 'Demande validée. Le document a été envoyé à l’étudiant.', 'Demande validée');
    }

    public function refuser(Request $request, int $id)
    {
        $request->validate(
            ['raison_refus' => 'required|string|max:255'],
            [
                'raison_refus.required' => 'La raison du refus est obligatoire.',
                'raison_refus.max'      => 'La raison du refus ne doit pas dépasser 255 caractères.',
            ]
        );

        $reclamation = $this->trouver($id);
        abort_unless($reclamation->motif === 'retard', 404);

        $raison = $request->raison_refus;

        if (! $this->traiterDemande($reclamation, ['statut' => 'refusee', 'raison_refus' => $raison])) {
            return back()->with('erreur', 'Cette réclamation ou sa demande a déjà été traitée.');
        }

        $demande = $reclamation->demande->refresh();
        $this->cloturer($reclamation, 'Votre demande ' . $demande->code . ' a été refusée. Raison : ' . $raison);

        $envoye = app(MailService::class)->envoyer(
            $reclamation->etudiant->email,
            'Demande refusée - ' . $demande->code,
            'emails.demande-refusee',
            ['demande' => $demande]
        );

        return $this->retourListe($reclamation, $envoye, 'Demande refusée. L’étudiant a été informé par email.', 'Demande refusée');
    }

    public function irrecevable(Request $request, int $id)
    {
        $reclamation = $this->trouver($id);

        if ($reclamation->statut === 'traitee') {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        if ($this->retardJustifie($reclamation)) {
            return back()->with('erreur', 'Un retard justifié ne peut pas être déclaré irrecevable.');
        }

        $request->validate(
            ['raison' => 'required|string|max:255'],
            [
                'raison.required' => 'La raison est obligatoire.',
                'raison.max'      => 'La raison ne doit pas dépasser 255 caractères.',
            ]
        );

        $this->cloturer($reclamation, 'Votre réclamation est irrecevable. Raison : ' . $request->raison);

        return $this->retourListe(
            $reclamation,
            $this->envoyerReponse($reclamation),
            'Réclamation marquée irrecevable.',
            'Réclamation marquée irrecevable'
        );
    }

    private function trouver(int $id): Reclamation
    {
        return $this->reclamationsDuService()->where('num_reclamation', $id)->firstOrFail();
    }

    private function retardJustifie(Reclamation $reclamation): bool
    {
        $demande = $reclamation->demande;

        return $reclamation->motif === 'retard'
            && (int) $demande->id_etudiant === (int) $reclamation->id_etudiant
            && $demande->statut === 'en_attente'
            && $demande->date_demande->lte(now()->subDays(7));
    }

    // Modifie la demande seulement si elle est encore en attente (pas de double traitement)
    private function traiterDemande(Reclamation $reclamation, array $valeurs): bool
    {
        if ($reclamation->statut === 'traitee'
            || (int) $reclamation->demande->id_etudiant !== (int) $reclamation->id_etudiant) {
            return false;
        }

        return Demande::where('num_demande', $reclamation->num_demande)
            ->where('statut', 'en_attente')
            ->update($valeurs + [
                'date_traitement' => now(),
                'id_admin'        => auth('admin')->id(),
            ]) === 1;
    }

    private function cloturer(Reclamation $reclamation, string $reponse): void
    {
        $reclamation->update([
            'statut'       => 'traitee',
            'reponse'      => $reponse,
            'date_reponse' => now(),
            'id_admin'     => auth('admin')->id(),
        ]);
    }

    private function retourListe(Reclamation $reclamation, bool $envoye, string $succes, string $enregistre)
    {
        $type = $reclamation->demande->type_document;
        $parametres = array_key_exists($type, self::ONGLETS) ? ['type' => $type] : [];

        return redirect()->route('admin.reclamations', $parametres)->with(
            'succes',
            $envoye ? $succes : $enregistre . ', mais l’email n’a pas pu être envoyé.'
        );
    }

    private function envoyerReponse(Reclamation $reclamation): bool
    {
        return app(MailService::class)->envoyer(
            $reclamation->etudiant->email,
            'Réponse à votre réclamation - ' . $reclamation->code,
            'emails.reclamation-repondue',
            ['reclamation' => $reclamation]
        );
    }

    private function reclamationsDuService()
    {
        $query = Reclamation::with(['etudiant', 'demande'])
            ->orderByRaw("statut = 'traitee'")
            ->orderByDesc('date_depot');

        $service = auth('admin')->user()->service;
        $query->whereHas('demande', fn ($q) => $q->duService($service));

        return $query;
    }

    private function verifier(Reclamation $reclamation): array
    {
        $demande = $reclamation->demande;
        $etapes = [];

        $appartient = $demande && (int) $demande->id_etudiant === (int) $reclamation->id_etudiant;
        $etapes[] = [
            'texte' => $appartient ? 'La demande appartient bien à cet étudiant' : "La demande n'appartient pas à cet étudiant",
            'ok' => $appartient,
        ];

        if (! $appartient) {
            return ['etapes' => $etapes, 'conclusion' => 'Réclamation irrecevable', 'ok' => false];
        }

        if ($reclamation->motif === 'retard') {
            $justifiee = $demande->statut === 'en_attente' && $demande->date_demande->lte(now()->subDays(7));
            $etapes[] = [
                'texte' => $justifiee ? 'Demande en attente depuis 7 jours ou plus' : "La demande a moins de 7 jours ou n'est plus en attente",
                'ok' => $justifiee,
            ];
            return [
                'etapes' => $etapes,
                'conclusion' => $justifiee ? 'Réclamation justifiée : traiter la demande' : "Réclamation non justifiée : un retard ne peut être signalé qu'après 7 jours",
                'ok' => $justifiee,
            ];
        }

        if ($reclamation->motif === 'refus') {
            $refusee = $demande->statut === 'refusee';
            $etapes[] = [
                'texte' => $refusee ? 'La demande a bien été refusée' : "La demande n'a pas été refusée",
                'ok' => $refusee,
            ];
            return [
                'etapes' => $etapes,
                'conclusion' => $refusee
                    ? 'Rappeler la raison du refus : ' . ($demande->raison_refus ?? 'non précisée')
                    : "Anomalie : la demande n'a pas été refusée, la prendre en compte",
                'ok' => $refusee,
            ];
        }

        // motif = erreur
        $acceptee = $demande->statut === 'acceptee';
        $etapes[] = [
            'texte' => $acceptee ? 'La demande est acceptée : un document a été envoyé' : "La demande n'est pas acceptée : aucun document n'a été envoyé",
            'ok' => $acceptee,
        ];
        if ($acceptee) {
            $etapes[] = ['texte' => 'Document à comparer aux données de la base', 'ok' => true];
        }
        return [
            'etapes' => $etapes,
            'conclusion' => $acceptee
                ? 'Vérifier le document'
                : 'Aucun document à corriger',
            'ok' => $acceptee,
        ];
    }
}