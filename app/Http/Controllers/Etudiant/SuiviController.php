<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\EnvoiDocument;
use App\Models\Etudiant;
use App\Models\Reclamation;
use Illuminate\Http\Request;

class SuiviController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type') == 'reclamation' ? 'reclamation' : 'demande';
        $etudiant = Etudiant::find(session('etudiant_id'));

        return view('etudiant.suivi', compact('type', 'etudiant'));
    }

    public function rechercher(Request $request)
    {
        $request->validate([
            'code' => 'required',
        ], [
            'code.required' => 'Veuillez saisir un code.',
        ]);

        $code = strtoupper(trim($request->code));
        $objet = null;
        $type = str_starts_with($code, 'REC') ? 'reclamation' : 'demande';

        if (preg_match('/^(DEM|REC)-(\d{4})-(\d+)$/', $code, $morceaux)) {
            $numero = (int) $morceaux[3];

            if ($morceaux[1] == 'DEM') {
                $objet = Demande::where('num_demande', $numero)
                    ->where('id_etudiant', session('etudiant_id'))
                    ->first();
            } else {
                $objet = Reclamation::where('num_reclamation', $numero)
                    ->where('id_etudiant', session('etudiant_id'))
                    ->first();
            }

            if ($objet && $objet->code != $code) {
                $objet = null;
            }
        }

        if (!$objet) {
            return back()->withInput()->with('erreur', 'Code invalide.');
        }

        $etudiant = Etudiant::find(session('etudiant_id'));

        $documentEnvoye = $objet instanceof Demande
            && EnvoiDocument::where('num_demande', $objet->num_demande)->where('reussi', true)->exists();

        return view('etudiant.suivi', compact('type', 'objet', 'code', 'etudiant', 'documentEnvoye'));
    }
}