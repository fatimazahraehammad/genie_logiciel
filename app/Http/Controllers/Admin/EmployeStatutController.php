<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
class EmployeStatutController extends Controller
{
    public function changer(Administrateur $employe)
    {
        if ($employe->service === 'super_admin') {
            return redirect()->route('admin.employes')
                ->with('erreur', 'Le compte Super admin ne peut pas être désactivé.');
        }

        $employe->actif = ! $employe->actif;
        $employe->save();

        $nom = $employe->prenom . ' ' . $employe->nom;

        return redirect()->route('admin.employes')->with(
            'succes',
            $employe->actif
                ? "L'employé $nom a été réactivé."
                : "L'employé $nom a été désactivé."
        );
    }
}