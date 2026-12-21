<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminAccesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $service, bool $actif = true): Administrateur
    {
        return Administrateur::create([
            'login' => 'admin_' . $service,
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => ucfirst($service),
            'service' => $service,
            'actif' => $actif,
        ]);
    }

    private function connexion(string $login, string $service, string $motDePasse = 'admin123')
    {
        return $this->post(route('admin.login.submit'), [
            'login' => $login,
            'password' => $motDePasse,
            'service' => $service,
        ]);
    }

    // ---------- Connexion ----------

    public function test_le_super_admin_se_connecte_et_arrive_sur_son_dashboard(): void
    {
        $this->admin('super_admin');

        $reponse = $this->connexion('admin_super_admin', 'super_admin');

        $reponse->assertRedirect(route('admin.superadmin.dashboard'));
        $this->assertAuthenticated('admin');
    }

    public function test_un_employe_scolarite_arrive_sur_le_dashboard(): void
    {
        $this->admin('scolarite');

        $reponse = $this->connexion('admin_scolarite', 'scolarite');

        $reponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
    }

    public function test_connexion_refusee_si_le_service_ne_correspond_pas(): void
    {
        $this->admin('scolarite');

        $reponse = $this->connexion('admin_scolarite', 'super_admin');

        $reponse->assertSessionHas('erreur');
        $this->assertGuest('admin');
    }

    public function test_connexion_refusee_avec_un_mauvais_mot_de_passe(): void
    {
        $this->admin('super_admin');

        $this->connexion('admin_super_admin', 'super_admin', 'mauvais')
            ->assertSessionHas('erreur');

        $this->assertGuest('admin');
    }

    // ---------- Droits du Super admin ----------

    public function test_le_super_admin_accede_a_la_page_employes(): void
    {
        $this->actingAs($this->admin('super_admin'), 'admin')
            ->get(route('admin.employes'))
            ->assertOk();
    }

    public function test_le_super_admin_n_accede_pas_aux_autres_pages(): void
    {
        $this->actingAs($this->admin('super_admin'), 'admin');

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.demandes'))->assertForbidden();
        $this->get(route('admin.historique'))->assertForbidden();
        $this->get(route('admin.reclamations'))->assertForbidden();
    }

    public function test_un_employe_scolarite_n_accede_pas_a_la_page_employes(): void
    {
        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.employes'))
            ->assertForbidden();
    }

    public function test_un_employe_stage_n_accede_pas_a_la_page_employes(): void
    {
        $this->actingAs($this->admin('stage'), 'admin')
            ->get(route('admin.employes'))
            ->assertForbidden();
    }

    public function test_un_visiteur_non_connecte_est_renvoye_vers_la_connexion(): void
    {
        $this->get(route('admin.employes'))
            ->assertRedirect(route('admin.login'));
    }

    // ---------- Employé désactivé ----------

    public function test_un_employe_desactive_ne_peut_pas_se_connecter(): void
    {
        $this->admin('stage', false);

        $reponse = $this->connexion('admin_stage', 'stage');

        $reponse->assertSessionHas('erreur', 'Ce compte est désactivé. Contactez le Super admin.');
        $this->assertGuest('admin');
    }

    public function test_un_compte_desactive_n_est_pas_revele_avec_un_mauvais_mot_de_passe(): void
    {
        $this->admin('stage', false);

        $reponse = $this->connexion('admin_stage', 'stage', 'mauvais');

        $reponse->assertSessionHas('erreur', 'Login, mot de passe ou service incorrect.');
        $this->assertGuest('admin');
    }

    public function test_un_employe_desactive_deja_connecte_est_deconnecte(): void
    {
        $employe = $this->admin('scolarite', false);

        $reponse = $this->actingAs($employe, 'admin')
            ->get(route('admin.dashboard'));

        $reponse->assertRedirect(route('admin.login'));
        $reponse->assertSessionHas('erreur');
        $this->assertGuest('admin');
    }
}