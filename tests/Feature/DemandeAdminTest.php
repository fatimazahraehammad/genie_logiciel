<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemandeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
    }

    private function adminScolarite(): Administrateur
    {
        return Administrateur::where('service', 'scolarite')->firstOrFail();
    }

    private function adminStage(): Administrateur
    {
        return Administrateur::where('service', 'stage')->firstOrFail();
    }

    /** Liste des demandes affichées sur la page, pour un admin et un onglet. */
    private function listeAffichee(Administrateur $admin, string $type)
    {
        $reponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.demandes', ['type' => $type]));

        $reponse->assertOk();

        return $reponse->viewData('demandes');
    }

    public function test_refus_sans_raison_impossible(): void
    {
        $demande = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.refuser', $demande), ['raison_refus' => ''])
            ->assertSessionHas('adm_ko');

        $this->assertSame('en_attente', $demande->fresh()->statut);
        Mail::assertNothingOutgoing();
    }

    public function test_demande_traitee_non_modifiable(): void
    {
        $demande = Demande::duService('scolarite')->where('statut', 'acceptee')->firstOrFail();

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.refuser', $demande), ['raison_refus' => 'Trop tard'])
            ->assertSessionHas('adm_ko');

        $this->assertSame('acceptee', $demande->fresh()->statut);
        Mail::assertNothingOutgoing();
    }

    public function test_la_liste_ne_contient_que_des_demandes_en_attente(): void
    {
        $admin = $this->adminScolarite();

        foreach (['attestation_scolarite', 'attestation_reussite', 'releve_notes'] as $type) {
            foreach ($this->listeAffichee($admin, $type) as $demande) {
                $this->assertSame('en_attente', $demande->statut);
                $this->assertSame($type, $demande->type_document);
            }
        }
    }

    public function test_une_demande_en_attente_est_dans_la_liste_et_une_demande_acceptee_ou_refusee_n_y_est_pas(): void
    {
        $admin = $this->adminScolarite();

        $enAttente = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();
        $ids = $this->listeAffichee($admin, $enAttente->type_document)->pluck('num_demande');
        $this->assertTrue($ids->contains($enAttente->num_demande));

        foreach (['acceptee', 'refusee'] as $statut) {
            foreach (Demande::duService('scolarite')->where('statut', $statut)->get() as $traitee) {
                $ids = $this->listeAffichee($admin, $traitee->type_document)->pluck('num_demande');
                $this->assertFalse($ids->contains($traitee->num_demande));
            }
        }
    }

    public function test_un_admin_ne_voit_que_les_demandes_de_son_service(): void
    {
        $stage = $this->listeAffichee($this->adminStage(), 'convention_stage');
        foreach ($stage as $demande) {
            $this->assertSame('convention_stage', $demande->type_document);
        }

        $scolarite = $this->listeAffichee($this->adminScolarite(), 'convention_stage');
        foreach ($scolarite as $demande) {
            $this->assertNotSame('convention_stage', $demande->type_document);
        }
    }

    public function test_valider_retire_la_demande_de_la_liste_et_garde_son_statut_en_base(): void
    {
        $admin = $this->adminScolarite();
        $demande = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.demandes.valider', $demande))
            ->assertRedirect(route('admin.demandes', ['type' => $demande->type_document]));

        $this->assertSame('acceptee', $demande->fresh()->statut);

        $ids = $this->listeAffichee($admin, $demande->type_document)->pluck('num_demande');
        $this->assertFalse($ids->contains($demande->num_demande));
    }

    public function test_refuser_retire_la_demande_de_la_liste_et_garde_son_statut_en_base(): void
    {
        $admin = $this->adminScolarite();
        $demande = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.demandes.refuser', $demande), ['raison_refus' => 'Dossier incomplet'])
            ->assertRedirect(route('admin.demandes', ['type' => $demande->type_document]));

        $this->assertSame('refusee', $demande->fresh()->statut);

        $ids = $this->listeAffichee($admin, $demande->type_document)->pluck('num_demande');
        $this->assertFalse($ids->contains($demande->num_demande));
    }

    public function test_la_colonne_demande_le_contient_la_bonne_date(): void
    {
        $demande = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();

        $this->actingAs($this->adminScolarite(), 'admin')
            ->get(route('admin.demandes', ['type' => $demande->type_document]))
            ->assertOk()
            ->assertSee('<th>Demandé le</th>', false)
            ->assertSee('<td class="dm-date">' . $demande->date_demande->format('d/m/Y') . '</td>', false);
    }

    public function test_message_quand_il_n_y_a_plus_de_demande_en_attente(): void
    {
        $type = 'attestation_scolarite';

        Demande::duService('scolarite')
            ->where('type_document', $type)
            ->where('statut', 'en_attente')
            ->update(['statut' => 'acceptee']);

        $this->actingAs($this->adminScolarite(), 'admin')
            ->get(route('admin.demandes', ['type' => $type]))
            ->assertOk()
            ->assertSee('Aucune demande en attente');
    }

    public function test_un_admin_stage_ne_peut_pas_valider_une_demande_de_scolarite(): void
    {
        $demande = Demande::duService('scolarite')->where('statut', 'en_attente')->firstOrFail();

        $this->actingAs($this->adminStage(), 'admin')
            ->post(route('admin.demandes.valider', $demande))
            ->assertForbidden();

        $this->assertSame('en_attente', $demande->fresh()->statut);
    }
}