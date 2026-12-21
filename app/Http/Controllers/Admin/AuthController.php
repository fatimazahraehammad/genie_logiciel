<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        $admin = Auth::guard('admin')->user();

        // Déjà connecté (et compte actif) : on va directement à la bonne page
        if ($admin && $admin->actif) {
            return redirect()->route($this->destination($admin));
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $donnees = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'service' => ['required', 'in:scolarite,stage,super_admin'],
        ]);

        // Compte désactivé : on le dit seulement si le mot de passe est correct,
        
        $compte = Administrateur::where('login', $donnees['login'])
            ->where('service', $donnees['service'])
            ->first();

        if ($compte && ! $compte->actif && Hash::check($donnees['password'], $compte->mot_de_passe)) {
            return back()
                ->withInput($request->only('login', 'service'))
                ->with('erreur', 'Ce compte est désactivé. Contactez le Super admin.');
        }

        // Le login, le mot de passe, le service ET un compte actif doivent correspondre
        $ok = Auth::guard('admin')->attempt([
            'login' => $donnees['login'],
            'password' => $donnees['password'],
            'service' => $donnees['service'],
            'actif' => true,
        ]);

        if (! $ok) {
            return back()
                ->withInput($request->only('login', 'service'))
                ->with('erreur', 'Login, mot de passe ou service incorrect.');
        }

        $request->session()->regenerate();

        return redirect()->route($this->destination(Auth::guard('admin')->user()));
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /** Page d'accueil selon le rôle : dashboard du Super admin, ou dashboard du service pour les autres. */
    private function destination(Administrateur $admin): string
    {
        return $admin->service === 'super_admin' ? 'admin.superadmin.dashboard' : 'admin.dashboard';
    }
}