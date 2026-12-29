<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\NoteSemestre;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandeEtudiantTest extends TestCase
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

    private function etudiant(string $apogee, string $email): Etudiant
    {
        return Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => $email,
            'num_apogee' => $apogee,
            'cin' => 'L' . $apogee,
        ]);
    }

    private function inscrire(Etudiant $etudiant, string $annee, string $niveau, string $resultat): void
    {
        Inscription::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'annee_universitaire' => $annee,
            'diplome_niveau' => $niveau,
            'resultat' => $resultat,
        ]);
    }

    // Sara : GI1 (admise en 2025-2026) puis GI2 (en cours)
    private function sara(): Etudiant
    {
        $sara = $this->etudiant('20250001', 'sara@etu.test.ma');
        $this->inscrire($sara, '2025-2026', 'GI1', 'admis');
        $this->inscrire($sara, '2026-2027', 'GI2', 'en_cours');

        return $sara;
    }

    private function identifie(Etudiant $etudiant): static
    {
        return $this->withSession(['etudiant_id' => $etudiant->id_etudiant]);
    }

    public function test_la_liste_niveau_affiche_seulement_les_niveaux_valides(): void
    {
        $reponse = $this->identifie($this->sara())->get(route('etudiant.demande'));

        $reponse->assertOk();
        $reponse->assertSee('<option value="GI1"', false);
        $reponse->assertDontSee('<option value="GI2"', false);
        $reponse->assertDontSee('<option value="CP1"', false);
        $reponse->assertDontSee('<option value="5eme annee"', false);
    }

    public function test_la_liste_niveau_n_affiche_pas_les_niveaux_d_un_autre_etudiant(): void
    {
        $sara = $this->sara();
        $autre = $this->etudiant('20250002', 'youssef@etu.test.ma');
        $this->inscrire($autre, '2025-2026', 'GC1', 'admis');

        $reponse = $this->identifie($sara)->get(route('etudiant.demande'));

        $reponse->assertDontSee('<option value="GC1"', false);
    }

    public function test_attestation_de_reussite_acceptee_pour_un_niveau_de_l_etudiant(): void
    {
        $sara = $this->sara();

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GI1',
        ]);

        $reponse->assertRedirect(route('etudiant.demande'));
        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('demande', [
            'id_etudiant' => $sara->id_etudiant,
            'type_document' => 'attestation_reussite',
            'diplome_niveau' => 'GI1',
            'statut' => 'en_attente',
        ]);

        // Un seul email, envoyé à Sara, avec la bonne vue
        $this->mail->shouldHaveReceived('envoyer')
            ->once()
            ->with('sara@etu.test.ma', \Mockery::any(), 'emails.demande-enregistree', \Mockery::any());
    }

    public function test_la_demande_est_enregistree_meme_si_l_email_echoue(): void
    {
        // Ici l'envoi échoue : la demande doit quand même être enregistrée
        $this->mock(MailService::class, function ($mock) {
            $mock->shouldReceive('envoyer')->andReturn(false);
        });
        $sara = $this->sara();

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
        ]);

        $reponse->assertRedirect(route('etudiant.demande'));
        $reponse->assertSessionHas('succes', fn ($message) => str_contains($message, 'pas pu être envoyé'));
        $this->assertDatabaseHas('demande', [
            'id_etudiant' => $sara->id_etudiant,
            'type_document' => 'attestation_scolarite',
        ]);
    }

    public function test_attestation_de_reussite_refusee_pour_un_niveau_inconnu_de_l_etudiant(): void
    {
        $reponse = $this->identifie($this->sara())->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'CP1',
        ]);

        $reponse->assertSessionHasErrors('diplome_niveau');
        $this->assertDatabaseCount('demande', 0);
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_attestation_de_reussite_refusee_pour_le_niveau_d_un_autre_etudiant(): void
    {
        $sara = $this->sara();
        $autre = $this->etudiant('20250002', 'youssef@etu.test.ma');
        $this->inscrire($autre, '2025-2026', 'GC1', 'admis');

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GC1',
        ]);

        $reponse->assertSessionHasErrors('diplome_niveau');
        $this->assertDatabaseCount('demande', 0);
    }

    public function test_attestation_de_reussite_sans_niveau_est_refusee(): void
    {
        $reponse = $this->identifie($this->sara())->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
        ]);

        $reponse->assertSessionHasErrors('diplome_niveau');
        $this->assertDatabaseCount('demande', 0);
    }

    public function test_attestation_de_reussite_refusee_si_le_resultat_n_est_pas_admis(): void
    {
        // GI2 existe bien dans les inscriptions de Sara, mais le résultat est « en cours »
        $reponse = $this->identifie($this->sara())->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2026-2027',
            'diplome_niveau' => 'GI2',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertDatabaseCount('demande', 0);
        $this->mail->shouldNotHaveReceived('envoyer');
    }

    public function test_attestation_de_reussite_en_double_est_refusee(): void
    {
        $sara = $this->sara();
        $donnees = [
            'type_document' => 'attestation_reussite',
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GI1',
        ];

        $this->identifie($sara)->post(route('etudiant.demande.store'), $donnees);
        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), $donnees);

        $reponse->assertSessionHas('erreur');
        $this->assertDatabaseCount('demande', 1);
    }

    public function test_attestation_de_scolarite_acceptee(): void
    {
        $sara = $this->sara();

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
        ]);

        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('demande', [
            'id_etudiant' => $sara->id_etudiant,
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
        ]);
    }

    public function test_attestation_de_scolarite_refusee_si_non_inscrit(): void
    {
        $reponse = $this->identifie($this->sara())->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2020-2021',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertDatabaseCount('demande', 0);
    }

    public function test_releve_de_notes_accepte_si_le_semestre_est_valide(): void
    {
        $sara = $this->sara();
        NoteSemestre::create([
            'id_etudiant' => $sara->id_etudiant,
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S5',
            'moyenne' => 14.5,
            'valide' => true,
        ]);

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'releve_notes',
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S5',
        ]);

        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('demande', ['type_document' => 'releve_notes', 'semestre' => 'S5']);
    }

    public function test_releve_de_notes_refuse_si_le_semestre_n_est_pas_valide(): void
    {
        $sara = $this->sara();
        NoteSemestre::create([
            'id_etudiant' => $sara->id_etudiant,
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S6',
            'moyenne' => 9.5,
            'valide' => false,
        ]);

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'releve_notes',
            'annee_universitaire' => '2025-2026',
            'semestre' => 'S6',
        ]);

        $reponse->assertSessionHas('erreur');
        $this->assertDatabaseCount('demande', 0);
    }

    public function test_convention_de_stage_acceptee(): void
    {
        $sara = $this->sara();

        // La convention exige une inscription pour l'année en cours (le test ne dépend pas de la date du jour)
        $anneeCourante = Demande::anneeUniversitaireCourante();
        if (! Inscription::where('id_etudiant', $sara->id_etudiant)->where('annee_universitaire', $anneeCourante)->exists()) {
            $this->inscrire($sara, $anneeCourante, 'GI2', 'en_cours');
        }

        $reponse = $this->identifie($sara)->post(route('etudiant.demande.store'), [
            'type_document' => 'convention_stage',
            'entreprise_nom' => 'Tech Maroc',
            'entreprise_adresse' => 'Avenue Mohammed V, Tétouan',
            'tuteur_nom' => 'Rachid Fassi',
            'tuteur_fonction' => 'Chef de projet',
            'tuteur_email' => 'rachid.fassi@techmaroc.ma',
            'sujet_stage' => 'Application web de gestion',
            'type_stage' => 'PFA',
            'date_debut' => '2027-07-01',
            'date_fin' => '2027-08-31',
            'encadrant_pedagogique' => 'Pr. Zineb Besri',
        ]);

        $reponse->assertSessionHas('succes');
        $this->assertDatabaseHas('demande', ['id_etudiant' => $sara->id_etudiant, 'type_document' => 'convention_stage']);
        $this->assertDatabaseHas('convention_stage', ['entreprise_nom' => 'Tech Maroc']);
    }

    public function test_demande_sans_identification_redirige_vers_l_identification(): void
    {
        $reponse = $this->post(route('etudiant.demande.store'), [
            'type_document' => 'attestation_scolarite',
            'annee_universitaire' => '2026-2027',
        ]);

        $reponse->assertRedirect(route('etudiant.identification'));
        $this->assertSame(0, Demande::count());
    }
}