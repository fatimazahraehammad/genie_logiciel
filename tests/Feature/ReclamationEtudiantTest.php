<?php

namespace Tests\Feature;

use App\Mail\ReclamationEnregistree;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReclamationEtudiantTest extends TestCase
{
    use RefreshDatabase;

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
        Mail::fake();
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
        Mail::assertSent(ReclamationEnregistree::class, 1);
    }

    public function test_reclamation_sur_la_demande_d_un_autre_etudiant_refusee(): void
    {
        Mail::fake();
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $youssef = $this->etudiant('20250002', 'youssef@etu.test.ma', 'Youssef');
        $demandeDeYoussef = $this->demande($youssef);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demandeDeYoussef->code,
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        Mail::assertNothingSent();
    }

    public function test_reclamation_avec_un_numero_sans_prefixe_sur_la_demande_d_un_autre_est_refusee(): void
    {
        Mail::fake();
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $youssef = $this->etudiant('20250002', 'youssef@etu.test.ma', 'Youssef');
        $demandeDeYoussef = $this->demande($youssef);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => (string) $demandeDeYoussef->num_demande,
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        Mail::assertNothingSent();
    }

    public function test_reclamation_sur_une_demande_inexistante_refusee(): void
    {
        Mail::fake();
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => 'DEM-2026-9999',
            'motif' => 'retard',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertSame(0, Reclamation::count());
        Mail::assertNothingSent();
    }

    public function test_reclamation_avec_un_motif_invalide_refusee(): void
    {
        Mail::fake();
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma', 'Sara');
        $demande = $this->demande($sara);

        $reponse = $this->identifie($sara)->post(route('etudiant.reclamation.store'), [
            'numero_demande' => $demande->code,
            'motif' => 'autre_chose',
        ]);

        $reponse->assertSessionHasErrors('motif');
        $this->assertSame(0, Reclamation::count());
        Mail::assertNothingSent();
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
}
