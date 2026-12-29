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

    public function test_retard_justifie_affiche_apercu_valider_refuser(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get('/admin/reclamations')
            ->assertOk()
            ->assertSee(route('admin.reclamations.apercu', $reclamation->num_reclamation))
            ->assertSee(route('admin.reclamations.valider', $reclamation->num_reclamation))
            ->assertSee(route('admin.reclamations.refuser', $reclamation->num_reclamation))
            ->assertDontSee('Réclamation irrecevable')
            ->assertDontSee('Joindre le document corrigé');
    }

    public function test_apercu_affiche_le_pdf_dans_le_navigateur(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);

        $reponse = $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.reclamations.apercu', $reclamation->num_reclamation))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('inline', $reponse->headers->get('Content-Disposition'));
    }

    public function test_une_demande_deja_traitee_n_est_pas_modifiee(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);
        $reclamation->demande->update(['statut' => 'refusee', 'raison_refus' => 'Déjà refusée']);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->post(route('admin.reclamations.valider', $reclamation->num_reclamation))
            ->assertSessionHas('erreur');

        $this->assertSame('refusee', $reclamation->demande->fresh()->statut);
        $this->assertSame('en_attente_traitement', $reclamation->fresh()->statut);
    }

    public function test_refuser_exige_une_raison(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->post(route('admin.reclamations.refuser', $reclamation->num_reclamation), ['raison_refus' => ''])
            ->assertSessionHasErrors('raison_refus');

        $this->assertSame('en_attente', $reclamation->demande->fresh()->statut);
    }

    public function test_un_retard_justifie_ne_peut_pas_etre_irrecevable_ni_recevoir_une_simple_reponse(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);
        $admin = $this->admin('scolarite');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.reclamations.irrecevable', $reclamation->num_reclamation), ['raison' => 'Test'])
            ->assertSessionHas('erreur');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.reclamations.repondre', $reclamation->num_reclamation), ['reponse' => 'Test'])
            ->assertSessionHas('erreur');

        $this->assertSame('en_attente_traitement', $reclamation->fresh()->statut);
    }

    public function test_irrecevable_exige_une_raison(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 2);

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->post(route('admin.reclamations.irrecevable', $reclamation->num_reclamation), ['raison' => ''])
            ->assertSessionHasErrors('raison');

        $this->assertSame('en_attente_traitement', $reclamation->fresh()->statut);
    }

    public function test_l_autre_service_ne_peut_pas_valider(): void
    {
        $reclamation = $this->reclamation('retard', 'attestation_scolarite', 8);

        $this->actingAs($this->admin('stage'), 'admin')
            ->post(route('admin.reclamations.valider', $reclamation->num_reclamation))
            ->assertNotFound();

        $this->assertSame('en_attente', $reclamation->demande->fresh()->statut);
    }
}
