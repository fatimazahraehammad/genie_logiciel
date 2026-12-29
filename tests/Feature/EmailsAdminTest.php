<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class EmailsAdminTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'sara.amrani@etu.test.ma';

    // Faux MailService : aucun vrai email n'est envoyé. $envoiReussi = false simule une panne.
    private function fauxMail(bool $envoiReussi = true)
    {
        return $this->mock(MailService::class, function ($mock) use ($envoiReussi) {
            $mock->shouldReceive('envoyer')->andReturn($envoiReussi);
        });
    }

    private function adminScolarite(): Administrateur
    {
        return Administrateur::create([
            'login' => 'admin_scolarite',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => 'Scolarite',
            'service' => 'scolarite',
        ]);
    }

    private function demande(string $statut): Demande
    {
        $etudiant = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => self::EMAIL,
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        return Demande::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'CP2',
            'statut' => $statut,
            'date_demande' => now()->subDays(8),
        ]);
    }

    private function reclamation(string $motif, string $statutDemande): Reclamation
    {
        $demande = $this->demande($statutDemande);

        return Reclamation::create([
            'id_etudiant' => $demande->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => $motif,
            'statut' => 'en_attente_traitement',
            'date_depot' => now(),
        ]);
    }

    // ---------- Demandes : valider / refuser ----------

    public function test_valider_envoie_l_email_d_acceptation_avec_le_document(): void
    {
        $mail = $this->fauxMail();
        $demande = $this->demande('en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.valider', $demande))
            ->assertSessionHas('adm_ok');

        $this->assertSame('acceptee', $demande->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL, Mockery::any(), 'emails.demande-acceptee', Mockery::any(), Mockery::type('array')
        );
    }

    public function test_valider_reste_enregistre_meme_si_l_email_echoue(): void
    {
        $this->fauxMail(false);
        $demande = $this->demande('en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.valider', $demande))
            ->assertSessionHas('adm_warn');

        $this->assertSame('acceptee', $demande->fresh()->statut);
    }

    public function test_refuser_envoie_l_email_de_refus(): void
    {
        $mail = $this->fauxMail();
        $demande = $this->demande('en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.refuser', $demande), ['raison_refus' => 'Dossier incomplet'])
            ->assertSessionHas('adm_ok');

        $this->assertSame('refusee', $demande->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL, Mockery::any(), 'emails.demande-refusee', Mockery::any()
        );
    }

    public function test_refuser_reste_enregistre_meme_si_l_email_echoue(): void
    {
        $this->fauxMail(false);
        $demande = $this->demande('en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.demandes.refuser', $demande), ['raison_refus' => 'Dossier incomplet'])
            ->assertSessionHas('adm_warn');

        $this->assertSame('refusee', $demande->fresh()->statut);
        $this->assertSame('Dossier incomplet', $demande->fresh()->raison_refus);
    }

    // ---------- Réclamations : répondre ----------

    public function test_repondre_envoie_l_email_sans_document(): void
    {
        $mail = $this->fauxMail();
        $reclamation = $this->reclamation('refus', 'refusee');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.repondre', $reclamation->num_reclamation), [
                'reponse' => 'Votre dossier était incomplet.',
            ])
            ->assertSessionHas('succes');

        $this->assertSame('traitee', $reclamation->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL, Mockery::any(), 'emails.reclamation-repondue', Mockery::any()
        );
    }

    public function test_repondre_reste_enregistre_meme_si_l_email_echoue(): void
    {
        $this->fauxMail(false);
        $reclamation = $this->reclamation('refus', 'refusee');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.repondre', $reclamation->num_reclamation), [
                'reponse' => 'Votre dossier était incomplet.',
            ])
            ->assertSessionHas('succes', fn ($message) => str_contains($message, 'pas pu être envoyé'));

        $this->assertSame('traitee', $reclamation->fresh()->statut);
    }

    public function test_irrecevable_envoie_la_raison_par_email(): void
    {
        $mail = $this->fauxMail();
        $reclamation = $this->reclamation('refus', 'refusee');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.irrecevable', $reclamation->num_reclamation), [
                'raison' => 'Hors délai',
            ])
            ->assertSessionHas('succes');

        $this->assertStringContainsString('Hors délai', $reclamation->fresh()->reponse);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL, Mockery::any(), 'emails.reclamation-repondue', Mockery::any()
        );
    }

    public function test_irrecevable_reste_enregistre_meme_si_l_email_echoue(): void
    {
        $this->fauxMail(false);
        $reclamation = $this->reclamation('refus', 'refusee');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.irrecevable', $reclamation->num_reclamation), [
                'raison' => 'Hors délai',
            ])
            ->assertSessionHas('succes', fn ($message) => str_contains($message, 'pas pu être envoyé'));

        $this->assertSame('traitee', $reclamation->fresh()->statut);
    }

    // ---------- Réclamations : retard ----------

    public function test_valider_un_retard_envoie_le_document(): void
    {
        $mail = $this->fauxMail();
        $reclamation = $this->reclamation('retard', 'en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.valider', $reclamation->num_reclamation))
            ->assertSessionHas('succes');

        $this->assertSame('acceptee', $reclamation->demande->fresh()->statut);
        $this->assertSame('traitee', $reclamation->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL,
            Mockery::any(),
            'emails.demande-acceptee',
            Mockery::any(),
            Mockery::on(fn ($pieces) => count($pieces) === 1 && $pieces[0]['nom'] === 'attestation_scolarite.pdf')
        );
    }

    public function test_refuser_un_retard_envoie_l_email_de_refus(): void
    {
        $mail = $this->fauxMail();
        $reclamation = $this->reclamation('retard', 'en_attente');

        $this->actingAs($this->adminScolarite(), 'admin')
            ->post(route('admin.reclamations.refuser', $reclamation->num_reclamation), [
                'raison_refus' => 'Dossier incomplet',
            ])
            ->assertSessionHas('succes');

        $this->assertSame('refusee', $reclamation->demande->fresh()->statut);
        $this->assertSame('traitee', $reclamation->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            self::EMAIL, Mockery::any(), 'emails.demande-refusee', Mockery::any()
        );
    }
}
