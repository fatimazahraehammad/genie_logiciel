<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;

// Liste des employés (Sihame)
class EmployeController extends Controller
{
    public function index(Request $request)
    {
        // le filtre vient de l'adresse : ?service=scolarite ou ?service=stage
        $service = $request->query('service');

        // on ne montre jamais le compte Super admin
        $requete = Administrateur::where('service', '!=', 'super_admin');

        if (in_array($service, ['scolarite', 'stage'])) {
            $requete->where('service', $service);
        }

        $employes = $requete->orderBy('nom')->get();

        // employé à modifier (?modifier=3), vide pour un ajout
        $employeAModifier = null;
        if ($request->filled('modifier')) {
            $employeAModifier = Administrateur::where('service', '!=', 'super_admin')
                ->find($request->query('modifier'));
        }

        return view('admin.employes.index', compact('employes', 'service', 'employeAModifier'));
    }
}