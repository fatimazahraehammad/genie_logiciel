<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConventionStage;
use App\Models\Demande;
use App\Models\Reclamation;
class DashboardController extends Controller
{
    public function index()
    {
        $service = auth('admin')->user()->service;

        // Compteurs du service
        $acceptees = Demande::duService($service)->where('statut', 'acceptee')->count();
        $refusees  = Demande::duService($service)->where('statut', 'refusee')->count();
        $enAttente = Demande::duService($service)->where('statut', 'en_attente')->count();

        // Répartition : par type de stage (service stage) ou par type de document (scolarité)
        if ($service === 'stage') {
            $titreRepartition = 'Demandes par type de stage';
            $compte = ConventionStage::whereHas('demande', fn ($q) => $q->duService('stage'))
                ->selectRaw('type_stage, COUNT(*) as total')
                ->groupBy('type_stage')
                ->pluck('total', 'type_stage');

            $repartition = [
                'PFE'        => $compte['PFE'] ?? 0,
                'PFA'        => $compte['PFA'] ?? 0,
                'Initiation' => $compte['initiation'] ?? 0,
                'Autre'      => $compte['autre'] ?? 0,
            ];
        } else {
            $titreRepartition = 'Demandes par type de document';
            $compte = Demande::duService('scolarite')
                ->selectRaw('type_document, COUNT(*) as total')
                ->groupBy('type_document')
                ->pluck('total', 'type_document');

            $repartition = [
                'Attestation de scolarité' => $compte['attestation_scolarite'] ?? 0,
                'Relevé de notes'          => $compte['releve_notes'] ?? 0,
                'Attestation de réussite'  => $compte['attestation_reussite'] ?? 0,
            ];
        }

        $maxRepartition = max(1, max($repartition));
        // Les 4 demandes en attente les plus anciennes (priorité)
        $dernieres = Demande::duService($service)
            ->with(['etudiant', 'convention'])
            ->where('statut', 'en_attente')
            ->orderBy('date_demande')
            ->limit(4)
            ->get();

        $enRetard = Demande::duService($service)
            ->where('statut', 'en_attente')
            ->whereDate('date_demande', '<=', today()->subDays(7))
            ->count();

        $reclamations = Reclamation::where('statut', '!=', 'traitee')
            ->whereHas('demande', fn ($q) => $q->duService($service))
            ->count();

        return view('admin.dashboard', compact(
            'acceptees', 'refusees', 'enAttente', 'enRetard', 'reclamations',
            'titreRepartition', 'repartition', 'maxRepartition', 'dernieres'
        ));
    }
}