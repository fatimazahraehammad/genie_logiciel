@extends('layouts.admin')

@section('titre', 'Réclamation erreur')

@section('contenu')
    <h1 class="h3 mb-4">Réclamation « erreur »</h1>

    <p><a href="{{ route('admin.reclamations') }}">Retour aux réclamations</a></p>

    <div class="row">
        <div class="col-lg-8">
            @include('admin.partials.reclamation-erreur')
        </div>
    </div>
@endsection
