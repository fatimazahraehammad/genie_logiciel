<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        // Seul le Super admin accède à la gestion des employés
        if (! $admin || $admin->service !== 'super_admin') {
            abort(403, 'Accès réservé au Super admin.');
        }

        return $next($request);
    }
}