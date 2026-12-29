<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\NoteSemestre;
use App\Services\DocumentPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttestationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-29 10:00:00');
    }

    private function sara(): Etudiant
    {
        $sara = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        $this->inscrire($sara, '2025-2026', 'GI1', 'admis');
        $this->inscrire($sara, '2026-2027', 'GI2', 'en_cours');

        foreach (['S6', 'S5'] as $semestre) {
            NoteSemestre::create([
                'id_etudiant' => $sara->id_etudiant,
                'annee_universitaire' => '2025-2026',
                'semestre' => $semestre,
                'moyenne' => 14.5,
                'valide' => true,
            ]);
        }

        return $sara;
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

    private function demande(Etudiant $etudiant, string $type, string $annee, ?string $niveau = null): Demande
    {
        return Demande::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'type_document' => $type,
            'annee_universitaire' => $annee,
            'diplome_niveau' => $niveau,
        ])->refresh();
    }

    private function formulaire(Etudiant $etudiant)
    {
        return $this->withSession(['etudiant_id' => $etudiant->id_etudiant])
            ->get(route('etudiant.demande'))
            ->assertOk();
    }

    private function liste(string $html, string $id): string
    {
        preg_match('/<select[^>]*id="' . $id . '".*?<\/select>/s', $html, $resultat);

        return $resultat[0];
    }

    public function test_attestation_de_scolarite_au_passe_si_l_annee_est_terminee(): void
    {
        $demande = $this->demande($this->sara(), 'attestation_scolarite', '2025-2026');

        $this->view('pdf.attestation_scolarite', ['demande' => $demande])
            ->assertSee('A poursuivi ses études')
            ->assertDontSee('Poursuit ses études');
    }

    public function test_attestation_de_scolarite_au_present_pour_l_annee_en_cours(): void
    {
        $demande = $this->demande($this->sara(), 'attestation_scolarite', '2026-2027');

        $this->view('pdf.attestation_scolarite', ['demande' => $demande])
            ->assertSee('Poursuit ses études')
            ->assertDontSee('A poursuivi ses études');
    }

    public function test_pas_de_diplome_d_ingenieur_avant_la_derniere_annee(): void
    {
        $demande = $this->demande($this->sara(), 'attestation_reussite', '2025-2026', 'GI1');

        $this->view('pdf.attestation_reussite', ['demande' => $demande])
            ->assertSee('Niveau / Année validée : GI1')
            ->assertDontSee('Diplôme d’Ingénieur d’État');
    }

    public function test_diplome_d_ingenieur_pour_la_derniere_annee(): void
    {
        $sara = $this->sara();
        $this->inscrire($sara, '2027-2028', 'GI3', 'admis');
        $demande = $this->demande($sara, 'attestation_reussite', '2027-2028', 'GI3');

        $this->view('pdf.attestation_reussite', ['demande' => $demande])
            ->assertSee('Diplôme d’Ingénieur d’État')
            ->assertSee('Niveau / Année validée : GI3');
    }

    public function test_les_deux_attestations_sont_generees_en_pdf(): void
    {
        $sara = $this->sara();
        $service = app(DocumentPdfService::class);

        $scolarite = $service->generer($this->demande($sara, 'attestation_scolarite', '2025-2026'));
        $reussite = $service->generer($this->demande($sara, 'attestation_reussite', '2025-2026', 'GI1'));

        $this->assertStringStartsWith('%PDF', $scolarite);
        $this->assertStringStartsWith('%PDF', $reussite);
    }

    public function test_le_releve_propose_seulement_les_semestres_avec_des_notes(): void
    {
        $liste = $this->liste($this->formulaire($this->sara())->getContent(), 'semestre_releve');

        preg_match_all('/value="(S\d+)" data-annee="([^"]+)"/', $liste, $choix);

        $this->assertSame(['S5', 'S6'], $choix[1]);
        $this->assertSame(['2025-2026', '2025-2026'], $choix[2]);
    }

    public function test_l_annee_en_cours_n_est_preselectionnee_que_pour_la_scolarite(): void
    {
        $html = $this->formulaire($this->sara())->getContent();

        $this->assertMatchesRegularExpression('/value="2026-2027"\s+selected/', $this->liste($html, 'annee_scolarite'));

        foreach (['annee_reussite', 'annee_releve'] as $id) {
            $this->assertMatchesRegularExpression('/value=""\s+selected/', $this->liste($html, $id));
            $this->assertDoesNotMatchRegularExpression('/value="\d{4}-\d{4}"\s+selected/', $this->liste($html, $id));
        }
    }

    public function test_la_reussite_propose_seulement_les_niveaux_valides(): void
    {
        $liste = $this->liste($this->formulaire($this->sara())->getContent(), 'niveau_reussite');

        $this->assertStringContainsString('value="GI1" data-annee="2025-2026"', $liste);
        $this->assertStringNotContainsString('value="GI2"', $liste);
    }

    public function test_la_connexion_admin_a_un_bouton_oeil(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('id="oeil"', false)
            ->assertSee('Afficher le mot de passe');
    }
}