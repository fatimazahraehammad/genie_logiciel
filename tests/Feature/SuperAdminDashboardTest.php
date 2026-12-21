<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function compte(string $login, string $service, bool $actif = true): Administrateur
    {
        return Administrateur::create([
            'login' => $login,
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => strtoupper($login),
            'prenom' => 'Test',
            'service' => $service,
            'actif' => $actif,
        ]);
    }
    private function superAdmin(): Administrateur
    {
        // le compte est créé une seule fois, puis réutilisé
        return Administrateur::where('login', 'super_test')->first()
            ?? $this->compte('super_test', 'super_admin');
    }

    private function dashboard()
    {
        return $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.superadmin.dashboard'));
    }

    private function etudiant(): Etudiant
    {
        return Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara.amrani@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);
    }

    private function demande(Etudiant $etudiant, string $type, string $statut, $date = null): Demande
    {
        return Demande::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'type_document' => $type,
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'CP2',
            'statut' => $statut,
            'date_demande' => $date ?? now(),
        ]);
    }

    // ---------- Accès ----------

    public function test_le_super_admin_accede_au_dashboard(): void
    {
        $this->dashboard()
            ->assertOk()
            ->assertSee('Bonjour, Super Admin')
            ->assertSee('Aperçu global')
            ->assertSee('Lecture seule');
    }

    public function test_un_employe_n_accede_pas_au_dashboard_du_super_admin(): void
    {
        $this->actingAs($this->compte('nadia', 'scolarite'), 'admin')
            ->get(route('admin.superadmin.dashboard'))
            ->assertForbidden();

        $this->actingAs($this->compte('rachid', 'stage'), 'admin')
            ->get(route('admin.superadmin.dashboard'))
            ->assertForbidden();
    }

    public function test_un_visiteur_non_connecte_est_renvoye_vers_la_connexion(): void
    {
        $this->get(route('admin.superadmin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_le_super_admin_deja_connecte_est_renvoye_sur_son_dashboard_depuis_la_connexion(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.superadmin.dashboard'));
    }

    // ---------- Chiffres sur les employés ----------

    public function test_les_chiffres_des_employes(): void
    {
        $this->compte('nadia', 'scolarite');
        $this->compte('sara', 'scolarite');
        $this->compte('imane', 'scolarite', false);
        $this->compte('rachid', 'stage');
        $this->compte('omar', 'stage', false);

        $reponse = $this->dashboard();

        $reponse->assertViewHas('totalEmployes', 5);       // le Super admin n'est pas compté
        $reponse->assertViewHas('employesActifs', 3);
        $reponse->assertViewHas('employesDesactives', 2);
        $reponse->assertViewHas('parService', function (array $parService) {
            return $parService['scolarite']['total'] === 3
                && $parService['scolarite']['actifs'] === 2
                && $parService['stage']['total'] === 2
                && $parService['stage']['actifs'] === 1;
        });
    }

    // ---------- Alerte ----------

    public function test_alerte_si_un_service_n_a_aucun_employe_actif(): void
    {
        $this->compte('nadia', 'scolarite');
        $this->compte('omar', 'stage', false);

        $this->dashboard()
            ->assertViewHas('servicesSansEmploye', ['Stage'])
            ->assertSee("Le service")
            ->assertSee("n'a aucun employé actif", false);    }

    public function test_alerte_si_un_service_n_a_aucun_employe(): void
    {
        $this->compte('nadia', 'scolarite');

        $this->dashboard()->assertViewHas('servicesSansEmploye', ['Stage']);
    }

    public function test_pas_d_alerte_si_chaque_service_a_un_employe_actif(): void
    {
        $this->compte('nadia', 'scolarite');
        $this->compte('rachid', 'stage');

        $this->dashboard()
            ->assertViewHas('servicesSansEmploye', [])
            ->assertDontSee("n'a aucun employé actif", false);    }

    // ---------- Aperçu global ----------

    public function test_apercu_global_des_demandes_et_des_reclamations(): void
    {
        $etudiant = $this->etudiant();

        $this->demande($etudiant, 'attestation_scolarite', 'en_attente');
        $this->demande($etudiant, 'releve_notes', 'en_attente');
        $this->demande($etudiant, 'convention_stage', 'acceptee');
        $this->demande($etudiant, 'attestation_reussite', 'refusee');

        $demande = $this->demande($etudiant, 'releve_notes', 'acceptee');

        Reclamation::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => 'retard',
            'statut' => 'en_attente_traitement',
            'date_depot' => now(),
        ]);
        Reclamation::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => 'erreur',
            'statut' => 'traitee',
            'date_depot' => now(),
        ]);

        $this->dashboard()
            ->assertViewHas('enAttente', 2)
            ->assertViewHas('acceptees', 2)
            ->assertViewHas('refusees', 1)
            ->assertViewHas('reclamationsEnAttente', 1);
    }

    // ---------- Graphiques ----------

    public function test_demandes_par_service(): void
    {
        $etudiant = $this->etudiant();

        $this->demande($etudiant, 'attestation_scolarite', 'en_attente');
        $this->demande($etudiant, 'releve_notes', 'acceptee');
        $this->demande($etudiant, 'convention_stage', 'en_attente');

        $this->dashboard()->assertViewHas('demandesParService', ['Scolarité' => 2, 'Stage' => 1]);
    }

    public function test_demandes_par_mois_sur_les_six_derniers_mois(): void
    {
        $etudiant = $this->etudiant();

        $this->demande($etudiant, 'releve_notes', 'en_attente', now());
        $this->demande($etudiant, 'releve_notes', 'en_attente', now());
        $this->demande($etudiant, 'releve_notes', 'en_attente', now()->subMonths(2));
        $this->demande($etudiant, 'releve_notes', 'en_attente', now()->subMonths(8)); // trop ancienne

        $this->dashboard()->assertViewHas('demandesParMois', function (array $mois) {
            return count($mois) === 6
                && array_sum($mois) === 3
                && array_values($mois)[5] === 2   // mois en cours
                && array_values($mois)[3] === 1;  // il y a 2 mois
        });
    }

    // ---------- Listes courtes ----------

    public function test_les_cinq_derniers_employes_les_plus_recents_d_abord(): void
    {
        foreach (['a', 'b', 'c', 'd', 'e', 'f', 'g'] as $i => $login) {
            $this->compte($login, 'scolarite');
        }

        $this->dashboard()->assertViewHas('derniersEmployes', function ($liste) {
            return $liste->count() === 5
                && $liste->first()->login === 'g'
                && $liste->last()->login === 'c';
        });
    }

    public function test_un_employe_modifie_remonte_en_tete_de_liste(): void
    {
        $ancien = $this->compte('ancien', 'stage');
        $this->compte('recent', 'stage');

        // l'ancien compte est modifié plus tard
        $this->travel(1)->hours();
        $ancien->update(['nom' => 'MODIFIE']);

        $this->dashboard()->assertViewHas('derniersEmployes', function ($liste) {
            return $liste->first()->login === 'ancien';
        });
    }

    public function test_la_liste_des_desactives_et_la_reactivation_depuis_le_dashboard(): void
    {
        $this->compte('nadia', 'scolarite');
        $omar = $this->compte('omar', 'stage', false);

        $this->dashboard()
            ->assertViewHas('employesDesactivesListe', fn ($liste) => $liste->count() === 1 && $liste->first()->login === 'omar')
            ->assertSee('Réactiver');

        // le bouton « Réactiver » du dashboard ramène sur le dashboard
        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.employes.statut', $omar->id_admin), ['retour' => 'dashboard'])
            ->assertRedirect(route('admin.superadmin.dashboard'))
            ->assertSessionHas('succes');

        $this->assertTrue($omar->fresh()->actif);
    }

    public function test_le_super_admin_n_apparait_pas_dans_les_listes(): void
    {
        $this->dashboard()
            ->assertViewHas('derniersEmployes', fn ($liste) => $liste->isEmpty())
            ->assertViewHas('employesDesactivesListe', fn ($liste) => $liste->isEmpty())
            ->assertSee('Aucun employé pour le moment.');
    }
}