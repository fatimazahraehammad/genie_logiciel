<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeFormController extends Controller
{
    public function store(Request $request)
    {
        $donnees = $request->validate(
            $this->regles(null),
            $this->messages()
        );

        $donnees['mot_de_passe'] = Hash::make($donnees['mot_de_passe']);

        Administrateur::create($donnees);

        return redirect()->route('admin.employes')->with('succes', 'Employé ajouté.');
    }

    public function update(Request $request, Administrateur $employe)
    {
        if ($employe->service === 'super_admin') {
            return redirect()->route('admin.employes')->with('erreur', 'Ce compte ne peut pas être modifié.');
        }

        $donnees = $request->validate(
            $this->regles($employe),
            $this->messages()
        );

        if (empty($donnees['mot_de_passe'])) {
            unset($donnees['mot_de_passe']);
        } else {
            $donnees['mot_de_passe'] = Hash::make($donnees['mot_de_passe']);
        }

        $employe->update($donnees);

        return redirect()->route('admin.employes')->with('succes', 'Employé modifié.');
    }

    private function regles(?Administrateur $employe)
    {
        $idIgnore = $employe ? $employe->id_admin : null;

        return [
            'nom'          => 'required|string|max:50',
            'prenom'       => 'required|string|max:50',
            'email'        => ['nullable', 'email', 'max:100', Rule::unique('administrateur', 'email')->ignore($idIgnore, 'id_admin')],
            'login'        => ['required', 'string', 'max:50', Rule::unique('administrateur', 'login')->ignore($idIgnore, 'id_admin')],
            'mot_de_passe' => $employe ? 'nullable|string|min:6' : 'required|string|min:6',
            'service'      => 'required|in:scolarite,stage',
        ];
    }

    private function messages()
    {
        return [
            'nom.required'          => 'Veuillez saisir le nom.',
            'prenom.required'       => 'Veuillez saisir le prénom.',
            'email.email'           => "L'email n'est pas valide.",
            'email.unique'          => 'Cet email est déjà utilisé.',
            'login.required'        => 'Veuillez saisir le login.',
            'login.unique'          => 'Ce login est déjà utilisé.',
            'mot_de_passe.required' => 'Veuillez saisir le mot de passe.',
            'mot_de_passe.min'      => 'Le mot de passe doit contenir au moins 6 caractères.',
            'service.required'      => 'Veuillez choisir un service.',
            'service.in'            => 'Le service doit être Scolarité ou Stage.',
        ];
    }
}