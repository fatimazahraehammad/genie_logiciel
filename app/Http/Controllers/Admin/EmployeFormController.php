<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use Illuminate\Http\Request;

// Ajout et modification d'un employé (Siham)
class EmployeFormController extends Controller
{
    public function store(Request $request)
    {
        // À coder
        return redirect()->route('admin.employes');
    }

    public function update(Request $request, Administrateur $employe)
    {
        // À coder
        return redirect()->route('admin.employes');
    }
}
