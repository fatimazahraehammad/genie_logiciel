<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        // Pas connecté
        if (! $admin) {
            return redirect()->route('admin.login');
        }

        // Compte désactivé (même s'il était déjà connecté) : déconnexion immédiate
        if (! $admin->actif) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->with('erreur', 'Votre compte a été désactivé. Contactez le Super admin.');
        }

              // Le Super admin n'a accès qu'à son dashboard, à la gestion des employés et à la déconnexion
        if ($admin->service === 'super_admin' && ! $request->routeIs('admin.superadmin*', 'admin.employes*', 'admin.logout')) {
            abort(403, 'Le Super admin gère seulement les employés.');
        }

        return $next($request);
    }
}