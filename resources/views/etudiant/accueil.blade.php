@extends('layouts.app')

@section('titre', 'Accueil')

@section('pleine-largeur', 'oui')

@push('styles')
    <link href="{{ asset('css/etudiant.css') }}" rel="stylesheet">
@endpush

@section('contenu')
    @include('etudiant.partials.hero')
    @include('etudiant.partials.identification-carte', ['etudiant' => $etudiant])
    @include('etudiant.partials.options', ['etudiant' => $etudiant])
@endsection