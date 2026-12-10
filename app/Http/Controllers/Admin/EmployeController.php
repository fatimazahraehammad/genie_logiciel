<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

// Liste des employés (Sihame)
class EmployeController extends Controller
{
    public function index()
    {
        return view('admin.employes.index');
    }
}
