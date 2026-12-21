<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;

class EmployeStatutController extends Controller
{
    public function changer(Request $request, Administrateur $employe)
    {
        // Le bouton « Réactiver » du dashboard envoie retour=dashboard pour revenir sur le dashboard
        $retour = $request->input('retour') === 'dashboard'
            ? 'admin.superadmin.dashboard'
            : 'admin.employes';

        if ($employe->service === 'super_admin') {
            return redirect()->route($retour)
                ->with('erreur', 'Le compte Super admin ne peut pas être désactivé.');
        }

        $employe->actif = ! $employe->actif;
        $employe->save();

        $nom = $employe->prenom . ' ' . $employe->nom;

        return redirect()->route($retour)->with(
            'succes',
            $employe->actif
                ? "L'employé $nom a été réactivé."
                : "L'employé $nom a été désactivé."
        );
    }
}