@extends('layouts.admin')

@section('titre', 'Dashboard')

@section('contenu')
    <div class="stat-grid">
        <div class="stat stat--ok">
            <div class="stat__head">
                <span>Acceptées</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#3f5e1f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $acceptees }}</div>
        </div>

        <div class="stat stat--ko">
            <div class="stat__head">
                <span>Refusées</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#9b1c1c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $refusees }}</div>
        </div>

        <div class="stat stat--wait">
            <div class="stat__head">
                <span>En attente</span>
                <span class="stat__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#5e4435" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
            <div class="stat__value">{{ $enAttente }}</div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <x-carte :titre="$titreRepartition" class="h-100">
                @foreach ($repartition as $libelle => $total)
                    <div class="bar-row">
                        <div class="bar-row__label">
                            <span>{{ $libelle }}</span>
                            <span>{{ $total }}</span>
                        </div>
                        <div class="bar">
                            <div class="bar__fill" style="width: {{ round($total / $maxRepartition * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </x-carte>
        </div>

        <div class="col-lg-7">
            <x-carte titre="Dernières demandes en attente" class="h-100">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>N°</th><th>Étudiant</th><th>Document</th><th>Date</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($dernieres as $d)
                            <tr>
                                <td class="code">{{ $d->code }}</td>
                                <td>{{ $d->etudiant->prenom }} {{ $d->etudiant->nom }}</td>
                                <td>
                                    @if ($d->type_document === 'convention_stage')
                                        Convention{{ $d->convention ? ' · '.ucfirst($d->convention->type_stage) : '' }}
                                    @else
{{ ['attestation_scolarite' => 'Attestation de scolarité', 'attestation_reussite' => 'Attestation de réussite', 'releve_notes' => 'Relevé de notes'][$d->type_document] ?? $d->type_document }}                                    @endif
                                </td>
                                <td>{{ $d->date_demande->format('d/m/Y') }}</td>
                                <td><x-statut-badge :statut="$d->statut" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center muted">Aucune demande en attente.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-carte>
        </div>
    </div>
@endsection