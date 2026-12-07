<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EtudiantIdentifie
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('etudiant_id')) {
            return redirect()->route('etudiant.identification')
                ->with('erreur', 'Veuillez vous identifier d\'abord.');
        }

        return $next($request);
    }
}