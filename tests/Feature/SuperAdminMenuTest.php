<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminMenuTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $service): Administrateur
    {
        return Administrateur::create([
            'login' => 'admin_' . $service,
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => ucfirst($service),
            'service' => $service,
        ]);
    }
    public function test_le_super_admin_voit_seulement_les_menus_dashboard_et_employes(): void
    {
        $reponse = $this->actingAs($this->admin('super_admin'), 'admin')
            ->get(route('admin.employes'));

        $reponse->assertOk();
        $reponse->assertSee('href="' . route('admin.superadmin.dashboard') . '"', false);
        $reponse->assertSee('href="' . route('admin.employes') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.dashboard') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.demandes') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.historique') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.reclamations') . '"', false);
    }

    public function test_le_bandeau_du_super_admin(): void
    {
        $reponse = $this->actingAs($this->admin('super_admin'), 'admin')
            ->get(route('admin.employes'));

        $reponse->assertSee('Bonjour, Super Admin');
        $reponse->assertSee('Vous ajoutez et gérez les employés des services Scolarité et Stage.');
        $reponse->assertSee('Super administrateur');
        $reponse->assertSee('Se déconnecter');
        $reponse->assertDontSee('Bonjour, Admin Scolarité');
        $reponse->assertDontSee('Bonjour, Admin Stage');
    }

    public function test_le_menu_scolarite_n_a_pas_l_entree_employes(): void
    {
        $reponse = $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.dashboard'));

        $reponse->assertOk();
        $reponse->assertSee('href="' . route('admin.dashboard') . '"', false);
        $reponse->assertSee('href="' . route('admin.demandes') . '"', false);
        $reponse->assertSee('href="' . route('admin.historique') . '"', false);
        $reponse->assertSee('href="' . route('admin.reclamations') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.employes') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.superadmin.dashboard') . '"', false);
        $reponse->assertSee('Bonjour, Admin Scolarité');
        $reponse->assertDontSee('Bonjour, Super Admin');
    }

    public function test_le_menu_stage_n_a_pas_l_entree_employes(): void
    {
        $reponse = $this->actingAs($this->admin('stage'), 'admin')
            ->get(route('admin.dashboard'));

        $reponse->assertOk();
        $reponse->assertSee('href="' . route('admin.demandes') . '"', false);
        $reponse->assertDontSee('href="' . route('admin.employes') . '"', false);
        $reponse->assertSee('Bonjour, Admin Stage');
        $reponse->assertSee('Service de stage');
    }
}
