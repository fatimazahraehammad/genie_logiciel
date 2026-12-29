<?php

namespace App\Services;

use App\Models\ConventionStage;
use App\Models\Demande;
use App\Models\EnvoiDocument;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\NoteModule;
use App\Models\Reclamation;

class CorrectionDocumentService
{
    public function contenu(Demande $demande): array
    {
        $etudiant = Etudiant::findOrFail($demande->id_etudiant);

        $commun = [
            'nom' => $etudiant->nom,
            'prenom' => $etudiant->prenom,
        ];

        return $commun + match ($demande->type_document) {
            'attestation_scolarite' => $this->scolarite($demande, $etudiant),
            'attestation_reussite' => $this->reussite($demande, $etudiant),
            'releve_notes' => $this->releve($demande, $etudiant),
            'convention_stage' => $this->convention($demande),
        };
    }

    public function enregistrer(Demande $demande, bool $reussi): EnvoiDocument
    {
        return EnvoiDocument::create([
            'num_demande' => $demande->num_demande,
            'date_envoi' => now(),
            'reussi' => $reussi,
            'contenu' => $this->contenu($demande),
        ]);
    }

    public function dernierEnvoiReussi(Demande $demande): ?EnvoiDocument
    {
        return EnvoiDocument::where('num_demande', $demande->num_demande)
            ->where('reussi', true)
            ->orderByDesc('date_envoi')
            ->orderByDesc('id_envoi')
            ->first();
    }

    public function estPermis(Demande $demande): bool
    {
        $inscriptions = Inscription::where('id_etudiant', $demande->id_etudiant)
            ->where('annee_universitaire', $demande->annee_universitaire);

        return match ($demande->type_document) {
            'attestation_scolarite' => $inscriptions->exists(),
            'attestation_reussite' => $inscriptions
                ->when($demande->diplome_niveau, fn ($q) => $q->where('diplome_niveau', $demande->diplome_niveau))
                ->where('resultat', 'admis')
                ->exists(),
            default => true,
        };
    }

    public function analyser(Reclamation $reclamation): array
    {
        $demande = Demande::find($reclamation->num_demande);

        $resultat = ['demande' => $demande, 'etat' => 'sans_envoi', 'permis' => false];

        if (! $demande
            || $demande->statut !== 'acceptee'
            || (int) $demande->id_etudiant !== (int) $reclamation->id_etudiant) {
            return $resultat;
        }

        $envoi = $this->dernierEnvoiReussi($demande);

        if (! $envoi) {
            return $resultat;
        }

        $resultat['etat'] = $envoi->contenu === $this->contenu($demande) ? 'identique' : 'different';
        $resultat['permis'] = $this->estPermis($demande);

        return $resultat;
    }

    private function scolarite(Demande $demande, Etudiant $etudiant): array
    {
        $inscription = Inscription::where('id_etudiant', $etudiant->id_etudiant)
            ->where('annee_universitaire', $demande->annee_universitaire)
            ->orderBy('id_inscription')
            ->first();

        return [
            'cin' => $etudiant->cin,
            'num_apogee' => $etudiant->num_apogee,
            'cne' => $etudiant->cne,
            'date_naissance' => $etudiant->date_naissance,
            'lieu_naissance' => $etudiant->lieu_naissance,
            'annee_universitaire' => $demande->annee_universitaire,
            'inscrit' => $inscription !== null,
            'niveau' => $demande->diplome_niveau ?: $inscription?->diplome_niveau,
            'diplome' => $inscription?->diplome,
            'filiere' => $inscription?->filiere,
        ];
    }

    private function reussite(Demande $demande, Etudiant $etudiant): array
    {
        $admis = Inscription::where('id_etudiant', $etudiant->id_etudiant)
            ->where('annee_universitaire', $demande->annee_universitaire)
            ->when($demande->diplome_niveau, fn ($q) => $q->where('diplome_niveau', $demande->diplome_niveau))
            ->where('resultat', 'admis')
            ->orderBy('id_inscription')
            ->first();

        return [
            'cin' => $etudiant->cin,
            'num_apogee' => $etudiant->num_apogee,
            'date_naissance' => $etudiant->date_naissance,
            'lieu_naissance' => $etudiant->lieu_naissance,
            'annee_universitaire' => $demande->annee_universitaire,
            'admis' => $admis !== null,
            'niveau' => $demande->diplome_niveau ?: $admis?->diplome_niveau,
            'diplome' => $admis?->diplome,
            'filiere' => $admis?->filiere,
        ];
    }

    private function releve(Demande $demande, Etudiant $etudiant): array
    {
        $notes = NoteModule::with('module')
            ->where('id_etudiant', $etudiant->id_etudiant)
            ->where('annee_universitaire', $demande->annee_universitaire)
            ->orderBy('id_module')
            ->orderBy('id_note_module')
            ->get()
            ->filter(fn ($n) => ! $demande->semestre || $n->module->semestre == $demande->semestre)
            ->values();

        return [
            'cin' => $etudiant->cin,
            'num_apogee' => $etudiant->num_apogee,
            'annee_universitaire' => $demande->annee_universitaire,
            'semestre' => $demande->semestre,
            'niveau' => $notes->first()?->module->niveau ?? $demande->diplome_niveau,
            'filiere' => $notes->first()?->module->filiere,
            'notes' => $notes->map(fn ($n) => [
                'code' => $n->module->code,
                'intitule' => $n->module->intitule,
                'note' => (string) $n->note,
                'session' => $n->session,
            ])->all(),
        ];
    }

    private function convention(Demande $demande): array
    {
        $convention = ConventionStage::find($demande->num_demande);

        $inscription = Inscription::where('id_etudiant', $demande->id_etudiant)
            ->orderByDesc('annee_universitaire')
            ->orderBy('id_inscription')
            ->first();

        return [
            'niveau' => $inscription?->diplome_niveau,
            'entreprise_nom' => $convention?->entreprise_nom,
            'entreprise_adresse' => $convention?->entreprise_adresse,
            'tuteur_nom' => $convention?->tuteur_nom,
            'tuteur_fonction' => $convention?->tuteur_fonction,
            'tuteur_email' => $convention?->tuteur_email,
            'sujet_stage' => $convention?->sujet_stage,
            'type_stage' => $convention?->type_stage,
            'type_stage_autre' => $convention?->type_stage_autre,
            'date_debut' => $convention?->date_debut?->format('Y-m-d'),
            'date_fin' => $convention?->date_fin?->format('Y-m-d'),
            'encadrant_pedagogique' => $convention?->encadrant_pedagogique,
        ];
    }
}
