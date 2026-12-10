@extends('layouts.admin')

@section('titre', 'Employés')

@section('contenu')
    {{-- Liste et filtres (Sihame) --}}

    {{-- $employeAModifier : l'employé de ?modifier={id}, vide pour un ajout.
         Nom différent de $employe pour ne pas le mélanger avec la boucle de la liste. --}}
    @include('admin.employes.partials.formulaire', ['employe' => $employeAModifier ?? null])

    @include('admin.employes.partials.confirmation')
@endsection
