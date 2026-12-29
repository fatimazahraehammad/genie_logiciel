<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoriqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(string $service): Administrateur
    {
        return Administrateur::where('service', $service)->firstOrFail();
    }

    private function demandeAcceptee(): Demande
    {
        return Demande::duService('scolarite')->where('statut', 'acceptee')->firstOrFail();
    }

    public function test_l_historique_affiche_le_bouton_apercu(): void
    {
        $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.historique'))
            ->assertOk()
            ->assertSee(route('admin.historique.apercu', $this->demandeAcceptee()));
    }

    public function test_l_apercu_ouvre_le_pdf_dans_le_navigateur(): void
    {
        $reponse = $this->actingAs($this->admin('scolarite'), 'admin')
            ->get(route('admin.historique.apercu', $this->demandeAcceptee()));

        $reponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline', $reponse->headers->get('Content-Disposition'));
    }

    public function test_apercu_interdit_pour_un_autre_service(): void
    {
        $this->actingAs($this->admin('stage'), 'admin')
            ->get(route('admin.historique.apercu', $this->demandeAcceptee()))
            ->assertForbidden();
    }

        public function test_renvoyer_une_demande_acceptee(): void
    {
        // Pendant les tests, MailService n'envoie rien : on attend le message d'erreur
        $this->actingAs($this->admin('scolarite'), 'admin')
            ->post(route('admin.historique.renvoyer', $this->demandeAcceptee()))
            ->assertSessionHas('erreur');
    }

    public function test_renvoyer_interdit_si_refusee(): void
    {
        $demande = Demande::duService('scolarite')->where('statut', 'refusee')->firstOrFail();

        $this->actingAs($this->admin('scolarite'), 'admin')
            ->post(route('admin.historique.renvoyer', $demande))
            ->assertForbidden();
    }

    public function test_renvoyer_interdit_pour_un_autre_service(): void
    {
        $this->actingAs($this->admin('stage'), 'admin')
            ->post(route('admin.historique.renvoyer', $this->demandeAcceptee()))
            ->assertForbidden();
    }

        public function test_dashboard_des_deux_admins(): void
    {
        foreach (['scolarite', 'stage'] as $service) {
            $this->actingAs($this->admin($service), 'admin')
                ->get('/admin/dashboard')
                ->assertOk()
                ->assertSee('En retard')
                ->assertSee('Réclamations à traiter');
        }
    }
}