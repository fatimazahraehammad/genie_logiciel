<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $request->session()->forget('etudiant_id');

        $admin = Auth::guard('admin')->user();

        if ($admin && $admin->actif) {
            return redirect()->route($this->destination($admin));
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->session()->forget('etudiant_id');

        $donnees = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $compte = Administrateur::where('login', $donnees['login'])->first();

        if ($compte && ! $compte->actif && Hash::check($donnees['password'], $compte->mot_de_passe)) {
            return back()
                ->withInput($request->only('login'))
                ->with('erreur', 'Ce compte est désactivé. Contactez le Super admin.');
        }

        $ok = Auth::guard('admin')->attempt([
            'login' => $donnees['login'],
            'password' => $donnees['password'],
            'actif' => true,
        ]);

        if (! $ok) {
            return back()
                ->withInput($request->only('login'))
                ->with('erreur', 'Login ou mot de passe incorrect.');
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