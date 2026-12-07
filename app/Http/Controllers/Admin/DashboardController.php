<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConventionStage;
use App\Models\Demande;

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

        // 4 dernières demandes en attente
        $dernieres = Demande::duService($service)
            ->with(['etudiant', 'convention'])
            ->where('statut', 'en_attente')
            ->orderByDesc('date_demande')
            ->limit(4)
            ->get();

        return view('admin.dashboard', compact(
            'acceptees', 'refusees', 'enAttente',
            'titreRepartition', 'repartition', 'maxRepartition', 'dernieres'
        ));
    }
}