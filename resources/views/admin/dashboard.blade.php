@extends('layouts.admin')

@section('titre', 'Dashboard')

@section('contenu')
    @php
        $total = max(1, $acceptees + $refusees + $enAttente);
        $a = round($acceptees / $total * 100);
        $r = $a + round($refusees / $total * 100);
        $documents = [
            'attestation_scolarite' => 'Attestation de scolarité',
            'attestation_reussite'  => 'Attestation de réussite',
            'releve_notes'          => 'Relevé de notes',
        ];
    @endphp

    <div class="dash">
        <div class="stat-grid">
            <div class="stat stat--ok"><span>Acceptées</span><div class="stat__value">{{ $acceptees }}</div></div>
            <div class="stat stat--ko"><span>Refusées</span><div class="stat__value">{{ $refusees }}</div></div>
            <div class="stat stat--wait"><span>En attente</span><div class="stat__value">{{ $enAttente }}</div></div>
        </div>

        <div class="stat-grid stat-grid--2">
            <div class="stat stat--late"><span>En retard (7 jours ou plus)</span><div class="stat__value">{{ $enRetard }}</div></div>
            <a class="stat stat--rec" href="{{ route('admin.reclamations') }}">
                <span>Réclamations à traiter</span>
                <div class="stat__value">{{ $reclamations }}</div>
                <span>Voir les réclamations →</span>
            </a>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <x-carte titre="Répartition" class="h-100">
                    <div class="donut" style="background: conic-gradient(#639922 0 {{ $a }}%, #E24B4A {{ $a }}% {{ $r }}%, #BA7517 {{ $r }}% 100%)"></div>
                    <p class="text-center muted mb-0">Vert : acceptées · Rouge : refusées · Orange : en attente</p>
                </x-carte>
            </div>
            <div class="col-lg-8">
                <x-carte titre="Demandes à traiter" class="h-100">
                    @forelse ($dernieres as $d)
                        <div class="todo">
                            <span>
                                {{ $d->etudiant->prenom }} {{ $d->etudiant->nom }} ·
                                @if ($d->type_document === 'convention_stage')
                                    Convention{{ $d->convention ? ' '.ucfirst($d->convention->type_stage) : '' }}
                                @else
                                    {{ $documents[$d->type_document] ?? $d->type_document }}
                                @endif
                            </span>
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.demandes', ['type' => $d->type_document, 'demande' => $d->num_demande]) }}">Traiter</a>
                        </div>
                    @empty
                        <p class="muted mb-0">Aucune demande en attente.</p>
                    @endforelse
                </x-carte>
            </div>
        </div>

        <x-carte :titre="$titreRepartition">
            @foreach ($repartition as $libelle => $nombre)
                <div class="bar-row">
                    <div class="bar-row__label"><span>{{ $libelle }}</span><span>{{ $nombre }}</span></div>
                    <div class="bar"><div class="bar__fill" style="width: {{ round($nombre / $maxRepartition * 100) }}%"></div></div>
                </div>
            @endforeach
        </x-carte>
    </div>
@endsection