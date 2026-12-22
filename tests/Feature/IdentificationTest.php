<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentificationTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE_ERREUR = 'Identification impossible : l\'email, le N° Apogée et le CIN ne correspondent à aucun étudiant.';

    private function creerEtudiant(): Etudiant
    {
        return Etudiant::create([
            'nom' => 'Test',
            'prenom' => 'Sara',
            'email' => 'sara.test@etu.uae.ac.ma',
            'num_apogee' => '99990001',
            'cin' => 'AB123456',
        ]);
    }

    private function creerDeuxiemeEtudiant(): Etudiant
    {
        return Etudiant::create([
            'nom' => 'Essai',
            'prenom' => 'Youssef',
            'email' => 'youssef.essai@etu.uae.ac.ma',
            'num_apogee' => '99990002',
            'cin' => 'CD654321',
        ]);
    }

    private function verifierAuto(array $changements = [])
    {
        return $this->postJson(route('etudiant.verifier.auto'), array_merge([
            'email' => 'sara.test@etu.uae.ac.ma',
            'num_apogee' => '99990001',
            'cin' => 'AB123456',
        ], $changements));
    }

    public function test_bon_trio_identifie_l_etudiant(): void
    {
        $etudiant = $this->creerEtudiant();

        $reponse = $this->post(route('etudiant.verifier'), [
            'email' => 'sara.test@etu.uae.ac.ma',
            'num_apogee' => '99990001',
            'cin' => 'ab123456',
        ]);

        $reponse->assertRedirect(route('etudiant.accueil'));
        $this->assertSame($etudiant->id_etudiant, session('etudiant_id'));
    }

    public function test_mauvais_cin_refuse_l_identification(): void
    {
        $this->creerEtudiant();

        $reponse = $this->from(route('etudiant.identification'))->post(route('etudiant.verifier'), [
            'email' => 'sara.test@etu.uae.ac.ma',
            'num_apogee' => '99990001',
            'cin' => 'ZZ000000',
        ]);

        $reponse->assertRedirect(route('etudiant.identification'));
        $reponse->assertSessionHas('erreur');
        $this->assertNull(session('etudiant_id'));
    }

    public function test_champ_manquant_refuse_l_identification(): void
    {
        $this->creerEtudiant();

        $reponse = $this->post(route('etudiant.verifier'), [
            'email' => 'sara.test@etu.uae.ac.ma',
            'num_apogee' => '99990001',
            'cin' => '',
        ]);

        $reponse->assertSessionHasErrors('cin');
        $this->assertNull(session('etudiant_id'));
    }

    public function test_verification_auto_repond_ok_et_enregistre_la_session(): void
    {
        $etudiant = $this->creerEtudiant();

        $reponse = $this->verifierAuto(['cin' => 'ab123456']);

        $reponse->assertOk();
        $reponse->assertExactJson(['statut' => 'ok', 'nom' => 'Sara Test']);
        $this->assertSame($etudiant->id_etudiant, session('etudiant_id'));
    }

    public function test_verification_auto_refuse_un_mauvais_cin(): void
    {
        $this->creerEtudiant();

        $reponse = $this->verifierAuto(['cin' => 'ZZ000000']);

        $reponse->assertStatus(422);
        $reponse->assertExactJson(['statut' => 'erreur', 'message' => self::MESSAGE_ERREUR]);
        $this->assertNull(session('etudiant_id'));
    }

    public function test_verification_auto_refuse_un_mauvais_apogee(): void
    {
        $this->creerEtudiant();

        $reponse = $this->verifierAuto(['num_apogee' => '11111111']);

        $reponse->assertStatus(422);
        $reponse->assertJson(['statut' => 'erreur', 'message' => self::MESSAGE_ERREUR]);
        $this->assertNull(session('etudiant_id'));
    }

    public function test_verification_auto_refuse_un_mauvais_email(): void
    {
        $this->creerEtudiant();

        $reponse = $this->verifierAuto(['email' => 'autre@etu.uae.ac.ma']);

        $reponse->assertStatus(422);
        $reponse->assertJson(['statut' => 'erreur', 'message' => self::MESSAGE_ERREUR]);
        $this->assertNull(session('etudiant_id'));
    }

    public function test_verification_auto_refuse_un_champ_vide(): void
    {
        $this->creerEtudiant();

        foreach (['email', 'num_apogee', 'cin'] as $champ) {
            $reponse = $this->verifierAuto([$champ => '']);

            $reponse->assertStatus(422);
            $reponse->assertJsonValidationErrors($champ);
            $this->assertNull(session('etudiant_id'));
        }
    }

    public function test_le_second_etudiant_remplace_le_premier(): void
    {
        $premier = $this->creerEtudiant();
        $second = $this->creerDeuxiemeEtudiant();

        $this->verifierAuto()->assertOk();
        $this->assertSame($premier->id_etudiant, session('etudiant_id'));

        $this->verifierAuto([
            'email' => 'youssef.essai@etu.uae.ac.ma',
            'num_apogee' => '99990002',
            'cin' => 'CD654321',
        ])->assertOk();
        $this->assertSame($second->id_etudiant, session('etudiant_id'));
    }

    public function test_une_erreur_garde_l_etudiant_deja_identifie(): void
    {
        $etudiant = $this->creerEtudiant();

        $this->verifierAuto()->assertOk();
        $this->verifierAuto(['cin' => 'ZZ000000'])->assertStatus(422);

        $this->assertSame($etudiant->id_etudiant, session('etudiant_id'));
    }

    public function test_la_page_n_a_plus_de_bouton_continuer(): void
    {
        $this->get(route('etudiant.identification'))
            ->assertOk()
            ->assertSee('form-identification')
            ->assertDontSee('Continuer');
    }

    public function test_l_etudiant_reste_identifie_apres_rechargement(): void
    {
        $this->creerEtudiant();
        $this->verifierAuto()->assertOk();

        $this->get(route('etudiant.identification'))->assertRedirect(route('etudiant.accueil'));

        $this->get(route('etudiant.accueil'))
            ->assertOk()
            ->assertDontSee('Identification validée')
            ->assertDontSee('is-locked')
            ->assertDontSee('sara.test@etu.uae.ac.ma')
            ->assertDontSee('Continuer');
    }
}