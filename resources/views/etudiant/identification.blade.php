@extends('layouts.app')

@section('titre', 'Identification')

@section('pleine-largeur', 'oui')

@push('styles')
    <link href="{{ asset('css/etudiant.css') }}" rel="stylesheet">
@endpush

@section('contenu')
    @include('etudiant.partials.hero')
    @include('etudiant.partials.identification-carte', ['etudiant' => null])
    <div id="options-bloquees">
        @include('etudiant.partials.options', ['etudiant' => null])
    </div>
    <div id="options-ouvertes" hidden>
        @include('etudiant.partials.options', ['etudiant' => true])
    </div>
@endsection