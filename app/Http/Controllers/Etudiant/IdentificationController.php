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

        $etudiant = Etudiant::where('email', trim($request->email))
            ->where('num_apogee', trim($request->num_apogee))
            ->where('cin', strtoupper(trim($request->cin)))
            ->first();

        if (!$etudiant) {
            return back()->withInput()
                ->with('erreur', 'Identification impossible : l\'email, le N° Apogée et le CIN ne correspondent à aucun étudiant.');
        }

        session(['etudiant_id' => $etudiant->id_etudiant]);

        return redirect()->route('etudiant.accueil');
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
}