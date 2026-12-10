<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Socle : aucune restriction pour l'instant (à ajouter dans le bloc "Accès et sécurité")
        return $next($request);
    }
}
