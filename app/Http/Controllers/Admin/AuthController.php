<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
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

        // Le login, le mot de passe ET le service doivent correspondre au même admin
        $ok = Auth::guard('admin')->attempt([
            'login' => $donnees['login'],
            'password' => $donnees['password'],
            'service' => $donnees['service'],
        ]);

        if (! $ok) {
            return back()
                ->withInput($request->only('login', 'service'))
                ->with('erreur', 'Login, mot de passe ou service incorrect.');
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}