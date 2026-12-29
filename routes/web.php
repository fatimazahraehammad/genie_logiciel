<?php

use App\Http\Middleware\AdminAuthenticate;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Etudiant\IdentificationController;
use App\Http\Controllers\Etudiant\DemandeController as EtudiantDemandeController;
use App\Http\Controllers\Etudiant\ReclamationController as EtudiantReclamationController;
use App\Http\Controllers\Etudiant\SuiviController;

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DemandeController as AdminDemandeController;
use App\Http\Controllers\Admin\HistoriqueController;
use App\Http\Controllers\Admin\EmployeController;
use App\Http\Controllers\Admin\EmployeFormController;
use App\Http\Controllers\Admin\EmployeStatutController;
use App\Http\Controllers\Admin\ReclamationController as AdminReclamationController;
use App\Http\Controllers\Admin\SuperAdminDashboardController;

Route::get('/', [IdentificationController::class, 'index'])->name('etudiant.identification');
Route::post('/identification', [IdentificationController::class, 'verifier'])->name('etudiant.verifier');
Route::post('/identification/auto', [IdentificationController::class, 'verifierAuto'])->name('etudiant.verifier.auto');
Route::get('/accueil', [IdentificationController::class, 'accueil'])->name('etudiant.accueil');

Route::middleware('etudiant.identifie')->group(function () {
    Route::get('/demande', [EtudiantDemandeController::class, 'create'])->name('etudiant.demande');
    Route::post('/demande', [EtudiantDemandeController::class, 'store'])->name('etudiant.demande.store');

    Route::get('/reclamation', [EtudiantReclamationController::class, 'create'])->name('etudiant.reclamation');
    Route::post('/reclamation', [EtudiantReclamationController::class, 'store'])->name('etudiant.reclamation.store');

    Route::get('/suivi', [SuiviController::class, 'index'])->name('etudiant.suivi');
    Route::post('/suivi', [SuiviController::class, 'rechercher'])->name('etudiant.suivi.rechercher');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(AdminAuthenticate::class)->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/demandes', [AdminDemandeController::class, 'index'])->name('demandes');
        Route::get('/demandes/{demande}/telecharger', [AdminDemandeController::class, 'telecharger'])->name('demandes.telecharger');
        Route::post('/demandes/{demande}/valider', [AdminDemandeController::class, 'valider'])->name('demandes.valider');
        Route::post('/demandes/{demande}/refuser', [AdminDemandeController::class, 'refuser'])->name('demandes.refuser');

        Route::get('/historique', [HistoriqueController::class, 'index'])->name('historique');
        Route::get('/historique/{demande}/apercu', [HistoriqueController::class, 'apercu'])->name('historique.apercu');
                Route::post('/historique/{demande}/renvoyer', [HistoriqueController::class, 'renvoyer'])->name('historique.renvoyer');
        Route::get('/reclamations', [AdminReclamationController::class, 'index'])->name('reclamations');
        Route::post('/reclamations/{reclamation}/repondre', [AdminReclamationController::class, 'repondre'])->name('reclamations.repondre');
        Route::post('/reclamations/{reclamation}/irrecevable', [AdminReclamationController::class, 'irrecevable'])->name('reclamations.irrecevable');
        Route::get('/reclamations/{reclamation}/apercu', [AdminReclamationController::class, 'apercu'])->name('reclamations.apercu');
        Route::post('/reclamations/{reclamation}/valider', [AdminReclamationController::class, 'valider'])->name('reclamations.valider');
        Route::post('/reclamations/{reclamation}/refuser', [AdminReclamationController::class, 'refuser'])->name('reclamations.refuser');

           // Dashboard et gestion des employés (Super admin)
        Route::middleware('super.admin')->group(function () {
            Route::get('/superadmin/dashboard', [SuperAdminDashboardController::class, 'index'])->name('superadmin.dashboard');
            Route::get('/employes', [EmployeController::class, 'index'])->name('employes');
            Route::post('/employes', [EmployeFormController::class, 'store'])->name('employes.store');
            Route::put('/employes/{employe}', [EmployeFormController::class, 'update'])->name('employes.update');
            Route::patch('/employes/{employe}/statut', [EmployeStatutController::class, 'changer'])->name('employes.statut');
        });
    });
});

Route::prefix('admin/reclamations/{id}/erreur')
    ->name('admin.reclamations.erreur')
    ->middleware(AdminAuthenticate::class)
    ->controller(\App\Http\Controllers\Admin\ReclamationErreurController::class)
    ->group(function () {
        Route::get('/', 'show');
        Route::get('/apercu', 'apercu')->name('.apercu');
        Route::post('/valider', 'valider')->name('.valider');
        Route::post('/refuser', 'refuser')->name('.refuser');
        Route::post('/aucune-erreur', 'aucuneErreur')->name('.aucune');
    });
