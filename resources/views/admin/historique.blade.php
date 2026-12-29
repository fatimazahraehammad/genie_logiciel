@extends('layouts.admin')

@section('titre', 'Historique')

@section('contenu')
    {{-- Filtres --}}
    <x-carte class="mb-4">
        <form method="GET" action="{{ route('admin.historique') }}">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="type">Type de document</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Tous les types</option>
                        @foreach ($types as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('type') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="statut">Statut</label>
                    <select class="form-select" id="statut" name="statut">
                        <option value="">Acceptée / Refusée</option>
                        <option value="acceptee" @selected(request('statut') === 'acceptee')>Acceptée</option>
                        <option value="refusee" @selected(request('statut') === 'refusee')>Refusée</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="du">Du</label>
                    <input type="date" class="form-control" id="du" name="du" value="{{ request('du') }}">
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="au">Au</label>
                    <input type="date" class="form-control" id="au" name="au" value="{{ request('au') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="etudiant">Étudiant</label>
                    <input type="text" class="form-control" id="etudiant" name="etudiant"
                           placeholder="Nom ou N° Apogée" value="{{ request('etudiant') }}">
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <x-bouton type="submit">Filtrer</x-bouton>
                <x-bouton variante="outline" :href="route('admin.historique')">Réinitialiser</x-bouton>
            </div>
        </form>
    </x-carte>

    {{-- Résultats --}}
    <x-carte>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Document</th>
                        <th>Demandé le</th>
                        <th>Traitement</th>
                        <th>Statut</th>
                        <th>Raison du refus</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($demandes as $d)
                    <tr>
                        <td>{{ $d->etudiant->prenom }} {{ $d->etudiant->nom }}</td>
                        <td>{{ $libelles[$d->type_document] ?? $d->type_document }}</td>
                        <td>{{ $d->date_demande->format('d/m/Y') }}</td>
                        <td>{{ $d->date_traitement ? $d->date_traitement->format('d/m/Y') : '—' }}</td>
                        <td><x-statut-badge :statut="$d->statut" /></td>
                        <td>{{ $d->raison_refus ?? '—' }}</td>
                        <td>
                            <a class="btn btn-outline btn-sm" target="_blank"
                               href="{{ route('admin.historique.apercu', $d) }}">Aperçu</a>
@if ($d->statut === 'acceptee')
    <button type="button" class="btn btn-primary btn-sm"
            onclick="document.getElementById('renvoi-{{ $d->num_demande }}').showModal()">Renvoyer</button>

    <dialog id="renvoi-{{ $d->num_demande }}" class="confirm">
        <h3>Renvoyer le document ?</h3>
        <p>{{ $d->code }} sera envoyé à {{ $d->etudiant->email }}.</p>
        <div class="confirm__actions">
            <form method="dialog">
                <button class="btn btn-outline btn-sm">Annuler</button>
            </form>
            <form method="POST" action="{{ route('admin.historique.renvoyer', $d) }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">Renvoyer</button>
            </form>
        </div>
    </dialog>
@endif                </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center muted">Aucune demande ne correspond à ces filtres.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $demandes->links('pagination::bootstrap-5') }}
    </x-carte>
@endsection