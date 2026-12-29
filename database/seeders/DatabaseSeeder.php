<?php

namespace Database\Seeders;

use App\Models\Administrateur;
use App\Models\ConventionStage;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Module;
use App\Models\NoteModule;
use App\Models\NoteSemestre;
use App\Models\Reclamation;
use App\Services\CorrectionDocumentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ModuleSeeder::class);

        $adminScolarite = Administrateur::create([
            'login' => 'admin_scolarite',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Benali',
            'prenom' => 'Karim',
            'service' => 'scolarite',
        ]);

        Administrateur::create([
            'login' => 'admin_stage',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Alaoui',
            'prenom' => 'Nadia',
            'service' => 'stage',
        ]);

        Administrateur::create([
            'login' => 'super_admin',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => 'Super',
            'service' => 'super_admin',
        ]);

        // Employés de test pour la page "Employés" du Super admin (mot de passe : admin123)
        $employes = [
            ['nkabbaj', 'Kabbaj', 'Nadia', 'nadia.kabbaj@ensa.test.ma', 'scolarite', true],
            ['ramrani', 'Amrani', 'Rachid', 'rachid.amrani@ensa.test.ma', 'stage', true],
            ['sbouzid', 'Bouzid', 'Sara', 'sara.bouzid@ensa.test.ma', 'scolarite', true],
            ['otahiri', 'Tahiri', 'Omar', 'omar.tahiri@ensa.test.ma', 'stage', false],
            ['hfassi', 'Fassi', 'Hind', 'hind.fassi@ensa.test.ma', 'scolarite', false],
            ['ybenjelloun', 'Benjelloun', 'Youssef', 'youssef.benjelloun@ensa.test.ma', 'stage', true],
        ];

        foreach ($employes as [$login, $nom, $prenom, $email, $service, $actif]) {
            Administrateur::create([
                'login' => $login,
                'mot_de_passe' => Hash::make('admin123'),
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'service' => $service,
                'actif' => $actif,
            ]);
        }

        $e1 = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara.amrani@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        $e2 = Etudiant::create([
            'nom' => 'Idrissi',
            'prenom' => 'Youssef',
            'email' => 'youssef.idrissi@etu.test.ma',
            'num_apogee' => '20250002',
            'cin' => 'L100002',
        ]);

        $e3 = Etudiant::create([
            'nom' => 'Tazi',
            'prenom' => 'Imane',
            'email' => 'imane.tazi@etu.test.ma',
            'num_apogee' => '20250003',
            'cin' => 'L100003',
        ]);

        $e4 = Etudiant::create([
            'nom' => 'Bennani',
            'prenom' => 'Omar',
            'email' => 'omar.bennani@etu.test.ma',
            'num_apogee' => '20250004',
            'cin' => 'L100004',
        ]);

        Inscription::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => 'GI1', 'resultat' => 'admis']);
        Inscription::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2026-2027', 'diplome_niveau' => 'GI2', 'resultat' => 'en_cours']);
        Inscription::create(['id_etudiant' => $e2->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => 'GC1', 'resultat' => 'non_admis']);
        Inscription::create(['id_etudiant' => $e2->id_etudiant, 'annee_universitaire' => '2026-2027', 'diplome_niveau' => 'GC1', 'resultat' => 'en_cours']);
        Inscription::create(['id_etudiant' => $e3->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => 'GSTR2', 'resultat' => 'admis']);
        Inscription::create(['id_etudiant' => $e3->id_etudiant, 'annee_universitaire' => '2026-2027', 'diplome_niveau' => 'GSTR3', 'resultat' => 'en_cours']);

        $this->ajouterNotes($e1, '2025-2026', 'GI1', 'S5', [14.50, 13.25, 12.75, 15.00, 16.25, 14.00, 17.50]);
        $this->ajouterNotes($e1, '2025-2026', 'GI1', 'S6', [13.00, 14.75, 16.00, 15.25, 17.00, 13.50]);
        $this->ajouterNotes($e2, '2025-2026', 'GC1', 'S5', [12.50, 9.75, 11.00, 13.25, 8.50, 14.00, 15.00]);
        $this->ajouterNotes($e2, '2025-2026', 'GC1', 'S6', [10.25, 12.00, 13.50, 9.00, 11.75, 14.50]);
        $this->ajouterNotes($e3, '2025-2026', 'GSTR2', 'S7', [13.75, 12.50, 14.25, 15.50, 13.00, 12.25, 16.00, 15.75, 14.50]);
        $this->ajouterNotes($e3, '2025-2026', 'GSTR2', 'S8', [14.00, 13.25, 15.00, 12.75, 16.50, 14.25]);

        $demandeEnRetard = Demande::create([
            'id_etudiant' => $e1->id_etudiant,
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays(10),
        ]);

        Demande::create([
            'id_etudiant' => $e1->id_etudiant,
            'type_document' => 'releve_notes',
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S5',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays(2),
        ]);

        $demandeRefusee = Demande::create([
            'id_etudiant' => $e2->id_etudiant,
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GC1',
            'statut' => 'refusee',
            'raison_refus' => 'Résultat non admis pour l\'année 2025-2026.',
            'date_demande' => now()->subDays(6),
            'date_traitement' => now()->subDays(4),
            'id_admin' => $adminScolarite->id_admin,
        ]);

        $demandeAcceptee = Demande::create([
            'id_etudiant' => $e3->id_etudiant,
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GSTR2',
            'statut' => 'acceptee',
            'date_demande' => now()->subDays(5),
            'date_traitement' => now()->subDays(3),
            'id_admin' => $adminScolarite->id_admin,
        ]);

        Demande::create([
            'id_etudiant' => $e3->id_etudiant,
            'type_document' => 'releve_notes',
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S7',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays(1),
        ]);

        $demandeStage = Demande::create([
            'id_etudiant' => $e3->id_etudiant,
            'type_document' => 'convention_stage',
            'annee_universitaire' => '2026-2027',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays(3),
        ]);

        ConventionStage::create([
            'num_demande' => $demandeStage->num_demande,
            'entreprise_nom' => 'Tech Maroc',
            'entreprise_adresse' => 'Avenue Mohammed V, Tétouan',
            'tuteur_nom' => 'Rachid Fassi',
            'tuteur_fonction' => 'Chef de projet',
            'tuteur_email' => 'rachid.fassi@techmaroc.ma',
            'sujet_stage' => 'Développement d\'une application web de gestion',
            'type_stage' => 'PFA',
            'date_debut' => '2027-07-01',
            'date_fin' => '2027-08-31',
            'encadrant_pedagogique' => 'Pr. Zineb Besri',
        ]);

        Reclamation::create([
            'id_etudiant' => $e1->id_etudiant,
            'num_demande' => $demandeEnRetard->num_demande,
            'motif' => 'retard',
            'statut' => 'en_attente_traitement',
            'date_depot' => now()->subDays(1),
        ]);

        Reclamation::create([
            'id_etudiant' => $e2->id_etudiant,
            'num_demande' => $demandeRefusee->num_demande,
            'motif' => 'refus',
            'description' => 'Je pense avoir validé mon année.',
            'statut' => 'en_attente_traitement',
            'date_depot' => now()->subDays(2),
        ]);

        $this->ajouterExemplesErreur($e1, $demandeAcceptee, $adminScolarite);
    }

    private function ajouterExemplesErreur(Etudiant $sara, Demande $attestation, Administrateur $admin): void
    {
        $correction = app(CorrectionDocumentService::class);

        $correction->enregistrer($attestation, true);

        $releve = Demande::create([
            'id_etudiant' => $sara->id_etudiant,
            'type_document' => 'releve_notes',
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S6',
            'statut' => 'acceptee',
            'date_demande' => now()->subDays(6),
            'date_traitement' => now()->subDays(4),
            'id_admin' => $admin->id_admin,
        ]);

        $note = NoteModule::where('id_etudiant', $sara->id_etudiant)
            ->whereHas('module', fn ($q) => $q->where('semestre', 'S6'))
            ->orderBy('id_module')
            ->firstOrFail();

        $note->update(['note' => 12]);
        $correction->enregistrer($releve, true);
        $note->update(['note' => 18]);

        NoteSemestre::where('id_etudiant', $sara->id_etudiant)
            ->where('semestre', 'S6')
            ->update(['moyenne' => round(NoteModule::where('id_etudiant', $sara->id_etudiant)
                ->whereHas('module', fn ($q) => $q->where('semestre', 'S6'))
                ->avg('note'), 2)]);

        Reclamation::create([
            'id_etudiant' => $sara->id_etudiant,
            'num_demande' => $releve->num_demande,
            'motif' => 'erreur',
            'description' => 'Ma note du premier module est 18 et non 12.',
            'statut' => 'en_attente_traitement',
            'date_depot' => now(),
        ]);

        Reclamation::create([
            'id_etudiant' => $attestation->id_etudiant,
            'num_demande' => $attestation->num_demande,
            'motif' => 'erreur',
            'description' => 'Je pense que mon niveau est mal écrit.',
            'statut' => 'en_attente_traitement',
            'date_depot' => now(),
        ]);
    }

    private function ajouterNotes(Etudiant $etudiant, string $annee, string $niveau, string $semestre, array $notes): void
    {
        $modules = Module::where('niveau', $niveau)
            ->where('semestre', $semestre)
            ->orderBy('id_module')
            ->get();

        foreach ($modules as $index => $module) {
            NoteModule::create([
                'id_etudiant' => $etudiant->id_etudiant,
                'id_module' => $module->id_module,
                'annee_universitaire' => $annee,
                'note' => $notes[$index],
                'session' => 'normale',
            ]);
        }

        NoteSemestre::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'annee_universitaire' => $annee,
            'semestre' => $semestre,
            'moyenne' => round(array_sum($notes) / count($notes), 2),
            'valide' => min($notes) >= 12,
        ]);
    }
}