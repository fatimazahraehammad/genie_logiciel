<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeStatutTest extends TestCase
{
    use RefreshDatabase;

    private function creerCompte(string $login, string $service, bool $actif = true): Administrateur
    {
        return Administrateur::create([
            'login' => $login,
            'mot_de_passe' => 'secret123',
            'nom' => strtoupper($login),
            'prenom' => 'Test',
            'service' => $service,
            'actif' => $actif,
        ]);
    }

    private function superAdmin(): Administrateur
    {
        return $this->creerCompte('super_test', 'super_admin');
    }

    public function test_desactivation_d_un_employe(): void
    {
        $employe = $this->creerCompte('nadia', 'scolarite');

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.employes.statut', $employe->id_admin))
            ->assertRedirect(route('admin.employes'))
            ->assertSessionHas('succes');

        $this->assertFalse($employe->fresh()->actif);
    }

    public function test_le_compte_reste_dans_la_base_apres_desactivation(): void
    {
        $employe = $this->creerCompte('nadia', 'scolarite');

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.employes.statut', $employe->id_admin));

        $this->assertDatabaseHas('administrateur', ['login' => 'nadia']);
    }

    public function test_reactivation_d_un_employe(): void
    {
        $employe = $this->creerCompte('omar', 'stage', false);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.employes.statut', $employe->id_admin))
            ->assertRedirect(route('admin.employes'))
            ->assertSessionHas('succes');

        $this->assertTrue($employe->fresh()->actif);
    }

    public function test_le_super_admin_ne_peut_pas_etre_desactive(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super, 'admin')
            ->patch(route('admin.employes.statut', $super->id_admin))
            ->assertSessionHas('erreur');

        $this->assertTrue($super->fresh()->actif);
    }

    public function test_la_fenetre_de_confirmation_est_dans_la_page(): void
    {
        $this->creerCompte('nadia', 'scolarite');

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.employes'))
            ->assertOk()
            ->assertSee('emp-modal')
            ->assertSee('Désactiver cet employé ?');
    }
}