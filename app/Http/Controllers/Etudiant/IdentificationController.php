<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Etudiant;
use Illuminate\Http\Request;

class IdentificationController extends Controller
{
    public function index()
    {
        if (session()->has('etudiant_id')) {
            return redirect()->route('etudiant.accueil');
        }

        return view('etudiant.identification');
    }

    public function verifier(Request $request)
    {
        $etudiant = $this->chercherEtudiant($request);

        if (!$etudiant) {
            return back()->withInput()->with('erreur', $this->messageErreur());
        }

        session(['etudiant_id' => $etudiant->id_etudiant]);

        return redirect()->route('etudiant.accueil');
    }

    public function verifierAuto(Request $request)
    {
        $etudiant = $this->chercherEtudiant($request);

        if (!$etudiant) {
            return response()->json([
                'statut' => 'erreur',
                'message' => $this->messageErreur(),
            ], 422);
        }

        session(['etudiant_id' => $etudiant->id_etudiant]);

        return response()->json([
            'statut' => 'ok',
            'nom' => $etudiant->prenom . ' ' . $etudiant->nom,
        ]);
    }

    public function accueil()
    {
        if (!session()->has('etudiant_id')) {
            return redirect()->route('etudiant.identification');
        }

        $etudiant = Etudiant::find(session('etudiant_id'));

        if (!$etudiant) {
            session()->forget('etudiant_id');
            return redirect()->route('etudiant.identification');
        }

        return view('etudiant.accueil', compact('etudiant'));
    }

    private function chercherEtudiant(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'num_apogee' => 'required',
            'cin' => 'required',
        ], [
            'email.required' => 'L\'email institutionnel est obligatoire.',
            'email.email' => 'L\'email institutionnel n\'est pas valide.',
            'num_apogee.required' => 'Le N° Apogée est obligatoire.',
            'cin.required' => 'Le CIN est obligatoire.',
        ]);

        return Etudiant::where('email', trim($request->email))
            ->where('num_apogee', trim($request->num_apogee))
            ->where('cin', strtoupper(trim($request->cin)))
            ->first();
    }

    private function messageErreur()
    {
        return 'Identification impossible : l\'email, le N° Apogée et le CIN ne correspondent à aucun étudiant.';
    }
}