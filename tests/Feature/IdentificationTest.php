<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentificationTest extends TestCase
{
    use RefreshDatabase;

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
}