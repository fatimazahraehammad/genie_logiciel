<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\ConventionStage;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\NoteSemestre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\MailService;

class DemandeController extends Controller
{
    private const SEMESTRES = ['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8', 'S9', 'S10'];

    private const TYPES_STAGE = ['PFE', 'PFA', 'initiation', 'autre'];

    public function create()
    {
        $etudiant = Etudiant::find(session('etudiant_id'));

        return view('etudiant.demande', [
            'etudiant' => $etudiant,
            'annees' => $this->annees($etudiant),
            'anneeCourante' => Demande::anneeUniversitaireCourante(),
            'niveauxValides' => $this->niveauxValides($etudiant),
            'semestresAvecNotes' => $this->semestresAvecNotes($etudiant),
            'typesStage' => self::TYPES_STAGE,
        ]);
    }

    public function store(Request $request)
    {
        $etudiant = Etudiant::find(session('etudiant_id'));

        if (! $etudiant) {
            session()->forget('etudiant_id');

            return redirect()->route('etudiant.identification')
                ->with('erreur', "Veuillez vous identifier d'abord.");
        }

        $type = $request->validate(
            ['type_document' => ['required', Rule::in(Demande::TYPES)]],
            ['type_document.required' => 'Choisissez le type de document.', 'type_document.in' => 'Type de document invalide.']
        )['type_document'];

        $donnees = $request->validate($this->regles($type, $this->niveaux($etudiant)), $this->messages(), $this->noms());

        $champsDemande = ['id_etudiant' => $etudiant->id_etudiant, 'type_document' => $type];

        foreach (['annee_universitaire', 'diplome_niveau', 'semestre'] as $champ) {
            if (isset($donnees[$champ])) {
                $champsDemande[$champ] = $donnees[$champ];
            }
        }

        $demande = new Demande($champsDemande);

        $convention = $type === 'convention_stage' ? $this->champsConvention($donnees) : null;

        $erreur = $demande->erreurConditions($convention);

        if ($erreur) {
            return back()->withInput()->with('erreur', $erreur);
        }

        DB::transaction(function () use ($demande, $convention) {
            $demande->save();

            if ($convention) {
                ConventionStage::create($convention + ['num_demande' => $demande->num_demande]);
            }
        });

        $demande->refresh();

        $emailEnvoye = app(MailService::class)->envoyer(
            $etudiant->email,
            'Demande enregistrée - ' . $demande->code,
            'emails.demande-enregistree',
            ['demande' => $demande]
        );

        $message = 'Votre demande a été enregistrée. Code de suivi : ' . $demande->code . '. ';
        $message .= $emailEnvoye
            ? 'Un email de confirmation vous a été envoyé. Délai de traitement : 7 jours maximum.'
            : "L'email de confirmation n'a pas pu être envoyé : conservez bien ce code.";

        return redirect()->route('etudiant.demande')->with('succes', $message);
    }

    private function regles(string $type, array $niveaux): array
    {
        $annee = ['required', 'string', 'regex:/^\d{4}-\d{4}$/'];

        return match ($type) {
            'attestation_scolarite' => [
                'annee_universitaire' => $annee,
            ],
            'attestation_reussite' => [
                'annee_universitaire' => $annee,
                'diplome_niveau' => ['required', Rule::in($niveaux)],
            ],
            'releve_notes' => [
                'annee_universitaire' => $annee,
                'semestre' => ['required', Rule::in(self::SEMESTRES)],
            ],
            'convention_stage' => [
                'entreprise_nom' => ['required', 'string', 'max:100'],
                'entreprise_adresse' => ['required', 'string', 'max:255'],
                'tuteur_nom' => ['required', 'string', 'max:100'],
                'tuteur_fonction' => ['required', 'string', 'max:100'],
                'tuteur_email' => ['required', 'email', 'max:100'],
                'sujet_stage' => ['required', 'string', 'max:255'],
                'type_stage' => ['required', Rule::in(self::TYPES_STAGE)],
                'type_stage_autre' => ['nullable', 'required_if:type_stage,autre', 'string', 'max:100'],
                'date_debut' => ['required', 'date'],
                'date_fin' => ['required', 'date'],
                'encadrant_pedagogique' => ['required', 'string', 'max:100'],
            ],
        };
    }

    private function champsConvention(array $donnees): array
    {
        return [
            'entreprise_nom' => $donnees['entreprise_nom'],
            'entreprise_adresse' => $donnees['entreprise_adresse'],
            'tuteur_nom' => $donnees['tuteur_nom'],
            'tuteur_fonction' => $donnees['tuteur_fonction'],
            'tuteur_email' => $donnees['tuteur_email'],
            'sujet_stage' => $donnees['sujet_stage'],
            'type_stage' => $donnees['type_stage'],
            'type_stage_autre' => $donnees['type_stage'] === 'autre' ? $donnees['type_stage_autre'] : null,
            'date_debut' => $donnees['date_debut'],
            'date_fin' => $donnees['date_fin'],
            'encadrant_pedagogique' => $donnees['encadrant_pedagogique'],
        ];
    }

    // Niveaux des inscriptions de l'étudiant (sans doublon, année la plus récente d'abord)
    private function niveaux(?Etudiant $etudiant): array
    {
        if (! $etudiant) {
            return [];
        }

        return Inscription::where('id_etudiant', $etudiant->id_etudiant)
            ->orderByDesc('annee_universitaire')
            ->pluck('diplome_niveau')
            ->unique()
            ->values()
            ->all();
    }

    private function niveauxValides(?Etudiant $etudiant)
    {
        if (! $etudiant) {
            return collect();
        }

        return Inscription::where('id_etudiant', $etudiant->id_etudiant)
            ->where('resultat', 'admis')
            ->orderByDesc('annee_universitaire')
            ->get();
    }

    private function semestresAvecNotes(?Etudiant $etudiant)
    {
        if (! $etudiant) {
            return collect();
        }

        return NoteSemestre::where('id_etudiant', $etudiant->id_etudiant)
            ->get()
            ->unique(fn ($note) => $note->annee_universitaire . $note->semestre)
            ->sortBy(fn ($note) => (int) substr($note->semestre, 1))
            ->values();
    }

    private function annees(?Etudiant $etudiant): array
    {
        $annees = [];

        if ($etudiant) {
            $annees = Inscription::where('id_etudiant', $etudiant->id_etudiant)
                ->pluck('annee_universitaire')
                ->merge(
                    NoteSemestre::where('id_etudiant', $etudiant->id_etudiant)->pluck('annee_universitaire')
                )
                ->unique()
                ->sortDesc()
                ->values()
                ->all();
        }

        if ($annees) {
            return $annees;
        }

        $debut = (int) substr(Demande::anneeUniversitaireCourante(), 0, 4);

        for ($a = $debut; $a >= $debut - 4; $a--) {
            $annees[] = $a . '-' . ($a + 1);
        }

        return $annees;
    }

    private function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'required_if' => 'Le champ « :attribute » est obligatoire.',
            'string' => 'Le champ « :attribute » est invalide.',
            'max' => 'Le champ « :attribute » est trop long (:max caractères maximum).',
            'email' => 'Le champ « :attribute » doit être une adresse email valide.',
            'date' => 'Le champ « :attribute » doit être une date valide.',
            'in' => 'La valeur choisie pour « :attribute » est invalide.',
            'regex' => 'Le champ « :attribute » est invalide (exemple : 2026-2027).',
        ];
    }

    private function noms(): array
    {
        return [
            'annee_universitaire' => 'Année universitaire',
            'diplome_niveau' => 'Niveau',
            'semestre' => 'Semestre',
            'entreprise_nom' => 'Entreprise (nom)',
            'entreprise_adresse' => 'Entreprise (adresse)',
            'tuteur_nom' => 'Tuteur (nom)',
            'tuteur_fonction' => 'Tuteur (fonction)',
            'tuteur_email' => 'Tuteur (email)',
            'sujet_stage' => 'Sujet du stage',
            'type_stage' => 'Type de stage',
            'type_stage_autre' => 'Type de stage (précision)',
            'date_debut' => 'Date de début',
            'date_fin' => 'Date de fin',
            'encadrant_pedagogique' => 'Encadrant pédagogique',
        ];
    }
}