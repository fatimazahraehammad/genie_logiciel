<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReclamationAdminTest extends TestCase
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

    private function reclamation(string $motif, string $typeDocument, int $joursDepuisDemande): Reclamation
    {
        $etudiant = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara.amrani@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        $demande = Demande::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'type_document' => $typeDocument,
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'CP2',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays($joursDepuisDemande),
        ]);

        return Reclamation::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => $motif,
            'statut' => 'en_attente_traitement',
            'date_depot' => now(),
        ]);
    }

    public function test_retard_justifie_apres_7_jours(): void
    {
        $this->reclamation('retard', 'attestation_scolarite', 8);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get('/admin/reclamations')
            ->assertOk()
            ->assertSee('Réclamation justifiée');
    }

    public function test_retard_non_justifie_avant_7_jours(): void
    {
        $this->reclamation('retard', 'attestation_scolarite', 2);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get('/admin/reclamations')
            ->assertOk()
            ->assertSee('non justifiée')
            ->assertDontSee('Réclamation justifiée');
    }

    public function test_un_admin_ne_voit_pas_les_reclamations_de_lautre_service(): void
    {
        $this->reclamation('retard', 'attestation_scolarite', 8);

        $this->actingAs($this->admin('stage'), 'admin')
            ->get('/admin/reclamations')
            ->assertOk()
            ->assertDontSee('Amrani');

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get('/admin/reclamations')
            ->assertOk()
            ->assertSee('Amrani');
    }
}