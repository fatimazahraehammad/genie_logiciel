@extends('layouts.admin')

@section('titre', 'Demandes')

@push('styles')
<style>
    /* ---------- Messages ---------- */
    .dm-flash { border-radius: 12px; padding: 9px 16px; margin-bottom: 12px; font-weight: 500; font-size: .88rem; }
    .dm-flash--ok   { background: #e3ecd6; color: #2f5a14; }
    .dm-flash--ko   { background: #fde6e6; color: #9b1c1c; }
    .dm-flash--warn { background: #fdf0d5; color: #7a5300; }

    /* ---------- Onglets ---------- */
    .dm-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .dm-tab { padding: 7px 16px; border-radius: 999px; border: 1px solid #e3d6ca; background: #fff;
              color: #5b3f2c; font-weight: 600; font-size: .84rem; text-decoration: none; }
    .dm-tab:hover { background: #f3e8df; color: #5b3f2c; }
    .dm-tab.is-active { background: #7a5a40; border-color: #7a5a40; color: #fff; }
    .dm-tab.is-active.dm-tab--stage { background: #5a4331; border-color: #5a4331; }

    /* ---------- Grille : tableau à gauche, détail à droite ---------- */
    .dm-grid { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(250px, 1fr); gap: 18px; align-items: start; }

    .dm-card { background: #fff; border-radius: 20px; padding: 18px 20px; box-shadow: 0 6px 24px rgba(90, 60, 40, .08); }
    .dm-card + .dm-card { margin-top: 14px; }
    .dm-card h2 { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1.1rem; margin: 0 0 10px; color: #2b1a10; }

    /* ---------- Tableau compact ---------- */
    .dm-table-wrap { overflow-x: auto; }
    .dm-table { width: 100%; border-collapse: collapse; }
    .dm-table th { font-size: .66rem; letter-spacing: .05em; text-transform: uppercase; color: #7a5a40;
                   text-align: left; padding: 8px 8px; border-bottom: 1px solid #ecdfd3; }
    .dm-table td { padding: 10px 8px; border-bottom: 1px solid #f1e8df; vertical-align: middle; font-size: .82rem; line-height: 1.3; }
    .dm-table tr.is-selected td { background: #fbf5ef; }
    .dm-table tr:last-child td { border-bottom: 0; }
    .dm-code { font-weight: 700; color: #2b1a10; text-decoration: none; white-space: nowrap; }
    .dm-code:hover { text-decoration: underline; color: #2b1a10; }

    .dm-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: .7rem; font-weight: 700;
                line-height: 1.2; white-space: nowrap; }
    .dm-badge--en_attente { background: #e8ddd1; color: #6b4a2f; }
    .dm-badge--acceptee   { background: #e3ecd6; color: #2f5a14; }
    .dm-badge--refusee    { background: #fde0e0; color: #9b1c1c; }

    .dm-actions { display: flex; flex-direction: column; gap: 5px; align-items: flex-start; }
    .dm-actions form { margin: 0; }
    .dm-btn { display: inline-block; border-radius: 8px; padding: 5px 12px; font-weight: 700; font-size: .76rem;
              border: 1px solid transparent; text-decoration: none; cursor: pointer; line-height: 1.2; white-space: nowrap; }
    .dm-btn--ghost  { background: #fff; border-color: #d9cabc; color: #2b1a10; }
    .dm-btn--ghost:hover { background: #f6eee7; color: #2b1a10; }
    .dm-btn--valider { background: #4b7a24; color: #fff; }
    .dm-btn--valider:hover { background: #3f6720; color: #fff; }
    .dm-btn--refuser { background: #b3261e; color: #fff; }
    .dm-btn--refuser:hover { background: #9b1f18; color: #fff; }
    .dm-btn--grand { padding: 9px 18px; font-size: .84rem; border-radius: 12px; }
    .dm-nomod { color: #7a6a5e; font-size: .8rem; }
    .dm-vide { text-align: center; color: #7a6a5e; padding: 20px 0; font-size: .85rem; }

    /* ---------- Détail ---------- */
    .dm-detail { display: grid; grid-template-columns: auto 1fr; gap: 5px 14px; margin: 0 0 10px; font-size: .84rem; }
    .dm-detail dt { color: #7a5a40; font-weight: 600; }
    .dm-detail dd { margin: 0; color: #2b1a10; }

    .dm-cond { display: block; border-radius: 999px; padding: 5px 12px; font-size: .76rem; font-weight: 600; margin-top: 6px; }
    .dm-cond--ok { background: #e3ecd6; color: #2f5a14; }
    .dm-cond--ko { background: #fde0e0; color: #9b1c1c; }

    .dm-label { display: block; font-weight: 700; font-size: .84rem; margin-bottom: 6px; color: #2b1a10; }
    .dm-textarea { width: 100%; min-height: 80px; border: 1px solid #e0d3c8; border-radius: 12px; padding: 10px 12px;
                   font-family: inherit; font-size: .86rem; resize: none; }
    .dm-textarea:focus { outline: 2px solid #c9ab92; border-color: #c9ab92; }
    .dm-aide { color: #7a6a5e; font-size: .78rem; margin: 8px 0 12px; }

    /* =====================================================================
       Page FIXE (écrans larges) : plus de défilement de toute la page.
       Seuls les panneaux défilent au besoin, de façon discrète.
       ===================================================================== */
    @media (min-width: 961px) {
        html, body { height: 100%; overflow: hidden; }

        .admin-shell   { height: 100vh; min-height: 0; grid-template-columns: 200px minmax(0, 1fr); }
        .admin-sidebar { height: 100vh; padding: 16px 12px; gap: 14px; }
        .admin-sidebar .service-tag { padding: 9px 12px; font-size: 13px; }
        .admin-sidebar .side-nav a  { padding: 10px 12px; font-size: 14px; }
        .admin-sidebar .side-user   { padding: 12px; }
        .admin-sidebar .side-user strong { font-size: 15px; margin-bottom: 8px; }

        .admin-main { height: 100vh; overflow: hidden; display: flex; flex-direction: column; padding: 16px 24px; }
        .admin-main > * { flex: none; }
        .admin-banner { padding: 14px 24px; margin-bottom: 14px; border-radius: 20px; }
        .admin-banner h1 { font-size: 24px; margin-bottom: 2px; }
        .admin-banner p { font-size: 13px; }
        .admin-banner__tag { padding: 7px 16px; font-size: 13px; }

        .dm-grid { flex: 1 1 auto; min-height: 0; grid-template-rows: minmax(0, 1fr); }
        .dm-grid > section,
        .dm-grid > aside { align-self: start; max-height: 100%; overflow-y: auto; scrollbar-width: thin; }
        .dm-grid > section { overflow-x: auto; }
    }

    /* Petits écrans : la page redevient normale */
    @media (max-width: 960px) {
        .dm-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('contenu')

    @if (session('adm_ok'))   <div class="dm-flash dm-flash--ok">{{ session('adm_ok') }}</div> @endif
    @if (session('adm_ko'))   <div class="dm-flash dm-flash--ko">{{ session('adm_ko') }}</div> @endif
    @if (session('adm_warn')) <div class="dm-flash dm-flash--warn">{{ session('adm_warn') }}</div> @endif

    {{-- Onglets par type de document --}}
    <nav class="dm-tabs">
        @foreach ($onglets as $cle => $libelle)
            <a href="{{ route('admin.demandes', ['type' => $cle]) }}"
               class="dm-tab {{ $type === $cle ? 'is-active' : '' }} {{ $estStage ? 'dm-tab--stage' : '' }}">
                {{ $libelle }}
            </a>
        @endforeach
    </nav>

    <div class="dm-grid">

        {{-- Tableau des demandes --}}
        <section class="dm-card">
            <div class="dm-table-wrap">
                <table class="dm-table">
                    <thead>
                    <tr>
                        <th>N°</th>
                        <th>Étudiant</th>
                        @if ($estStage)
                            <th>Entreprise</th>
                            <th>Type</th>
                        @else
                            <th>N° Apogée</th>
                            <th>Année</th>
                        @endif
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($demandes as $d)
                        @php
                            $lien = route('admin.demandes', ['type' => $type, 'demande' => $d->num_demande]);
                            $typeStage = $d->convention
                                ? ($d->convention->type_stage === 'autre'
                                    ? ($d->convention->type_stage_autre ?: 'Autre')
                                    : ($d->convention->type_stage === 'initiation' ? 'Initiation' : $d->convention->type_stage))
                                : '—';
                        @endphp
                        <tr class="{{ $selection && $selection->num_demande === $d->num_demande ? 'is-selected' : '' }}">
                            <td><a class="dm-code" href="{{ $lien }}">{{ $d->code }}</a></td>
                            <td>{{ $d->etudiant->prenom }} {{ $d->etudiant->nom }}</td>
                            @if ($estStage)
                                <td>{{ $d->convention->entreprise_nom ?? '—' }}</td>
                                <td>{{ $typeStage }}</td>
                            @else
                                <td>{{ $d->etudiant->num_apogee }}</td>
                                <td>{{ $d->annee_universitaire ?? '—' }}</td>
                            @endif
                            <td>
                                <span class="dm-badge dm-badge--{{ $d->statut }}">
                                    {{ ['en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée'][$d->statut] ?? $d->statut }}
                                </span>
                            </td>
                            <td>
                                @if ($d->statut === 'en_attente')
                                    <div class="dm-actions">
                                        <a class="dm-btn dm-btn--ghost" href="{{ route('admin.demandes.telecharger', $d->num_demande) }}">
                                            ⬇ Télécharger
                                        </a>
                                        <form method="POST" action="{{ route('admin.demandes.valider', $d->num_demande) }}"
                                              onsubmit="return confirm('Valider cette demande et envoyer le document à l’étudiant ?')">
                                            @csrf
                                            <button type="submit" class="dm-btn dm-btn--valider">Valider</button>
                                        </form>
                                        <a class="dm-btn dm-btn--refuser" href="{{ $lien }}#refus">Refuser</a>
                                    </div>
                                @else
                                    <span class="dm-nomod">Non modifiable</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="dm-vide">Aucune demande pour ce type de document.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Colonne de droite : détail + refus --}}
        <aside>
            <section class="dm-card">
                <h2>Détail de la demande</h2>

                @if ($selection)
                    <dl class="dm-detail">
                        <dt>Demande</dt>
                        <dd>{{ $selection->code }}</dd>

                        <dt>Étudiant</dt>
                        <dd>{{ $selection->etudiant->prenom }} {{ $selection->etudiant->nom }}</dd>

                        @if ($estStage && $selection->convention)
                            @php $c = $selection->convention; @endphp
                            <dt>Entreprise</dt>
                            <dd>{{ $c->entreprise_nom }}, {{ $c->entreprise_adresse }}</dd>
                            <dt>Tuteur</dt>
                            <dd>{{ $c->tuteur_nom }}, {{ $c->tuteur_fonction }}</dd>
                            <dt>Sujet</dt>
                            <dd>{{ $c->sujet_stage }}</dd>
                            <dt>Type</dt>
                            <dd>{{ $c->type_stage === 'autre' ? ($c->type_stage_autre ?: 'Autre') : ($c->type_stage === 'initiation' ? 'Initiation' : $c->type_stage) }}</dd>
                            <dt>Dates</dt>
                            <dd>{{ $c->date_debut->format('d/m/Y') }} → {{ $c->date_fin->format('d/m/Y') }}</dd>
                            <dt>Encadrant</dt>
                            <dd>{{ $c->encadrant_pedagogique }}</dd>
                        @else
                            <dt>Année</dt>
                            <dd>{{ $selection->annee_universitaire ?? '—' }}</dd>
                            @if ($selection->diplome_niveau)
                                <dt>Niveau</dt>
                                <dd>{{ $selection->diplome_niveau }}</dd>
                            @endif
                            @if ($selection->semestre)
                                <dt>Semestre</dt>
                                <dd>{{ $selection->semestre }}</dd>
                            @endif
                        @endif

                        <dt>Demandée le</dt>
                        <dd>{{ $selection->date_demande->format('d/m/Y') }}</dd>

                        @if ($selection->statut === 'refusee' && $selection->raison_refus)
                            <dt>Raison</dt>
                            <dd>{{ $selection->raison_refus }}</dd>
                        @endif
                    </dl>

                    @foreach ($conditions as $ligne)
                        <span class="dm-cond {{ $ligne['ok'] ? 'dm-cond--ok' : 'dm-cond--ko' }}">
                            {{ $ligne['texte'] }} {{ $ligne['ok'] ? '✓' : '✗' }}
                        </span>
                    @endforeach
                @else
                    <p class="dm-vide">Sélectionnez une demande.</p>
                @endif
            </section>

            <section class="dm-card" id="refus">
                <h2>Refuser une demande</h2>

                @if ($selection && $selection->statut === 'en_attente')
                    <form method="POST" action="{{ route('admin.demandes.refuser', $selection->num_demande) }}">
                        @csrf
                        <label class="dm-label" for="raison_refus">Raison du refus (obligatoire)</label>
                        <textarea id="raison_refus" name="raison_refus" class="dm-textarea" maxlength="255" required>{{ old('raison_refus') }}</textarea>
                        <p class="dm-aide">Une demande acceptée ou refusée ne peut plus être modifiée.</p>
                        <button type="submit" class="dm-btn dm-btn--refuser dm-btn--grand">Confirmer le refus</button>
                    </form>
                @else
                    <p class="dm-aide">
                        @if ($selection)
                            Cette demande est déjà traitée : elle n’est plus modifiable.
                        @else
                            Aucune demande sélectionnée.
                        @endif
                    </p>
                @endif
            </section>
        </aside>
    </div>
@endsection