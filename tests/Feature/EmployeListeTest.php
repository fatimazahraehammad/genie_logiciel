<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests de la liste des employés (Sihame)
class EmployeListeTest extends TestCase
{
    use RefreshDatabase;

    // crée un compte dans la table administrateur
    private function creerCompte(string $login, string $service): Administrateur
    {
        return Administrateur::create([
            'login' => $login,
            'mot_de_passe' => 'secret123',
            'nom' => strtoupper($login),
            'prenom' => 'Test',
            'service' => $service,
        ]);
    }

    // ouvre la page Employés connectée comme Super admin
    private function ouvrirPage(array $filtre = [])
    {
        $superAdmin = $this->creerCompte('super_test', 'super_admin');

        return $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.employes', $filtre));
    }

    public function test_la_liste_ne_montre_pas_le_compte_super_admin()
    {
        $this->creerCompte('nadia', 'scolarite');
        $this->creerCompte('rachid', 'stage');

        $reponse = $this->ouvrirPage();

        $reponse->assertOk();
        $employes = $reponse->viewData('employes');
        $this->assertCount(2, $employes);
        $this->assertFalse($employes->contains('service', 'super_admin'));
    }

    public function test_le_filtre_scolarite_garde_seulement_la_scolarite()
    {
        $this->creerCompte('nadia', 'scolarite');
        $this->creerCompte('sara', 'scolarite');
        $this->creerCompte('rachid', 'stage');

        $employes = $this->ouvrirPage(['service' => 'scolarite'])->viewData('employes');

        $this->assertCount(2, $employes);
        $this->assertTrue($employes->every(fn ($e) => $e->service === 'scolarite'));
    }

    public function test_le_filtre_stage_garde_seulement_le_stage()
    {
        $this->creerCompte('nadia', 'scolarite');
        $this->creerCompte('rachid', 'stage');

        $employes = $this->ouvrirPage(['service' => 'stage'])->viewData('employes');

        $this->assertCount(1, $employes);
        $this->assertSame('stage', $employes->first()->service);
    }

    public function test_un_filtre_inconnu_montre_tous_les_employes()
    {
        $this->creerCompte('nadia', 'scolarite');
        $this->creerCompte('rachid', 'stage');

        $employes = $this->ouvrirPage(['service' => 'nimportequoi'])->viewData('employes');

        $this->assertCount(2, $employes);
    }
}