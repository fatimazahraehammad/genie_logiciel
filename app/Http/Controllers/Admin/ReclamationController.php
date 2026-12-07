<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReclamationRepondue;
use App\Models\Reclamation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ReclamationController extends Controller
{
    public function index(Request $request)
    {
        $reclamations = $this->reclamationsDuService()->get();

        $selection = $request->filled('id')
            ? $reclamations->firstWhere('num_reclamation', (int) $request->query('id'))
            : $reclamations->first();

        $verification = $selection ? $this->verifier($selection) : null;

        return view('admin.reclamations', compact('reclamations', 'selection', 'verification'));
    }

    public function repondre(Request $request, int $id)
    {
        $request->validate(['reponse' => 'required|string']);

        $reclamation = $this->reclamationsDuService()
            ->where('num_reclamation', $id)->firstOrFail();

        if ($reclamation->statut === 'traitee') {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        $verification = $this->verifier($reclamation);
        $avecDoc = $request->boolean('document_corrige') && $verification['document_corrige'];

        $reclamation->update([
            'statut'       => 'traitee',
            'reponse'      => $request->reponse,
            'date_reponse' => now(),
            'id_admin'     => auth('admin')->id(), // à adapter au guard d'Ahlame
        ]);

        Mail::to($reclamation->etudiant->email)
            ->send(new ReclamationRepondue($reclamation, $avecDoc));

        return redirect()->route('admin.reclamations')->with('succes', 'Réponse envoyée.');
    }

    public function irrecevable(int $id)
    {
        $reclamation = $this->reclamationsDuService()
            ->where('num_reclamation', $id)->firstOrFail();

        if ($reclamation->statut === 'traitee') {
            return back()->with('erreur', 'Cette réclamation est déjà traitée.');
        }

        $reclamation->update([
            'statut'       => 'traitee',
            'reponse'      => 'Votre réclamation est irrecevable.',
            'date_reponse' => now(),
            'id_admin'     => auth('admin')->id(),
        ]);

        Mail::to($reclamation->etudiant->email)
            ->send(new ReclamationRepondue($reclamation, false));

        return redirect()->route('admin.reclamations')->with('succes', 'Réclamation marquée irrecevable.');
    }

    // Le SEUL endroit où on filtre par service
    private function reclamationsDuService()
    {
        $query = Reclamation::with(['etudiant', 'demande'])
            ->orderByRaw("statut = 'traitee'")
            ->orderByDesc('date_depot');

        // TODO (quand Ahlame a fusionné duService) :
        // $service = auth('admin')->user()->service;
        // $query->whereHas('demande', fn ($q) => $q->duService($service));

        return $query;
    }

    private function verifier(Reclamation $reclamation): array
    {
        $demande = $reclamation->demande;
        $etapes = [];

        $appartient = $demande && (int) $demande->id_etudiant === (int) $reclamation->id_etudiant;
        $etapes[] = [
            'texte' => $appartient ? 'La demande appartient bien à cet étudiant' : "La demande n'appartient pas à cet étudiant",
            'ok' => $appartient,
        ];

        if (! $appartient) {
            return ['etapes' => $etapes, 'conclusion' => 'Réclamation irrecevable', 'ok' => false, 'document_corrige' => false];
        }

        if ($reclamation->motif === 'retard') {
            $justifiee = $demande->statut === 'en_attente' && $demande->date_demande->lte(now()->subDays(7));
            $etapes[] = [
                'texte' => $justifiee ? 'Demande en attente depuis 7 jours ou plus' : "La demande a moins de 7 jours ou n'est plus en attente",
                'ok' => $justifiee,
            ];
            return [
                'etapes' => $etapes,
                'conclusion' => $justifiee ? 'Réclamation justifiée : traiter la demande' : "Réclamation non justifiée : un retard ne peut être signalé qu'après 7 jours",
                'ok' => $justifiee,
                'document_corrige' => false,
            ];
        }

        if ($reclamation->motif === 'refus') {
            $refusee = $demande->statut === 'refusee';
            $etapes[] = [
                'texte' => $refusee ? 'La demande a bien été refusée' : "La demande n'a pas été refusée",
                'ok' => $refusee,
            ];
            return [
                'etapes' => $etapes,
                'conclusion' => $refusee
                    ? 'Rappeler la raison du refus : ' . ($demande->raison_refus ?? 'non précisée')
                    : "Anomalie : la demande n'a pas été refusée, la prendre en compte",
                'ok' => $refusee,
                'document_corrige' => false,
            ];
        }

        // motif = erreur
        $acceptee = $demande->statut === 'acceptee';
        $etapes[] = [
            'texte' => $acceptee ? 'La demande est acceptée : un document a été envoyé' : "La demande n'est pas acceptée : aucun document n'a été envoyé",
            'ok' => $acceptee,
        ];
        if ($acceptee) {
            $etapes[] = ['texte' => 'Document à comparer aux données de la base', 'ok' => true];
        }
        return [
            'etapes' => $etapes,
            'conclusion' => $acceptee
                ? "Si l'erreur est confirmée, joindre le document corrigé ; sinon répondre que le document est conforme"
                : 'Aucun document à corriger',
            'ok' => $acceptee,
            'document_corrige' => $acceptee,
        ];
    }
}