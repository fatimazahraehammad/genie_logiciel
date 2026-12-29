<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\EnvoiDocument;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\MailService;

class ReclamationController extends Controller
{
    public function create()
    {
        return view('etudiant.reclamation', [
            'etudiant' => Etudiant::find(session('etudiant_id')),
        ]);
    }

    public function store(Request $request)
    {
        $etudiant = Etudiant::find(session('etudiant_id'));

        if (! $etudiant) {
            session()->forget('etudiant_id');

            return redirect()->route('etudiant.identification')
                ->with('erreur', "Veuillez vous identifier d'abord.");
        }

        $donnees = $request->validate([
            'numero_demande' => ['required', 'string', 'max:30', 'regex:/^(DEM-\d{4}-)?\d+$/i'],
            'motif' => ['required', Rule::in(['retard', 'refus', 'erreur'])],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'numero_demande.required' => 'Saisissez le numéro de la demande.',
            'numero_demande.regex' => 'Numéro de demande invalide (exemple : DEM-2026-0148).',
            'numero_demande.max' => 'Numéro de demande invalide (exemple : DEM-2026-0148).',
            'motif.required' => 'Choisissez le motif de la réclamation.',
            'motif.in' => 'Motif invalide.',
            'description.max' => 'La description est trop longue (500 caractères maximum).',
        ]);

        preg_match('/(\d+)$/', trim($donnees['numero_demande']), $correspondance);

        $demande = Demande::find((int) $correspondance[1]);

        if (! $demande || (int) $demande->id_etudiant !== (int) $etudiant->id_etudiant) {
            return back()->with('erreur', 'Aucune demande ne porte ce numéro.');
        }

        $erreurMotif = match ($donnees['motif']) {
            'refus' => $demande->statut === 'refusee'
                ? null
                : "Cette demande n'a pas été refusée.",
            'retard' => $demande->statut === 'en_attente' && $demande->date_demande->lte(now()->subDays(7))
                ? null
                : 'Un retard ne peut être signalé que pour une demande en attente depuis 7 jours ou plus.',
            'erreur' => $demande->statut === 'acceptee'
                ? null
                : "Une erreur ne peut être signalée que sur une demande acceptée.",
        };

        if ($erreurMotif) {
            return back()->with('erreur', $erreurMotif);
        }

        $dejaDeposee = Reclamation::where('num_demande', $demande->num_demande)
            ->where('motif', $donnees['motif'])
            ->exists();

        if ($dejaDeposee) {
            return back()->with('erreur', 'Vous avez déjà déposé une réclamation pour cette demande avec ce motif.');
        }

        // Pas de réclamation « erreur » si le document n'a jamais été envoyé avec succès
        if ($donnees['motif'] === 'erreur' && ! EnvoiDocument::where('num_demande', $demande->num_demande)->where('reussi', true)->exists()) {
            return back()->with('erreur', "Vous n'avez pas encore reçu ce document.");
        }

        $reclamation = Reclamation::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => $donnees['motif'],
            'description' => $donnees['motif'] === 'erreur' ? ($donnees['description'] ?? null) : null,
        ]);

        $reclamation->refresh();

        $emailEnvoye = app(MailService::class)->envoyer(
            $etudiant->email,
            'Réclamation enregistrée - ' . $reclamation->code,
            'emails.reclamation-enregistree',
            ['reclamation' => $reclamation]
        );

        $message = 'Votre réclamation a été enregistrée. Code de suivi : ' . $reclamation->code . '. ';
        $message .= $emailEnvoye
            ? "Un email de confirmation vous a été envoyé. La réponse de l'administrateur vous sera envoyée par email."
            : "L'email de confirmation n'a pas pu être envoyé : conservez bien ce code.";

        return redirect()->route('etudiant.reclamation')->with('succes', $message);
    }
}