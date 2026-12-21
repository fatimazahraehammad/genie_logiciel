@extends('layouts.admin')

@section('titre', 'Dashboard')

@push('styles')
    <link href="{{ asset('css/employes.css') }}" rel="stylesheet">
    <link href="{{ asset('css/superadmin-dashboard.css') }}" rel="stylesheet">
@endpush

@section('contenu')
    {{-- Alerte : un service sans aucun employé actif --}}
    @foreach ($servicesSansEmploye as $nomService)
        <div class="sa-alerte">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
            <span>Le service <strong>{{ $nomService }}</strong> n'a aucun employé actif : ses demandes ne seront traitées par personne.</span>
            <a href="{{ route('admin.employes') }}">Gérer les employés</a>
        </div>
    @endforeach

    {{-- 1. Cartes de chiffres --}}
    <div class="sa-stats">
        <div class="stat stat--wait">
            <div class="stat__head">
                <span>Total employés</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#5e4435" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $totalEmployes }}</div>
        </div>

        <div class="stat stat--ok">
            <div class="stat__head">
                <span>Employés actifs</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#3f5e1f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $employesActifs }}</div>
        </div>

        <div class="stat stat--ko">
            <div class="stat__head">
                <span>Employés désactivés</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#9b1c1c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $employesDesactives }}</div>
        </div>

        <div class="stat stat--blanc">
            <div class="stat__head"><span>Employés par service</span></div>
            <div>
                @foreach ($parService as $service)
                    <div class="sa-service-ligne">
                        <span>{{ $service['libelle'] }} <small>{{ $service['actifs'] }} {{ $service['actifs'] > 1 ? 'actifs' : 'actif' }}</small></span>
                        <strong>{{ $service['total'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 2. Aperçu global (lecture seule) --}}
    <div class="carte mb-4">
        <div class="sa-entete">
            <h3 class="carte__titre">Aperçu global</h3>
            <span class="tag">Lecture seule · tous services confondus</span>
        </div>
        <div class="sa-global">
            <div class="sa-global__item sa-global__item--wait"><span>Demandes en attente</span><strong>{{ $enAttente }}</strong></div>
            <div class="sa-global__item sa-global__item--ok"><span>Demandes acceptées</span><strong>{{ $acceptees }}</strong></div>
            <div class="sa-global__item sa-global__item--ko"><span>Demandes refusées</span><strong>{{ $refusees }}</strong></div>
            <div class="sa-global__item sa-global__item--wait"><span>Réclamations en attente</span><strong>{{ $reclamationsEnAttente }}</strong></div>
        </div>
    </div>

    {{-- 3. Graphiques --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="carte h-100">
                <h3 class="carte__titre">Demandes par service</h3>
                <div class="sa-graphique"><canvas id="graphe-services"></canvas></div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="carte h-100">
                <h3 class="carte__titre">Demandes par mois</h3>
                <div class="sa-graphique"><canvas id="graphe-mois"></canvas></div>
            </div>
        </div>
    </div>

    {{-- 4. Listes courtes --}}
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="carte sa-liste h-100">
                <div class="sa-entete">
                    <h3 class="carte__titre">Derniers employés ajoutés ou modifiés</h3>
                    <a href="{{ route('admin.employes') }}" class="sa-lien">Voir tous →</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Employé</th><th>Service</th><th>Statut</th><th>Mis à jour</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($derniersEmployes as $employe)
                            <tr>
                                <td><strong>{{ $employe->prenom }} {{ $employe->nom }}</strong><br><small>{{ $employe->login }}</small></td>
                                <td>{{ $employe->service === 'stage' ? 'Stage' : 'Scolarité' }}</td>
                                <td>
                                    @if ($employe->actif)
                                        <span class="pill pill-ok emp-badge">Actif</span>
                                    @else
                                        <span class="pill pill-wait emp-badge">Désactivé</span>
                                    @endif
                                </td>
                                <td>{{ ($employe->updated_at ?? $employe->created_at)?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center muted">Aucun employé pour le moment.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="carte sa-liste h-100">
                <div class="sa-entete">
                    <h3 class="carte__titre">Employés désactivés</h3>
                    <span class="pill pill-ko">{{ $employesDesactivesListe->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <tbody>
                        @forelse ($employesDesactivesListe as $employe)
                            <tr>
                                <td><strong>{{ $employe->prenom }} {{ $employe->nom }}</strong><br><small>{{ $employe->service === 'stage' ? 'Stage' : 'Scolarité' }}</small></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.employes.statut', $employe->id_admin) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="retour" value="dashboard">
                                        <x-bouton type="submit" variante="success" class="btn-sm">Réactiver</x-bouton>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-center muted">Aucun employé désactivé.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    var brun = '#7a5b45', sable = '#d9bfa3', texte = '#4a3a30', grille = '#eadfd2';
    Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
    Chart.defaults.color = texte;

    // Demandes par service
    new Chart(document.getElementById('graphe-services'), {
        type: 'doughnut',
        data: {
            labels: @json(array_keys($demandesParService)),
            datasets: [{ data: @json(array_values($demandesParService)), backgroundColor: [brun, sable], borderWidth: 0 }]
        },
        options: {
            maintainAspectRatio: false, cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } }
        }
    });

    // Demandes par mois
    new Chart(document.getElementById('graphe-mois'), {
        type: 'bar',
        data: {
            labels: @json(array_keys($demandesParMois)),
            datasets: [{ label: 'Demandes', data: @json(array_values($demandesParMois)), backgroundColor: brun, borderRadius: 10, maxBarThickness: 56 }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grille }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
</script>
@endpush