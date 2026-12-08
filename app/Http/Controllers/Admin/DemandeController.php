<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DemandeAcceptee;
use App\Mail\DemandeRefusee;
use App\Models\Demande;
use App\Services\DocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class DemandeController extends Controller
{
    /** Onglets affichés selon le service de l'admin connecté. */
    private const ONGLETS = [
        'scolarite' => [
            'attestation_scolarite' => 'Attestation de scolarité',
            'attestation_reussite'  => 'Attestation de réussite',
            'releve_notes'          => 'Relevé de notes',
        ],
        'stage' => [
            'convention_stage' => 'Convention de stage',
        ],
    ];

    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $onglets = self::ONGLETS[$admin->service];

        // Onglet actif (le premier si le paramètre est absent ou invalide)
        $type = $request->query('type');
        if (! array_key_exists($type, $onglets)) {
            $type = array_key_first($onglets);
        }

        // Chaque admin ne voit que les demandes de son service
        $demandes = Demande::duService($admin->service)
            ->where('type_document', $type)
            ->with(['etudiant', 'convention'])
            ->orderByRaw("CASE WHEN statut = 'en_attente' THEN 0 ELSE 1 END")
            ->orderByDesc('date_demande')
            ->get();

        // Demande affichée dans le panneau de détail
        $selection = $demandes->firstWhere('num_demande', (int) $request->query('demande'))
            ?? $demandes->firstWhere('statut', 'en_attente')
            ?? $demandes->first();

        $conditions = $selection ? $this->verifierConditions($selection) : [];

        return view('admin.demandes', [
            'estStage'   => $admin->service === 'stage',
            'onglets'    => $onglets,
            'type'       => $type,
            'demandes'   => $demandes,
            'selection'  => $selection,
            'conditions' => $conditions,
        ]);
    }

    /**
     * Télécharger le document (PDF) pour le vérifier avant de valider.
     */
    public function telecharger(Demande $demande)
    {
        $this->autoriser($demande);

        try {
            $pdf = app(DocumentPdfService::class)->generer($demande);
        } catch (Throwable $e) {
            Log::warning('Génération PDF impossible : ' . $e->getMessage());

            return redirect()
                ->route('admin.demandes', ['type' => $demande->type_document])
                ->with('adm_ko', 'Impossible de générer le document : ' . Str::limit($e->getMessage(), 150));
        }

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $demande->code . '_' . $demande->type_document . '.pdf"',
        ]);
    }

    /**
     * Valider la demande : statut « acceptee », puis email avec le document en pièce jointe.
     */
    public function valider(Demande $demande)
    {
        $admin = $this->autoriser($demande);

        // Mise à jour atomique : ne passe que si la demande est encore en attente
        $modifiees = Demande::where('num_demande', $demande->num_demande)
            ->where('statut', 'en_attente')
            ->update([
                'statut'          => 'acceptee',
                'date_traitement' => now(),
                'id_admin'        => $admin->id_admin,
            ]);

        $retour = redirect()->route('admin.demandes', ['type' => $demande->type_document]);

        if ($modifiees === 0) {
            return $retour->with('adm_ko', 'Cette demande a déjà été traitée : elle n’est plus modifiable.');
        }

        $demande->refresh();

        try {
            Mail::to($demande->etudiant->email)->send(new DemandeAcceptee($demande));
        } catch (Throwable $e) {
            Log::warning('Email d’acceptation non envoyé : ' . $e->getMessage());

            return $retour->with(
                'adm_warn',
                'Demande ' . $demande->code . ' validée, mais l’email n’a pas pu être envoyé : ' . Str::limit($e->getMessage(), 150)
            );
        }

        return $retour->with('adm_ok', 'Demande ' . $demande->code . ' validée. Le document a été envoyé à l’étudiant.');
    }

    /**
     * Refuser la demande : raison obligatoire, statut « refusee », puis email avec la raison.
     */
    public function refuser(Request $request, Demande $demande)
    {
        $admin = $this->autoriser($demande);

        $raison = trim((string) $request->input('raison_refus'));
        if ($raison === '' || mb_strlen($raison) > 255) {
            return back()
                ->withInput()
                ->with('adm_ko', 'La raison du refus est obligatoire (255 caractères maximum).');
        }

        // Mise à jour atomique : ne passe que si la demande est encore en attente
        $modifiees = Demande::where('num_demande', $demande->num_demande)
            ->where('statut', 'en_attente')
            ->update([
                'statut'          => 'refusee',
                'raison_refus'    => $raison,
                'date_traitement' => now(),
                'id_admin'        => $admin->id_admin,
            ]);

        $retour = redirect()->route('admin.demandes', ['type' => $demande->type_document]);

        if ($modifiees === 0) {
            return $retour->with('adm_ko', 'Cette demande a déjà été traitée : elle n’est plus modifiable.');
        }

        $demande->refresh();

        try {
            Mail::to($demande->etudiant->email)->send(new DemandeRefusee($demande));
        } catch (Throwable $e) {
            Log::warning('Email de refus non envoyé : ' . $e->getMessage());

            return $retour->with(
                'adm_warn',
                'Demande ' . $demande->code . ' refusée, mais l’email n’a pas pu être envoyé : ' . Str::limit($e->getMessage(), 150)
            );
        }

        return $retour->with('adm_ok', 'Demande ' . $demande->code . ' refusée. L’étudiant a été informé par email.');
    }

    /**
     * Sécurité : l'admin connecté ne peut agir que sur les demandes de son service.
     * Renvoie l'admin connecté, ou une erreur 403.
     */
    private function autoriser(Demande $demande)
    {
        $admin = Auth::guard('admin')->user();

        abort_unless(
            array_key_exists($demande->type_document, self::ONGLETS[$admin->service] ?? []),
            403,
            'Cette demande n’appartient pas à votre service.'
        );

        return $admin;
    }

    /** Année universitaire en cours, ex. 2026-2027 (la rentrée est en septembre). */
    private function anneeEnCours(): string
    {
        $annee = (int) now()->format('Y');
        $mois = (int) now()->format('n');

        return $mois >= 9
            ? $annee . '-' . ($annee + 1)
            : ($annee - 1) . '-' . $annee;
    }

    /**
     * Conditions vérifiées pour la demande affichée.
     * Renvoie une liste de lignes : ['ok' => bool, 'texte' => string].
     */
    private function verifierConditions(Demande $demande): array
    {
        $etudiant = $demande->etudiant;
        $annee = $demande->annee_universitaire;

        switch ($demande->type_document) {
            case 'attestation_scolarite':
                $ok = $etudiant->inscriptions()
                    ->where('annee_universitaire', $annee)
                    ->exists();

                return [[
                    'ok' => $ok,
                    'texte' => $ok
                        ? 'Étudiant inscrit pour l’année choisie'
                        : 'Aucune inscription trouvée pour l’année choisie',
                ]];

            case 'attestation_reussite':
                $ok = $etudiant->inscriptions()
                    ->where('annee_universitaire', $annee)
                    ->when($demande->diplome_niveau, fn ($q) => $q->where('diplome_niveau', $demande->diplome_niveau))
                    ->where('resultat', 'admis')
                    ->exists();

                return [[
                    'ok' => $ok,
                    'texte' => $ok
                        ? 'Résultat « admis » pour l’année et le niveau'
                        : 'Pas de résultat « admis » pour l’année et le niveau',
                ]];

            case 'releve_notes':
                $notes = $etudiant->notes()
                    ->where('annee_universitaire', $annee)
                    ->when($demande->semestre, fn ($q) => $q->where('semestre', $demande->semestre))
                    ->get();
                $ok = $notes->isNotEmpty() && $notes->every(fn ($n) => $n->valide);

                return [[
                    'ok' => $ok,
                    'texte' => $ok
                        ? 'Notes du semestre validées'
                        : 'Notes du semestre non validées ou introuvables',
                ]];

            case 'convention_stage':
                $inscrit = $etudiant->inscriptions()
                    ->where('annee_universitaire', $this->anneeEnCours())
                    ->exists();
                $convention = $demande->convention;
                $datesOk = $convention
                    && $convention->date_fin->gt($convention->date_debut);

                return [
                    [
                        'ok' => $inscrit,
                        'texte' => $inscrit
                            ? 'Étudiant inscrit pour l’année en cours'
                            : 'Étudiant non inscrit pour l’année en cours',
                    ],
                    [
                        'ok' => (bool) $datesOk,
                        'texte' => $datesOk
                            ? 'Date de fin postérieure à la date de début'
                            : 'Date de fin non postérieure à la date de début',
                    ],
                ];
        }

        return [];
    }
}