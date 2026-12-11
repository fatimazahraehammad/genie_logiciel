@extends('layouts.admin')

@section('titre', 'Employés')

@push('styles')
    <link href="{{ asset('css/employes.css') }}" rel="stylesheet">
@endpush

@section('contenu')
    {{-- Boutons de filtre --}}
    <div class="chips emp-filtres mb-4">
        <a href="{{ route('admin.employes') }}"
           class="chip {{ in_array($service, ['scolarite', 'stage']) ? '' : 'is-active' }}">Tous les employés</a>
        <a href="{{ route('admin.employes', ['service' => 'scolarite']) }}"
           class="chip {{ $service === 'scolarite' ? 'is-active' : '' }}">Scolarité</a>
        <a href="{{ route('admin.employes', ['service' => 'stage']) }}"
           class="chip {{ $service === 'stage' ? 'is-active' : '' }}">Stage</a>
    </div>

    <div class="row g-4">
        {{-- Tableau des employés --}}
        <div class="col-xl-8">
            <x-carte>
                <div class="table-responsive">
                    <table class="table emp-table">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                <th>Login</th>
                                <th>Service</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($employes as $employe)
                            <tr class="{{ $employeAModifier && $employeAModifier->id_admin === $employe->id_admin ? 'emp-ligne-active' : '' }}">
                                <td><strong>{{ $employe->prenom }} {{ $employe->nom }}</strong></td>
                                <td>{{ $employe->login }}</td>
                                <td>{{ $employe->service === 'stage' ? 'Stage' : 'Scolarité' }}</td>
                                <td>
                                    @if ($employe->actif)
                                        <span class="pill pill-ok emp-badge">Actif</span>
                                    @else
                                        <span class="pill pill-wait emp-badge">Désactivé</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <x-bouton variante="outline" class="btn-sm"
                                            :href="route('admin.employes', ['service' => $service, 'modifier' => $employe->id_admin])">Modifier</x-bouton>

                                        <form method="POST" action="{{ route('admin.employes.statut', $employe->id_admin) }}">
                                            @csrf
                                            @method('PATCH')
                                            @if ($employe->actif)
                                                <x-bouton type="submit" variante="danger" class="btn-sm">Désactiver</x-bouton>
                                            @else
                                                <x-bouton type="submit" variante="success" class="btn-sm">Réactiver</x-bouton>
                                            @endif
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center muted">Aucun employé.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-carte>
        </div>

        {{-- Formulaire de Siham (ajout ou modification) --}}
        <div class="col-xl-4">
            @include('admin.employes.partials.formulaire', ['employe' => $employeAModifier ?? null])
        </div>
    </div>

    {{-- Fenêtre de confirmation de Fatima-Zahrae --}}
    @include('admin.employes.partials.confirmation')
@endsection