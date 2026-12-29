@extends('layouts.admin')

@section('titre', 'Réclamations')

@push('styles')
<style>
    .rec-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .rec-tab { padding: 7px 16px; border-radius: 999px; border: 1px solid #e3d6ca; background: #fff;
               color: #5b3f2c; font-weight: 600; font-size: .84rem; text-decoration: none; }
    .rec-tab:hover { background: #f3e8df; color: #5b3f2c; }
    .rec-tab.is-active { background: #7a5a40; border-color: #7a5a40; color: #fff; }
</style>
@endpush

@section('contenu')
    <h1 class="h3 mb-4">Réclamations</h1>

    @if($onglets)
        <nav class="rec-tabs">
            @foreach($onglets as $cle => $libelle)
                <a href="{{ route('admin.reclamations', ['type' => $cle]) }}"
                   class="rec-tab {{ $type === $cle ? 'is-active' : '' }}">{{ $libelle }}</a>
            @endforeach
        </nav>
    @endif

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
                            <td><a href="{{ route('admin.reclamations', array_filter(['type' => $type, 'id' => $r->num_reclamation])) }}">{{ $r->num_reclamation }}</a></td>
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

                    {{-- Vérifications automatiques (pas pour le motif erreur) --}}
                    @if($selection->motif !== 'erreur')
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
                    @endif

                    @php
                        $retardJustifie = $selection->motif === 'retard' && $verification['ok'];
                    @endphp

                    @if($selection->statut === 'traitee')
                        <p class="text-muted">Déjà traitée.</p>
                        <p><strong>Réponse :</strong> {{ $selection->reponse }}</p>
                    @elseif($selection->motif === 'erreur')
                        @includeIf('admin.partials.reclamation-erreur')
                    @elseif($retardJustifie)
                        {{-- Retard : aperçu puis Valider / Refuser --}}
                        <p class="fw-semibold mb-1">Aperçu du document</p>
                        <iframe src="{{ route('admin.reclamations.apercu', $selection->num_reclamation) }}"
                                title="Aperçu du document" class="w-100 border rounded" style="height: 420px;"></iframe>
                        <p class="small">
                            <a href="{{ route('admin.reclamations.apercu', $selection->num_reclamation) }}" target="_blank">Ouvrir dans un nouvel onglet</a>
                        </p>

                        <form method="POST" action="{{ route('admin.reclamations.valider', $selection->num_reclamation) }}">
                            @csrf
                            <button type="button" class="btn btn-success"
                                    onclick="document.getElementById('dialog-valider').showModal()">Valider</button>

                            <dialog id="dialog-valider" class="border-0 rounded-4 shadow p-4 bg-white"
                                    aria-labelledby="titre-valider" style="max-width: 420px; color: #2b1a10;">
                                <h2 id="titre-valider" class="h5 fw-bold" style="color: #5b3f2c;">Valider cette demande ?</h2>
                                <p class="mb-4">Le document sera envoyé par email à l'étudiant.</p>
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" class="btn rounded-3" style="border: 1px solid #d9cabc; color: #5b3f2c;"
                                            onclick="this.closest('dialog').close()">Annuler</button>
                                    <button type="submit" class="btn btn-success rounded-3"
                                            style="background: #4b7a24; border-color: #4b7a24;">Valider et envoyer</button>
                                </div>
                            </dialog>
                        </form>

                        <form method="POST" action="{{ route('admin.reclamations.refuser', $selection->num_reclamation) }}" class="mt-3">
                            @csrf
                            <label class="form-label fw-semibold" for="raison_refus">Raison du refus (obligatoire)</label>
                            <textarea id="raison_refus" name="raison_refus" rows="2" maxlength="255" required
                                      class="form-control">{{ old('raison_refus') }}</textarea>
                            <button class="btn btn-danger mt-2">Refuser</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.reclamations.repondre', $selection->num_reclamation) }}">
                            @csrf
                            <label class="form-label fw-semibold">Réponse à l'étudiant</label>
                            <textarea name="reponse" rows="4" class="form-control @error('reponse') is-invalid @enderror">{{ old('reponse') }}</textarea>
                            @error('reponse') <div class="invalid-feedback">{{ $message }}</div> @enderror

                            <button class="btn btn-primary mt-2">Répondre par email</button>
                        </form>

                        <form method="POST" action="{{ route('admin.reclamations.irrecevable', $selection->num_reclamation) }}" class="mt-3">
                            @csrf
                            <label class="form-label fw-semibold" for="raison">Raison de l'irrecevabilité (obligatoire)</label>
                            <textarea id="raison" name="raison" rows="2" maxlength="255" required
                                      class="form-control">{{ old('raison') }}</textarea>
                            <button class="btn btn-outline-secondary mt-2">Réclamation irrecevable</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection