<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\ConventionStage;
use App\Models\Demande;
use App\Models\EnvoiDocument;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Module;
use App\Models\NoteModule;
use App\Models\Reclamation;
use App\Services\CorrectionDocumentService;
use App\Services\MailService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CorrectionErreurTest extends TestCase
{
    use RefreshDatabase;

    private Etudiant $etudiant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etudiant = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara.amrani@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        Inscription::create([
            'id_etudiant' => $this->etudiant->id_etudiant,
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => 'GI1',
            'resultat' => 'admis',
        ]);
    }

    private function service(): CorrectionDocumentService
    {
        return app(CorrectionDocumentService::class);
    }

    private function admin(string $service = 'scolarite'): Administrateur
    {
        return Administrateur::create([
            'login' => 'admin_' . $service,
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Admin',
            'prenom' => ucfirst($service),
            'service' => $service,
        ]);
    }

    private function demande(string $type = 'attestation_scolarite'): Demande
    {
        $demande = Demande::create([
            'id_etudiant' => $this->etudiant->id_etudiant,
            'type_document' => $type,
            'annee_universitaire' => '2025-2026',
            'diplome_niveau' => $type === 'attestation_reussite' ? 'GI1' : null,
            'semestre' => $type === 'releve_notes' ? 'S5' : null,
            'statut' => 'acceptee',
        ]);

        if ($type === 'convention_stage') {
            ConventionStage::create([
                'num_demande' => $demande->num_demande,
                'entreprise_nom' => 'Tech Maroc',
                'entreprise_adresse' => 'Tétouan',
                'tuteur_nom' => 'Rachid Fassi',
                'tuteur_fonction' => 'Chef de projet',
                'tuteur_email' => 'rachid@techmaroc.ma',
                'sujet_stage' => 'Application web',
                'type_stage' => 'PFA',
                'date_debut' => '2027-07-01',
                'date_fin' => '2027-08-31',
                'encadrant_pedagogique' => 'Pr. Besri',
            ]);
        }

        return $demande->fresh();
    }

    private function reclamation(Demande $demande): Reclamation
    {
        return Reclamation::create([
            'id_etudiant' => $demande->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => 'erreur',
            'statut' => 'en_attente_traitement',
        ])->fresh();
    }

    private function fauxMail(bool $reussi = true)
    {
        return $this->mock(MailService::class, fn ($mock) => $mock->shouldReceive('envoyer')->andReturn($reussi));
    }

    private function action(string $nom, Reclamation $reclamation, array $donnees = [])
    {
        return $this->post(route('admin.reclamations.erreur.' . $nom, $reclamation->num_reclamation), $donnees);
    }

    public function test_aucune_difference_pour_les_quatre_documents(): void
    {
        foreach (Demande::TYPES as $type) {
            $demande = $this->demande($type);
            $this->service()->enregistrer($demande, true);

            $this->assertSame('identique', $this->service()->analyser($this->reclamation($demande))['etat'], $type);
        }
    }

    public function test_un_nom_corrige_est_detecte_pour_les_quatre_documents(): void
    {
        $reclamations = [];

        foreach (Demande::TYPES as $type) {
            $demande = $this->demande($type);
            $this->service()->enregistrer($demande, true);
            $reclamations[$type] = $this->reclamation($demande);
        }

        $this->etudiant->update(['nom' => 'El Amrani']);

        foreach ($reclamations as $type => $reclamation) {
            $this->assertSame('different', $this->service()->analyser($reclamation)['etat'], $type);
        }
    }

    public function test_une_note_modifiee_est_detectee(): void
    {
        $module = Module::create(['filiere' => 'GI', 'niveau' => 'GI1', 'semestre' => 'S5', 'code' => 'GI51', 'intitule' => 'BD']);
        $note = NoteModule::create([
            'id_etudiant' => $this->etudiant->id_etudiant,
            'id_module' => $module->id_module,
            'annee_universitaire' => '2025-2026',
            'note' => 12,
            'session' => 'normale',
        ]);

        $demande = $this->demande('releve_notes');
        $this->service()->enregistrer($demande, true);
        $reclamation = $this->reclamation($demande);

        $note->update(['note' => 18]);

        $this->assertSame('different', $this->service()->analyser($reclamation)['etat']);
    }

    public function test_un_envoi_echoue_ne_sert_pas_de_reference(): void
    {
        $demande = $this->demande();
        $this->service()->enregistrer($demande, false);

        $this->assertSame('sans_envoi', $this->service()->analyser($this->reclamation($demande))['etat']);
    }

    public function test_le_dernier_envoi_reussi_sert_de_reference(): void
    {
        $demande = $this->demande();
        $this->service()->enregistrer($demande, true);
        $this->etudiant->update(['nom' => 'El Amrani']);
        $this->service()->enregistrer($demande, true);

        $this->assertSame('identique', $this->service()->analyser($this->reclamation($demande))['etat']);
    }

    public function test_valider_envoie_le_document_corrige(): void
    {
        $mail = $this->fauxMail();
        $demande = $this->demande();
        $this->service()->enregistrer($demande, true);
        $reclamation = $this->reclamation($demande);
        $this->etudiant->update(['nom' => 'El Amrani']);

        $this->actingAs($this->admin(), 'admin');
        $this->action('valider', $reclamation)->assertSessionHas('succes');

        $this->assertSame('traitee', $reclamation->fresh()->statut);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            'sara.amrani@etu.test.ma',
            Mockery::any(),
            'emails.erreur-corrigee',
            Mockery::on(fn ($d) => $d['demande']->is($demande)),
            Mockery::on(fn ($p) => count($p) === 1 && str_starts_with($p[0]['contenu'](), '%PDF'))
        );

        $this->action('valider', $reclamation)->assertSessionHas('erreur');
    }

    public function test_refuser_exige_une_raison(): void
    {
        $mail = $this->fauxMail();
        $demande = $this->demande();
        $this->service()->enregistrer($demande, true);
        $reclamation = $this->reclamation($demande);
        $this->etudiant->update(['nom' => 'El Amrani']);

        $this->actingAs($this->admin(), 'admin');
        $this->action('refuser', $reclamation)->assertSessionHasErrors('raison');
        $this->assertSame('en_attente_traitement', $reclamation->fresh()->statut);

        $this->action('refuser', $reclamation, ['raison' => 'Saisie incorrecte'])->assertSessionHas('succes');

        $this->assertSame('Saisie incorrecte', $reclamation->fresh()->reponse);
        $mail->shouldHaveReceived('envoyer')->once()->with(
            Mockery::any(), Mockery::any(), 'emails.erreur-refusee', Mockery::any(), []
        );
    }

    public function test_aucune_erreur_envoie_le_document_avec_le_bon_service(): void
    {
        $this->fauxMail();

        foreach (['releve_notes' => 'scolarite', 'convention_stage' => 'stage'] as $type => $service) {
            $demande = $this->demande($type);
            $this->service()->enregistrer($demande, true);
            $reclamation = $this->reclamation($demande);

            $this->actingAs($this->admin($service), 'admin');
            $this->action('valider', $reclamation)->assertSessionHas('erreur');
            $this->action('refuser', $reclamation, ['raison' => 'x'])->assertSessionHas('erreur');
            $this->action('aucune', $reclamation)->assertSessionHas('succes');

            $this->assertStringContainsString(
                $service === 'stage' ? 'service des stages' : 'service de scolarité',
                $reclamation->fresh()->reponse
            );
        }
    }

    public function test_email_echoue_la_reclamation_reste_traitee(): void
    {
        $this->fauxMail(false);
        $demande = $this->demande();
        $this->service()->enregistrer($demande, true);
        $reclamation = $this->reclamation($demande);

        $this->actingAs($this->admin(), 'admin');
        $this->action('aucune', $reclamation)->assertSessionHas('erreur');

        $this->assertSame('traitee', $reclamation->fresh()->statut);
    }

    public function test_document_plus_permis_avertit_mais_garde_valider(): void
    {
        $demande = $this->demande('attestation_reussite');
        $this->service()->enregistrer($demande, true);
        $reclamation = $this->reclamation($demande);
        Inscription::query()->update(['resultat' => 'non_admis']);

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/reclamations/' . $reclamation->num_reclamation . '/erreur')
            ->assertOk()
            ->assertSee('les conditions de ce document ne sont plus remplies')
            ->assertSee('Valider')
            ->assertSee('Refuser');
    }

    public function test_sans_envoi_seul_le_refus_est_propose(): void
    {
        $this->fauxMail();
        $reclamation = $this->reclamation($this->demande());

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/reclamations/' . $reclamation->num_reclamation . '/erreur')
            ->assertOk()
            ->assertSee('comparaison impossible')
            ->assertSee('Refuser')
            ->assertDontSee('Valider')
            ->assertDontSee('Aucune erreur trouvée');

        $this->action('refuser', $reclamation, ['raison' => 'Aucun document reçu'])->assertSessionHas('succes');
    }

    public function test_un_admin_dun_autre_service_na_pas_acces(): void
    {
        $reclamation = $this->reclamation($this->demande());

        $this->actingAs($this->admin('stage'), 'admin')
            ->get('/admin/reclamations/' . $reclamation->num_reclamation . '/erreur')
            ->assertNotFound();
    }

    public function test_apercu_ouvre_un_pdf(): void
    {
        $reclamation = $this->reclamation($this->demande());

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.reclamations.erreur.apercu', $reclamation->num_reclamation))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_suivi_affiche_envoye_seulement_si_reussi(): void
    {
        $demande = $this->demande();
        $this->service()->enregistrer($demande, false);
        $session = ['etudiant_id' => $this->etudiant->id_etudiant];
        $attente = '<div class="etape etape--attente"><span class="etape__icone">&#9993;</span> Document envoyé par email</div>';

        $this->withSession($session)->post(route('etudiant.suivi.rechercher'), ['code' => $demande->code])
            ->assertOk()->assertSee($attente, false);

        $this->service()->enregistrer($demande, true);

        $this->withSession($session)->post(route('etudiant.suivi.rechercher'), ['code' => $demande->code])
            ->assertOk()->assertDontSee($attente, false);
    }

    public function test_les_trois_emails_se_construisent(): void
    {
        $demande = $this->demande();
        $reclamation = $this->reclamation($demande);
        $reclamation->update(['reponse' => 'Texte de réponse']);

        foreach (['erreur-corrigee', 'erreur-refusee', 'aucune-erreur'] as $vue) {
            $html = (string) app(Markdown::class)->render('emails.' . $vue, compact('demande', 'reclamation'));
            $this->assertStringContainsString($reclamation->code, $html);
        }
    }

    public function test_le_seeder_prepare_les_deux_cas(): void
    {
        $this->etudiant->delete();
        $this->seed(DatabaseSeeder::class);

        $etats = Reclamation::where('motif', 'erreur')->orderBy('num_reclamation')->get()
            ->map(fn ($r) => $this->service()->analyser($r)['etat'])->all();

        $this->assertSame(['different', 'identique'], $etats);
        $this->assertSame(2, EnvoiDocument::count());
    }
}
