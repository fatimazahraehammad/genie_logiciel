<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;

// Désactiver ou réactiver un employé (Fatima-Zahrae)
class EmployeStatutController extends Controller
{
    public function changer(Administrateur $employe)
    {
        // À coder
        return redirect()->route('admin.employes');
    }
}
