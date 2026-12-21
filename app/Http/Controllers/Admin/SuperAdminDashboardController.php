<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Reclamation;
use Illuminate\Support\Carbon;

// Dashboard du Super admin : comptes des employés + aperçu global en lecture seule (Sihame)
class SuperAdminDashboardController extends Controller
{
    private const SERVICES = ['scolarite' => 'Scolarité', 'stage' => 'Stage'];

    private const MOIS = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

    public function index()
    {
        // on ne compte jamais le compte Super admin
        $employes = Administrateur::where('service', '!=', 'super_admin');

        // Chiffres par service : total et actifs
        $parService = [];
        foreach (self::SERVICES as $cle => $libelle) {
            $parService[$cle] = [
                'libelle' => $libelle,
                'total' => (clone $employes)->where('service', $cle)->count(),
                'actifs' => (clone $employes)->where('service', $cle)->where('actif', true)->count(),
            ];
        }

        // Alerte : un service sans aucun employé actif ne traite plus ses demandes
        $servicesSansEmploye = collect($parService)
            ->filter(fn ($s) => $s['actifs'] === 0)
            ->pluck('libelle')
            ->values()
            ->all();

        $demandesParService = [
            'Scolarité' => Demande::duService('scolarite')->count(),
            'Stage' => Demande::duService('stage')->count(),
        ];

        return view('admin.superadmin.dashboard', [
            'totalEmployes' => (clone $employes)->count(),
            'employesActifs' => (clone $employes)->where('actif', true)->count(),
            'employesDesactives' => (clone $employes)->where('actif', false)->count(),
            'parService' => $parService,
            'servicesSansEmploye' => $servicesSansEmploye,

            // Aperçu global (lecture seule), tous services confondus
            'enAttente' => Demande::where('statut', 'en_attente')->count(),
            'acceptees' => Demande::where('statut', 'acceptee')->count(),
            'refusees' => Demande::where('statut', 'refusee')->count(),
            'reclamationsEnAttente' => Reclamation::where('statut', 'en_attente_traitement')->count(),

            // Graphiques
            'demandesParService' => $demandesParService,
            'demandesParMois' => $this->demandesParMois(),

            // Listes courtes
            'derniersEmployes' => (clone $employes)
                ->orderByDesc('updated_at')
                ->orderByDesc('id_admin')
                ->limit(5)
                ->get(),
            'employesDesactivesListe' => (clone $employes)
                ->where('actif', false)
                ->orderBy('nom')
                ->get(),
        ]);
    }

    /** Nombre de demandes des 6 derniers mois (le mois en cours compris), mois vides à 0. */
    private function demandesParMois(): array
    {
        $debut = Carbon::now()->startOfMonth()->subMonths(5);

        $totaux = Demande::where('date_demande', '>=', $debut)
            ->pluck('date_demande')
            ->countBy(fn ($date) => $date->format('Y-m'));

        $mois = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $debut->copy()->addMonths($i);
            $mois[self::MOIS[$m->month - 1]] = $totaux->get($m->format('Y-m'), 0);
        }

        return $mois;
    }
}