@extends('layouts.app')

@section('titre', 'Suivi')

@section('pleine-largeur', 'oui')

@push('styles')
    <link href="{{ asset('css/etudiant.css') }}" rel="stylesheet">
@endpush

@section('contenu')
    @php
        $estReclamation = $type == 'reclamation';
    @endphp

    @include('etudiant.partials.hero')
    @include('etudiant.partials.identification-carte', ['etudiant' => $etudiant])
    @include('etudiant.partials.options', ['etudiant' => $etudiant, 'actif' => $estReclamation ? 'suivi-reclamation' : 'suivi-demande'])

    <div class="container">
        <div class="suivi-grille">
            <div class="carte">
                <h3 class="carte__titre">{{ $estReclamation ? 'Suivre une réclamation' : 'Suivre une demande' }}</h3>

                <form method="POST" action="{{ route('etudiant.suivi.rechercher') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label">
                            {{ $estReclamation ? 'Code de la réclamation (reçu par email)' : 'Code de la demande (reçu par email)' }}
                        </label>
                        <input type="text" class="form-control" id="code" name="code"
                               value="{{ old('code', $code ?? '') }}"
                               placeholder="{{ $estReclamation ? 'REC-2026-0001' : 'DEM-2026-0001' }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Voir l'état</button>
                </form>
            </div>

            <div class="suivi-etat">
                <h3>{{ $estReclamation ? 'État de la réclamation' : 'État de la demande' }}</h3>

                @isset($objet)
                    <p class="suivi-etat__code">{{ $objet->code }}</p>

                    @if ($estReclamation)
                        <div class="etape"><span class="etape__icone">&#10003;</span> Réclamation enregistrée le {{ $objet->date_depot->format('d/m/Y') }}</div>

                        @if ($objet->statut == 'traitee')
                            <div class="etape"><span class="etape__icone">&#10003;</span> Réclamation traitée</div>
                            <div class="etape"><span class="etape__icone">&#10003;</span> Réponse envoyée par email</div>
                            @if ($objet->reponse)
                                <p class="etape__detail">{{ $objet->reponse }}</p>
                            @endif
                        @else
                            <div class="etape"><span class="etape__icone">&#9719;</span> En attente de traitement</div>
                            <div class="etape etape--attente"><span class="etape__icone">&#9993;</span> Réponse envoyée par email</div>
                        @endif
                    @else
                        <div class="etape"><span class="etape__icone">&#10003;</span> Demande enregistrée le {{ $objet->date_demande->format('d/m/Y') }}</div>

                        @if ($objet->statut == 'acceptee')
                            <div class="etape"><span class="etape__icone">&#10003;</span> Demande acceptée</div>
                            @if ($documentEnvoye)
                                <div class="etape"><span class="etape__icone">&#10003;</span> Document envoyé par email</div>
                            @else
                                <div class="etape etape--attente"><span class="etape__icone">&#9993;</span> Document envoyé par email</div>
                            @endif
                        @elseif ($objet->statut == 'refusee')
                            <div class="etape"><span class="etape__icone">&#10007;</span> Demande refusée</div>
                            <p class="etape__detail">Raison : {{ $objet->raison_refus }}</p>
                        @else
                            <div class="etape"><span class="etape__icone">&#9719;</span> En attente de traitement</div>
                            <div class="etape etape--attente"><span class="etape__icone">&#9993;</span> Document envoyé par email</div>
                        @endif
                    @endif
                @else
                    <div class="etape etape--attente"><span class="etape__icone">&#10003;</span> {{ $estReclamation ? 'Réclamation enregistrée' : 'Demande enregistrée' }}</div>
                    <div class="etape etape--attente"><span class="etape__icone">&#9719;</span> En attente de traitement</div>
                    <div class="etape etape--attente"><span class="etape__icone">&#9993;</span> {{ $estReclamation ? 'Réponse envoyée par email' : 'Document envoyé par email' }}</div>
                @endisset
            </div>
        </div>
    </div>
@endsection