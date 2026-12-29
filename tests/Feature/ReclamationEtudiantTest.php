<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReclamationEtudiantTest extends TestCase
{
    use RefreshDatabase;

    private $mail;

    protected function setUp(): void
    {
        parent::setUp();

        // Faux MailService : aucun vrai email n'est envoyé pendant les tests
        $this->mail = $this->mock(MailService::class, function ($mock) {
            $mock->shouldReceive('envoyer')->andReturn(true);
        });
    }

    private function etudiant(string $apogee, string $email, string $prenom): Etudiant
    {
        return Etudiant::create([
            'nom' => 'Test',
            'prenom' => $prenom,
            'email' => $email,
            'num_apogee' => $apogee,
            'cin' => 'L' . $apogee,
        ]);
    }

    private function demande(Etudiant $etudiant): Demande
    {
        return Demande::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
            'statut' => 'en_attente',
            'date_demande' => now()->subDays(8),
        ]);
    }

    private function identifie(Etudiant $etudiant): static
    {
        return $this->withSession(['etudiant_id' => $etudiant->id_etudiant]);
    }

    public function test_reclamation_sur_sa_propre_demande_acceptee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demande->code,
            'motif' => 'retard',
        ]);

        $reponse->assertRedirect(route('etudiant.reclamation'));
        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('reclamation', [
            'id_etudiant' => $sara->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => 'retard',
        ]);

        // Un seul email, envoyé à Sara, avec la bonne vue
        $this->mail->shouldHaveReceived('envoyer')
            ->once()
            ->with('sara@etu.test.ma', \Mockery::any(), 'emails.reclamation-enregistree', \Mockery::any());
    }

    public function test_la_reclamation_est_enregistree_meme_si_l_email_echoue(): void
    {
        // Ici l'envoi échoue : la réclamation doit quand même être enregistrée
        $this->mock(MailService::class, function ($mock) {
            $mock->shouldReceive('envoyer')->andReturn(false);
        });
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demande->code,
            'motif' => 'retard',
        ]);

        $reponse->assertRedirect(route('etudiant.reclamation'));
        $reponse->assertSessionHas('succes', fn ($message) => str_contains($message, 'pas pu être envoyé'));
        $this->assertDatabaseHas('reclamation', [
            'id_etudiant' => $sara->id_etudiant,
            'num_demande' => $demande->num_demande,
        ]);
    }

    public function test_reclamation_sur_la_demande_d_un_autre_etudiant_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $youssef = $this->etudiant('20250002', 'youssef@etu.test.ma', 'Youssef');
        $demandeDeYoussef = $this->demande($youssef);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demandeDeYoussef->code,
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_reclamation_avec_un_numero_sans_prefixe_sur_la_demande_d_un_autre_est_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $youssef = $this->etudiant('20250002', 'youssef@etu.test.ma', 'Youssef');
        $demandeDeYoussef = $this->demande($youssef);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => (string) $demandeDeYoussef->num_demande,
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_reclamation_sur_une_demande_inexistante_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => 'DEM-2026-9999',
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_reclamation_avec_un_motif_invalide_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demande->code,
            'motif' => 'autre_chose',
        ]);

        $reponse->assertSessionHasErrors('motif');
        $this->assertSame(0, Reclamation::count());
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_reclamation_sans_identification_redirige_vers_l_identification(): void
    {
        $reponse = $this->post(route('etudiant.reclamation.store'), [
            'numero_demande' => 'DEM-2026-0001',
            'motif' => 'retard',
        ]);

        $reponse->assertRedirect(route('etudiant.identification'));
        $this->assertSame(0, Reclamation::count());
    }
        private function reclamer(Etudiant $etudiant, Demande $demande, string $motif)
    {
        return $this->identifie($etudiant)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demande->code,
            'motif' => $motif,
        ]);
    }

    public function test_refus_impossible_si_la_demande_n_est_pas_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $this->reclamer($sara, $demande, 'refus')->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
    }

    public function test_refus_accepte_si_la_demande_est_refusee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);
        $demande->update(['statut' => 'refusee']);

        $this->reclamer($sara, $demande, 'refus')->assertSessionHas('succes');
        $this->assertSame(1, Reclamation::count());
    }

    public function test_retard_impossible_avant_7_jours(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);
        $demande->update(['date_demande' => now()->subDays(2)]);

        $this->reclamer($sara, $demande, 'retard')->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
    }

    public function test_erreur_impossible_si_la_demande_n_est_pas_acceptee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $this->reclamer($sara, $demande, 'erreur')->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
    }

    public function test_erreur_acceptee_si_la_demande_est_acceptee(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);
 $demande->update(['statut' => 'acceptee']);

        \Illuminate\Support\Facades\DB::table('envoi_document')->insert([
            'num_demande' => $demande->num_demande,
            'date_envoi' => now(),
            'reussi' => true,
            'contenu' => json_encode([]),
        ]);

        $this->reclamer($sara, $demande, 'erreur')->assertSessionHas('succes');
        $this->assertSame(1, Reclamation::count());
    }

    public function test_deux_reclamations_pour_le_meme_motif_impossibles(): void
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $this->reclamer($sara, $demande, 'retard')->assertSessionHas('succes');
        $this->reclamer($sara, $demande, 'retard')->assertSessionHas('erreur');
        $this->assertSame(1, Reclamation::count());
    }
}