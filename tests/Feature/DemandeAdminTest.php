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
}