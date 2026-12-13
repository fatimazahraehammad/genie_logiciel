<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Mail\ReclamationEnregistree;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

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

        // Une demande inconnue ou qui appartient à un autre étudiant est refusée (même message : on ne révèle rien)
        if (! $demande || (int) $demande->id_etudiant !== (int) $etudiant->id_etudiant) {
            return back()->withInput()->with('erreur', 'Aucune demande ne porte ce numéro.');
        }

        $reclamation = Reclamation::create([
            'id_etudiant' => $etudiant->id_etudiant,
            'num_demande' => $demande->num_demande,
            'motif' => $donnees['motif'],
            'description' => $donnees['motif'] === 'erreur' ? ($donnees['description'] ?? null) : null,
        ]);

        $reclamation->refresh();

        $emailEnvoye = true;

        try {
            Mail::to($etudiant->email)->send(new ReclamationEnregistree($reclamation));
        } catch (\Throwable $e) {
            report($e);
            $emailEnvoye = false;
        }

        $message = 'Votre réclamation a été enregistrée. Code de suivi : ' . $reclamation->code . '. ';
        $message .= $emailEnvoye
            ? "Un email de confirmation vous a été envoyé. La réponse de l'administrateur vous sera envoyée par email."
            : "L'email de confirmation n'a pas pu être envoyé : conservez bien ce code.";

        return redirect()->route('etudiant.reclamation')->with('succes', $message);
    }
}
