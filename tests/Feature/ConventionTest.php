<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConventionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(MailService::class, function ($mock) {
            $mock->shouldReceive('envoyer')->andReturn(true);
        });
    }


    private function demander(string $niveau, string $type, int $mois, int $dansJours = 30)
    {
        $etudiant = Etudiant::create([
            'nom' => 'Test',
            'prenom' => 'Sara',
            'email' => 'sara@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        Inscription::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'annee_universitaire' => Demande::anneeUniversitaireCourante(),
            'diplome_niveau' => $niveau,
            'resultat' => 'en_cours',
        ]);

        $debut = today()->addDays($dansJours);
        $fin = $debut->copy()->addMonthsNoOverflow($mois)->subDay();

        return $this->withSession(['etudiant_id' => $etudiant->id_etudiant])
            ->post(route('etudiant.demande.store'), [
                'type_document' => 'convention_stage',
                'entreprise_nom' => 'Tech Maroc',
                'entreprise_adresse' => 'Tétouan',
                'tuteur_nom' => 'Rachid Fassi',
                'tuteur_fonction' => 'Chef de projet',
                'tuteur_email' => 'rachid@techmaroc.ma',
                'sujet_stage' => 'Application web',
                'type_stage' => $type,
                'date_debut' => $debut->toDateString(),
                'date_fin' => $fin->toDateString(),
                'encadrant_pedagogique' => 'Pr. Besri',
            ]);
    }

    private function assertRefusee($reponse): void
    {
        $reponse->assertSessionHas('erreur');
        $this->assertDatabaseCount('demande', 0);
    }

    public function test_pfe_de_4_mois_accepte_en_derniere_annee(): void
    {
        $this->demander('GI3', 'PFE', 4)->assertSessionHas('succes');
        $this->assertDatabaseCount('demande', 1);
    }

    public function test_pfe_refuse_hors_derniere_annee(): void
    {
        $this->assertRefusee($this->demander('GI2', 'PFE', 4));
    }

    public function test_date_de_debut_passee_refusee(): void
    {
        $this->assertRefusee($this->demander('GI2', 'PFA', 2, -1));
    }

    public function test_pfe_trop_court_refuse(): void
    {
        $this->assertRefusee($this->demander('GI3', 'PFE', 3));
    }

    public function test_pfe_trop_long_refuse(): void
    {
        $this->assertRefusee($this->demander('GI3', 'PFE', 7));
    }

    public function test_pfa_de_plus_de_3_mois_refuse(): void
    {
        $this->assertRefusee($this->demander('GI2', 'PFA', 4));
    }

    public function test_stage_de_moins_d_un_mois_refuse(): void
    {
        $this->assertRefusee($this->demander('GI2', 'initiation', 0, 30));
    }
}