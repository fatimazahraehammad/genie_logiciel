<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Services\DocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use App\Services\MailService;


class DemandeController extends Controller
{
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

        $type = $request->query('type');
        if (! array_key_exists($type, $onglets)) {
            $type = array_key_first($onglets);
        }

        $demandes = Demande::duService($admin->service)
            ->where('type_document', $type)
            ->where('statut', 'en_attente')
            ->with(['etudiant', 'convention'])
            ->orderByDesc('date_demande')
            ->orderByDesc('num_demande')
            ->get();

        $selection = $demandes->firstWhere('num_demande', (int) $request->query('demande'))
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

    public function valider(Demande $demande)
    {
        $admin = $this->autoriser($demande);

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

               $envoye = app(MailService::class)->envoyer(
            $demande->etudiant->email,
            'Demande acceptée - ' . $demande->code,
            'emails.demande-acceptee',
            ['demande' => $demande],
            [[
                'nom'     => $demande->type_document . '.pdf',
                'contenu' => fn () => app(DocumentPdfService::class)->generer($demande),
            ]]
        );

        if (! $envoye) {
            return $retour->with(
                'adm_warn',
                'Demande ' . $demande->code . ' validée, mais l’email n’a pas pu être envoyé.'
            );
        }
        
        return $retour->with('adm_ok', 'Demande ' . $demande->code . ' validée. Le document a été envoyé à l’étudiant.');
    }
    

    public function refuser(Request $request, Demande $demande)
    {
        $admin = $this->autoriser($demande);

        $raison = trim((string) $request->input('raison_refus'));
        if ($raison === '' || mb_strlen($raison) > 255) {
            return back()
                ->withInput()
                ->with('adm_ko', 'La raison du refus est obligatoire (255 caractères maximum).');
        }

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

                $envoye = app(MailService::class)->envoyer(
            $demande->etudiant->email,
            'Demande refusée - ' . $demande->code,
            'emails.demande-refusee',
            ['demande' => $demande]
        );

        if (! $envoye) {
            return $retour->with(
                'adm_warn',
                'Demande ' . $demande->code . ' refusée, mais l’email n’a pas pu être envoyé.'
            );
        }

        return $retour->with('adm_ok', 'Demande ' . $demande->code . ' refusée. L’étudiant a été informé par email.');
    }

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

    private function anneeEnCours(): string
    {
        $annee = (int) now()->format('Y');
        $mois = (int) now()->format('n');

        return $mois >= 9
            ? $annee . '-' . ($annee + 1)
            : ($annee - 1) . '-' . $annee;
    }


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
                $inscription = $etudiant->inscriptions()
                    ->where('annee_universitaire', $this->anneeEnCours())
                    ->first();
                $inscrit = $inscription !== null;
                $convention = $demande->convention;
                $datesOk = $convention
                    && $convention->date_fin->gt($convention->date_debut);

                $conditions = [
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

                if (! $convention) {
                    return $conditions;
                }

                $debut = $convention->date_debut;
                $fin = $convention->date_fin;

                
                $debutOk = $debut->gte($demande->date_demande->copy()->startOfDay());
                $conditions[] = [
                    'ok' => $debutOk,
                    'texte' => $debutOk
                        ? 'Date de début non passée au moment de la demande'
                        : 'Date de début déjà passée au moment de la demande',
                ];

                $estPfe = $convention->type_stage === 'PFE';

                if ($estPfe) {
                    $derniere = $inscrit && preg_match('/^(?!CP)[A-Z]+3$/', $inscription->diplome_niveau) === 1;
                    $conditions[] = [
                        'ok' => $derniere,
                        'texte' => $derniere
                            ? 'PFE : étudiant en dernière année'
                            : 'PFE : étudiant pas en dernière année',
                    ];
                }

                [$min, $max] = $estPfe ? [4, 6] : [1, 3];
                $dureeOk = $fin->copy()->addDay()->gte($debut->copy()->addMonthsNoOverflow($min))
                    && $fin->lte($debut->copy()->addMonthsNoOverflow($max));
                $conditions[] = [
                    'ok' => $dureeOk,
                    'texte' => $dureeOk
                        ? "Durée conforme ($min à $max mois)"
                        : "Durée non conforme ($min à $max mois attendus)",
                ];

                return $conditions;
        }

        return [];
    }
}