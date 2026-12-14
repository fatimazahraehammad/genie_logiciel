<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeFormulaireTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): Administrateur
    {
        return Administrateur::create([
            'login' => 'super_test',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => 'Super',
            'service' => 'super_admin',
        ]);
    }

    private function creerEmploye(string $login, string $email): Administrateur
    {
        return Administrateur::create([
            'login' => $login,
            'mot_de_passe' => Hash::make('ancien123'),
            'nom' => 'Kabbaj',
            'prenom' => 'Nadia',
            'email' => $email,
            'service' => 'scolarite',
        ]);
    }

    private function donnees(array $changements = []): array
    {
        return array_merge([
            'nom' => 'Amrani',
            'prenom' => 'Rachid',
            'email' => 'ramrani@ensat.ac.ma',
            'login' => 'ramrani',
            'mot_de_passe' => 'secret123',
            'service' => 'stage',
        ], $changements);
    }

    public function test_ajout_reussi()
    {
        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees());

        $reponse->assertRedirect(route('admin.employes'));
        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('administrateur', [
            'login' => 'ramrani',
            'email' => 'ramrani@ensat.ac.ma',
            'service' => 'stage',
            'actif' => true,
        ]);
    }

    public function test_le_mot_de_passe_est_hache()
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees());

        $employe = Administrateur::where('login', 'ramrani')->first();

        $this->assertNotSame('secret123', $employe->mot_de_passe);
        $this->assertTrue(Hash::check('secret123', $employe->mot_de_passe));
    }

    public function test_login_en_double_refuse()
    {
        $this->creerEmploye('ramrani', 'autre@ensat.ac.ma');

        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees());

        $reponse->assertSessionHasErrors('login');
        $this->assertSame(1, Administrateur::where('login', 'ramrani')->count());
    }

    public function test_email_en_double_refuse()
    {
        $this->creerEmploye('nkabbaj', 'ramrani@ensat.ac.ma');

        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees());

        $reponse->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('administrateur', ['login' => 'ramrani']);
    }

    public function test_champ_manquant_refuse()
    {
        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees(['nom' => '', 'mot_de_passe' => '']));

        $reponse->assertSessionHasErrors(['nom', 'mot_de_passe']);
        $this->assertDatabaseMissing('administrateur', ['login' => 'ramrani']);
    }

    public function test_service_super_admin_refuse()
    {
        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.employes.store'), $this->donnees(['service' => 'super_admin']));

        $reponse->assertSessionHasErrors('service');
        $this->assertDatabaseMissing('administrateur', ['login' => 'ramrani']);
    }

    public function test_modification_sans_nouveau_mot_de_passe_garde_l_ancien()
    {
        $employe = $this->creerEmploye('nkabbaj', 'nkabbaj@ensat.ac.ma');

        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.employes.update', $employe->id_admin), [
                'nom' => 'Kabbaj',
                'prenom' => 'Nadia',
                'email' => 'nkabbaj@ensat.ac.ma',
                'login' => 'nkabbaj',
                'mot_de_passe' => '',
                'service' => 'stage',
            ]);

        $reponse->assertRedirect(route('admin.employes'));
        $employe->refresh();
        $this->assertSame('stage', $employe->service);
        $this->assertTrue(Hash::check('ancien123', $employe->mot_de_passe));
    }

    public function test_modification_avec_nouveau_mot_de_passe()
    {
        $employe = $this->creerEmploye('nkabbaj', 'nkabbaj@ensat.ac.ma');

        $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.employes.update', $employe->id_admin), [
                'nom' => 'Kabbaj',
                'prenom' => 'Nadia',
                'email' => 'nkabbaj@ensat.ac.ma',
                'login' => 'nkabbaj',
                'mot_de_passe' => 'nouveau123',
                'service' => 'scolarite',
            ]);

        $employe->refresh();
        $this->assertTrue(Hash::check('nouveau123', $employe->mot_de_passe));
        $this->assertFalse(Hash::check('ancien123', $employe->mot_de_passe));
    }

    public function test_modification_peut_garder_son_propre_login_et_email()
    {
        $employe = $this->creerEmploye('nkabbaj', 'nkabbaj@ensat.ac.ma');

        $reponse = $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.employes.update', $employe->id_admin), [
                'nom' => 'Kabbaj',
                'prenom' => 'Nadia',
                'email' => 'nkabbaj@ensat.ac.ma',
                'login' => 'nkabbaj',
                'service' => 'scolarite',
            ]);

        $reponse->assertSessionHasNoErrors();
    }

    public function test_le_formulaire_s_affiche_en_ajout_et_en_modification()
    {
        $superAdmin = $this->superAdmin();
        $employe = $this->creerEmploye('nkabbaj', 'nkabbaj@ensat.ac.ma');

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.employes'))
            ->assertOk()
            ->assertSee('Ajouter un employé');

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.employes', ['modifier' => $employe->id_admin]))
            ->assertOk()
            ->assertSee('Enregistrer')
            ->assertSee('nkabbaj@ensat.ac.ma');
    }
}