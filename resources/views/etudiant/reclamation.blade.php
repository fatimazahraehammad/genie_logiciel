@extends('layouts.app')

@section('titre', 'Faire une réclamation')

@section('pleine-largeur', 'oui')

@push('styles')
    <link href="{{ asset('css/etudiant.css') }}" rel="stylesheet">
@endpush

@section('contenu')
@include('etudiant.partials.hero')
@include('etudiant.partials.identification-carte', ['etudiant' => $etudiant])
@include('etudiant.partials.options', ['etudiant' => $etudiant, 'actif' => 'reclamation'])

<div class="container mt-4 mb-5" id="ma-section">
@php
    $motifs = [
        'retard' => ['Retard', 'En attente depuis 7 jours ou plus'],
        'refus' => ['Refus', 'Demande refusée'],
        'erreur' => ['Erreur', 'Demande acceptée, document erroné'],
    ];
    $motifChoisi = old('motif', 'retard');
@endphp

<x-carte titre="Faire une réclamation">
    <x-erreurs />

    <form method="POST" action="{{ route('etudiant.reclamation.store') }}" novalidate>
        @csrf

        <div class="mb-3" style="max-width: 420px;">
            <label class="form-label" for="numero_demande">Numéro de la demande</label>
            <input type="text" class="form-control" id="numero_demande" name="numero_demande"
                   value="{{ old('numero_demande') }}" placeholder="DEM-2026-0148" maxlength="30" required>
        </div>

        <div class="mb-3">
            <span class="form-label d-block">Motif</span>
            <div class="chips">
                @foreach ($motifs as $valeur => [$titre, $detail])
                    <label class="chip chip--stack {{ $motifChoisi === $valeur ? 'is-active' : '' }}" data-motif>
                        <input type="radio" name="motif" value="{{ $valeur }}" class="visually-hidden"
                               @checked($motifChoisi === $valeur)>
                        <span>{{ $titre }}</span>
                        <small>{{ $detail }}</small>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="mb-4" id="bloc-description" hidden>
            <label class="form-label" for="description">Description de l'erreur (facultatif)</label>
            <textarea class="form-control" id="description" name="description" rows="4" maxlength="500">{{ old('description') }}</textarea>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <span class="muted">La réponse de l'administrateur vous est envoyée par email.</span>
            <x-bouton type="submit">Envoyer la réclamation</x-bouton>
        </div>
    </form>
</x-carte>
</div>
@endsection

@push('scripts')
@unless (session('succes') || session('erreur') || $errors->any())
<script>
    document.getElementById('ma-section').scrollIntoView();
</script>
@endunless
<script>
    (function () {
        var motifs = document.querySelectorAll('[data-motif]');
        var bloc = document.getElementById('bloc-description');
        var champ = document.getElementById('description');

        function maj() {
            var choisi = document.querySelector('input[name="motif"]:checked');
            var erreur = choisi && choisi.value === 'erreur';
            bloc.hidden = !erreur;
            champ.disabled = !erreur;
            motifs.forEach(function (m) {
                m.classList.toggle('is-active', m.querySelector('input').checked);
            });
        }

        motifs.forEach(function (m) {
            m.querySelector('input').addEventListener('change', maj);
        });

        maj();
    })();
</script>
@endpush
