@php
    $analyse = app(\App\Services\CorrectionDocumentService::class)->analyser($selection);
    $etat = $analyse['etat'];
    $demande = $analyse['demande'];
    $numero = $selection->num_reclamation;
@endphp

<div class="card p-3">
    <div class="d-flex justify-content-between">
        <h2 class="h5">Réclamation {{ $numero }}</h2>
        <span class="badge bg-secondary">Erreur</span>
    </div>
    <p class="text-muted small">
        {{ $selection->etudiant->prenom }} {{ $selection->etudiant->nom }}
        · Demande {{ $demande->code }}
        · déposée le {{ $selection->date_depot->format('d/m/Y') }}
    </p>

    @if ($selection->description)
        <p><strong>Message de l’étudiant :</strong> {{ $selection->description }}</p>
    @endif

    @if ($selection->statut === 'traitee')
        <p class="text-muted">Déjà traitée.</p>
        <p><strong>Réponse :</strong> {{ $selection->reponse }}</p>
    @else
        @if ($etat === 'sans_envoi')
            <div class="alert alert-warning">Aucun document envoyé avec succès : comparaison impossible.</div>
        @else
            @if ($etat === 'different')
                <div class="alert alert-info">Les données ont changé depuis l’envoi. Voici le document corrigé.</div>
            @else
                <div class="alert alert-success">Aucune différence entre le document envoyé et les données actuelles.</div>
            @endif

            @if ($etat === 'different' && ! $analyse['permis'])
                <div class="alert alert-danger">
                    Attention : les conditions de ce document ne sont plus remplies. Si vous validez, l’étudiant recevra le document avec l’avertissement rouge.
                </div>
            @endif

            <iframe src="{{ route('admin.reclamations.erreur.apercu', $numero) }}" title="Aperçu du document"
                    class="w-100 border rounded mb-2" style="height: 480px;"></iframe>
            <p>
                <a href="{{ route('admin.reclamations.erreur.apercu', $numero) }}" target="_blank" rel="noopener">Ouvrir l’aperçu dans un nouvel onglet</a>
            </p>
        @endif

        @if ($etat === 'identique')
            <form method="POST" action="{{ route('admin.reclamations.erreur.aucune', $numero) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Aucune erreur trouvée</button>
            </form>
        @else
            @if ($etat === 'different')
                <form method="POST" action="{{ route('admin.reclamations.erreur.valider', $numero) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-success">Valider</button>
                </form>
            @endif

            <form method="POST" action="{{ route('admin.reclamations.erreur.refuser', $numero) }}">
                @csrf
                <label class="form-label fw-semibold" for="raison">Raison du refus</label>
                <textarea id="raison" name="raison" rows="3" maxlength="500" required class="form-control mb-2">{{ old('raison') }}</textarea>
                <button type="submit" class="btn btn-danger">Refuser</button>
            </form>
        @endif
    @endif
</div>
