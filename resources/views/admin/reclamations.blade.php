@extends('layouts.admin')

@section('titre', 'Réclamations')

@section('contenu')
    <h1 class="h3 mb-4">Réclamations</h1>

    @if(session('succes')) <div class="alert alert-success">{{ session('succes') }}</div> @endif
    @if(session('erreur')) <div class="alert alert-danger">{{ session('erreur') }}</div> @endif

    <div class="row g-4">
        {{-- Colonne gauche : liste --}}
        <div class="col-lg-5">
            <div class="card p-3">
                <h2 class="h5">Réclamations reçues</h2>
                <table class="table align-middle">
                    <thead>
                        <tr><th>N°</th><th>Étudiant</th><th>Motif</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                    @forelse($reclamations as $r)
                        <tr class="{{ $selection && $selection->num_reclamation === $r->num_reclamation ? 'table-active' : '' }}">
                            <td><a href="{{ route('admin.reclamations', ['id' => $r->num_reclamation]) }}">{{ $r->num_reclamation }}</a></td>
                            <td>{{ $r->etudiant->prenom }} {{ $r->etudiant->nom }}</td>
                            <td>{{ ucfirst($r->motif) }}</td>
                            <td>
                                @if($r->statut === 'traitee')
                                    <span class="badge bg-success">Traitée</span>
                                @else
                                    <span class="badge bg-warning text-dark">En attente</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Aucune réclamation.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Colonne droite : détail --}}
        <div class="col-lg-7">
            @if($selection)
                <div class="card p-3">
                    <div class="d-flex justify-content-between">
                        <h2 class="h5">Réclamation {{ $selection->num_reclamation }}</h2>
                        <span class="badge bg-secondary">{{ ucfirst($selection->motif) }}</span>
                    </div>
                    <p class="text-muted small">
                        {{ $selection->etudiant->prenom }} {{ $selection->etudiant->nom }}
                        · Demande {{ $selection->num_demande }}
                        · déposée le {{ $selection->date_depot->format('d/m/Y') }}
                    </p>

                    @if($selection->description)
                        <p><strong>Description :</strong> {{ $selection->description }}</p>
                    @endif

                    {{-- Vérifications automatiques --}}
                    <div class="p-3 mb-3 rounded bg-light">
                        @foreach($verification['etapes'] as $etape)
                            <div class="{{ $etape['ok'] ? 'text-success' : 'text-danger' }}">
                                {{ $etape['ok'] ? '✓' : '✗' }} {{ $etape['texte'] }}
                            </div>
                        @endforeach
                        <div class="fw-semibold mt-2 {{ $verification['ok'] ? 'text-success' : 'text-danger' }}">
                            {{ $verification['conclusion'] }}
                        </div>
                    </div>

                    @if($selection->statut === 'traitee')
                        <p class="text-muted">Déjà traitée.</p>
                        <p><strong>Réponse :</strong> {{ $selection->reponse }}</p>
                    @else
                        <form method="POST" action="{{ route('admin.reclamations.repondre', $selection->num_reclamation) }}">
                            @csrf
                            <label class="form-label fw-semibold">Réponse à l'étudiant</label>
                            <textarea name="reponse" rows="4" class="form-control @error('reponse') is-invalid @enderror">{{ old('reponse') }}</textarea>
                            @error('reponse') <div class="invalid-feedback">{{ $message }}</div> @enderror

                            @if($verification['document_corrige'])
                                <div class="form-check my-2">
                                    <input class="form-check-input" type="checkbox" name="document_corrige" value="1" id="doc">
                                    <label class="form-check-label" for="doc">Joindre le document corrigé</label>
                                </div>
                            @endif

                            <button class="btn btn-primary mt-2">Répondre par email</button>
                        </form>

                        <form method="POST" action="{{ route('admin.reclamations.irrecevable', $selection->num_reclamation) }}" class="mt-2">
                            @csrf
                            <button class="btn btn-outline-secondary">Réclamation irrecevable</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection