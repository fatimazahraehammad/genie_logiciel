<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Services\DocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class HistoriqueController extends Controller
{
    private const LIBELLES = [
        'attestation_scolarite' => 'Attestation de scolarité',
        'attestation_reussite'  => 'Attestation de réussite',
        'releve_notes'          => 'Relevé de notes',
        'convention_stage'      => 'Convention de stage',
    ];

    public function index(Request $request)
    {
        $service = auth('admin')->user()->service;

        $request->validate([
            'type'     => ['nullable', 'in:' . implode(',', array_keys(self::LIBELLES))],
            'statut'   => ['nullable', 'in:acceptee,refusee'],
            'du'       => ['nullable', 'date'],
            'au'       => ['nullable', 'date', 'after_or_equal:du'],
            'etudiant' => ['nullable', 'string', 'max:100'],
        ]);

        // Seulement les demandes traitées de CE service
        $query = Demande::duService($service)
            ->with('etudiant')
            ->whereIn('statut', ['acceptee', 'refusee']);

        if ($request->filled('type')) {
            $query->where('type_document', $request->type);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        // Période : sur la date de la demande
        if ($request->filled('du')) {
            $query->whereDate('date_demande', '>=', $request->du);
        }
        if ($request->filled('au')) {
            $query->whereDate('date_demande', '<=', $request->au);
        }

        // Étudiant : nom, prénom, "prénom nom" ou N° Apogée
        if ($request->filled('etudiant')) {
            $recherche = '%' . trim($request->etudiant) . '%';
            $query->whereHas('etudiant', function ($q) use ($recherche) {
                $q->where('nom', 'like', $recherche)
                  ->orWhere('prenom', 'like', $recherche)
                  ->orWhere('num_apogee', 'like', $recherche)
                  ->orWhereRaw("CONCAT(prenom, ' ', nom) like ?", [$recherche]);
            });
        }

        $demandes = $query
            ->orderByDesc('date_traitement')
            ->orderByDesc('date_demande')
            ->paginate(15)
            ->withQueryString();

        // Types proposés dans le filtre : ceux du service
        $types = collect(self::LIBELLES)->only(
            $service === 'stage'
                ? ['convention_stage']
                : ['attestation_scolarite', 'attestation_reussite', 'releve_notes']
        );

        return view('admin.historique', [
            'demandes' => $demandes,
            'types'    => $types,
            'libelles' => self::LIBELLES,
        ]);
    }

    // Ouvre le PDF dans le navigateur, avec les données actuelles
    public function apercu(Demande $demande)
    {
        $this->verifierService($demande);

        try {
            $pdf = app(DocumentPdfService::class)->generer($demande);
        } catch (Throwable $e) {
            Log::warning('Aperçu PDF impossible : ' . $e->getMessage());

            return redirect()
                ->route('admin.historique')
                ->with('erreur', 'Impossible de générer le document ' . $demande->code . '.');
        }

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $demande->code . '_' . $demande->type_document . '.pdf"',
        ]);
    }

    // Un admin ne peut ouvrir que les demandes de son service
    private function verifierService(Demande $demande): void
    {
        $service = auth('admin')->user()->service;

        abort_unless(
            Demande::duService($service)->whereKey($demande->getKey())->exists(),
            403,
            'Cette demande n’appartient pas à votre service.'
        );
    }
}