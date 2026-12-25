<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Etudiant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionEtudiantTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $service, bool $actif = true): Administrateur
    {
        return Administrateur::create([
            'login' => 'test_' . $service,
            'mot_de_passe' => Hash::make('secret123'),
            'nom' => 'Test',
            'prenom' => 'Admin',
            'service' => $service,
            'actif' => $actif,
        ]);
    }

    private function connexion(string $login, string $motDePasse = 'secret123')
    {
        return $this->post(route('admin.login.submit'), [
            'login' => $login,
            'password' => $motDePasse,
        ]);
    }

    public function test_les_trois_types_de_comptes_se_connectent_sans_service(): void
    {
        $pages = [
            'scolarite' => 'admin.dashboard',
            'stage' => 'admin.dashboard',
            'super_admin' => 'admin.superadmin.dashboard',
        ];

        foreach ($pages as $service => $page) {
            $this->admin($service);

            $this->connexion('test_' . $service)->assertRedirect(route($page));

            auth('admin')->logout();
        }
    }

    public function test_login_inconnu(): void
    {
        $this->connexion('inconnu')
            ->assertSessionHas('erreur', 'Login ou mot de passe incorrect.');

        $this->assertGuest('admin');
    }

    public function test_la_page_de_connexion_n_a_plus_de_choix_de_service(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSee('name="service"', false);
    }

    public function test_ouvrir_la_page_de_connexion_supprime_l_etudiant(): void
    {
        $this->withSession(['etudiant_id' => 1])
            ->get(route('admin.login'))
            ->assertSessionMissing('etudiant_id');
    }

    public function test_la_connexion_supprime_l_etudiant(): void
    {
        $this->admin('scolarite');

        $this->withSession(['etudiant_id' => 1]);

        $this->connexion('test_scolarite')->assertSessionMissing('etudiant_id');
    }

    public function test_l_employe_doit_s_identifier_de_nouveau_comme_etudiant(): void
    {
        $this->seed();
        $this->admin('scolarite');

        $this->withSession(['etudiant_id' => Etudiant::firstOrFail()->id_etudiant]);
        $this->connexion('test_scolarite');

        $this->get(route('etudiant.accueil'))
            ->assertRedirect(route('etudiant.identification'));
    }

    public function test_l_historique_ne_contient_aucune_demande_en_attente(): void
    {
        $this->seed();

        $reponse = $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.historique'));

        $reponse->assertOk()->assertSee('Demandé le');

        $demandes = $reponse->viewData('demandes');

        $this->assertNotEmpty($demandes->items());
        $this->assertFalse($demandes->contains('statut', 'en_attente'));
    }
}
