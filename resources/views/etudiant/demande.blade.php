@extends('layouts.app')

@section('titre', 'Demander un document')

@section('pleine-largeur', 'oui')

@push('styles')
    <link href="{{ asset('css/etudiant.css') }}" rel="stylesheet">
@endpush

@section('contenu')
@include('etudiant.partials.hero')
@include('etudiant.partials.identification-carte', ['etudiant' => $etudiant])
@include('etudiant.partials.options', ['etudiant' => $etudiant, 'actif' => 'demande'])

<div class="container mt-4 mb-5" id="ma-section">
@php
    $documents = [
        'attestation_scolarite' => ['Attestation de scolarité', 'Service scolarité'],
        'attestation_reussite' => ['Attestation de réussite', 'Service scolarité'],
        'releve_notes' => ['Relevé de notes', 'Service scolarité'],
        'convention_stage' => ['Convention de stage', 'Service stage'],
    ];
    $typeChoisi = old('type_document');
    $anneeReussite = $typeChoisi === 'attestation_reussite' ? old('annee_universitaire') : null;
    $anneeReleve = $typeChoisi === 'releve_notes' ? old('annee_universitaire') : null;
    $typeStageChoisi = old('type_stage', 'PFE');
    $libellesStage = ['PFE' => 'PFE', 'PFA' => 'PFA', 'initiation' => "Stage d'initiation", 'autre' => 'Autre (à préciser)'];
@endphp

<h2 class="section-titre">Quel document vous faut-il ?</h2>

<form method="POST" action="{{ route('etudiant.demande.store') }}" id="form-demande" novalidate>
    @csrf

    <div class="option-grid mb-4">
        @foreach ($documents as $valeur => [$titre, $service])
            <label class="option {{ $typeChoisi === $valeur ? 'is-selected' : '' }}" data-option>
                <input type="radio" name="type_document" value="{{ $valeur }}" class="visually-hidden"
                       @checked($typeChoisi === $valeur)>
                <span class="option__check">&#10003;</span>
                <span class="option__title">{{ $titre }}</span>
                <span class="option__desc">{{ $service }}</span>
            </label>
        @endforeach
    </div>

    <x-erreurs />

    <div data-section="attestation_scolarite" class="carte mb-4" hidden>
        <h3 class="carte__titre">Attestation de scolarité</h3>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="annee_scolarite">Année universitaire</label>
                <select class="form-select" id="annee_scolarite" name="annee_universitaire">
                    @foreach ($annees as $annee)
                        <option value="{{ $annee }}" @selected(old('annee_universitaire', $anneeCourante) === $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div data-section="attestation_reussite" class="carte mb-4" hidden>
        <h3 class="carte__titre">Attestation de réussite</h3>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="annee_reussite">Année universitaire</label>
                <select class="form-select" id="annee_reussite" name="annee_universitaire">
                    <option value="" @selected(! $anneeReussite)>Choisissez une année</option>
                    @foreach ($annees as $annee)
                        <option value="{{ $annee }}" @selected($anneeReussite === $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="niveau_reussite">Niveau</label>
                <select class="form-select" id="niveau_reussite" name="diplome_niveau">
                    <option value="">Choisissez un niveau</option>
                    @foreach ($niveauxValides as $inscription)
                        <option value="{{ $inscription->diplome_niveau }}" data-annee="{{ $inscription->annee_universitaire }}" @selected($anneeReussite === $inscription->annee_universitaire && old('diplome_niveau') === $inscription->diplome_niveau)>{{ $inscription->diplome_niveau }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div data-section="releve_notes" class="carte mb-4" hidden>
        <h3 class="carte__titre">Relevé de notes</h3>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="annee_releve">Année universitaire</label>
                <select class="form-select" id="annee_releve" name="annee_universitaire">
                    <option value="" @selected(! $anneeReleve)>Choisissez une année</option>
                    @foreach ($annees as $annee)
                        <option value="{{ $annee }}" @selected($anneeReleve === $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="semestre_releve">Semestre</label>
                <select class="form-select" id="semestre_releve" name="semestre">
                    <option value="">Choisissez un semestre</option>
                    @foreach ($semestresAvecNotes as $note)
                        <option value="{{ $note->semestre }}" data-annee="{{ $note->annee_universitaire }}" @selected($anneeReleve === $note->annee_universitaire && old('semestre') === $note->semestre)>{{ $note->semestre }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div data-section="convention_stage" class="carte mb-4" hidden>
        <h3 class="carte__titre">Informations sur le stage</h3>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="entreprise_nom">Entreprise (nom)</label>
                <input type="text" class="form-control" id="entreprise_nom" name="entreprise_nom" value="{{ old('entreprise_nom') }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="entreprise_adresse">Entreprise (adresse)</label>
                <input type="text" class="form-control" id="entreprise_adresse" name="entreprise_adresse" value="{{ old('entreprise_adresse') }}" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tuteur_nom">Tuteur (nom)</label>
                <input type="text" class="form-control" id="tuteur_nom" name="tuteur_nom" value="{{ old('tuteur_nom') }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tuteur_fonction">Tuteur (fonction)</label>
                <input type="text" class="form-control" id="tuteur_fonction" name="tuteur_fonction" value="{{ old('tuteur_fonction') }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tuteur_email">Tuteur (email)</label>
                <input type="email" class="form-control" id="tuteur_email" name="tuteur_email" value="{{ old('tuteur_email') }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="encadrant_pedagogique">Encadrant pédagogique</label>
                <input type="text" class="form-control" id="encadrant_pedagogique" name="encadrant_pedagogique" value="{{ old('encadrant_pedagogique') }}" maxlength="100">
            </div>
            <div class="col-12">
                <label class="form-label" for="sujet_stage">Sujet du stage</label>
                <input type="text" class="form-control" id="sujet_stage" name="sujet_stage" value="{{ old('sujet_stage') }}" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="date_debut">Date de début</label>
                <input type="date" class="form-control" id="date_debut" name="date_debut" value="{{ old('date_debut') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="date_fin">Date de fin</label>
                <input type="date" class="form-control" id="date_fin" name="date_fin" value="{{ old('date_fin') }}">
            </div>
            <div class="col-12">
                <span class="form-label d-block">Type de stage</span>
                <div class="chips">
                    @foreach ($typesStage as $typeStage)
                        <label class="chip {{ $typeStageChoisi === $typeStage ? 'is-active' : '' }}" data-chip>
                            <input type="radio" name="type_stage" value="{{ $typeStage }}" class="visually-hidden"
                                   @checked($typeStageChoisi === $typeStage)>
                            {{ $libellesStage[$typeStage] }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="col-12" id="bloc-type-autre" hidden>
                <label class="form-label" for="type_stage_autre">Précisez le type de stage</label>
                <input type="text" class="form-control" id="type_stage_autre" name="type_stage_autre" value="{{ old('type_stage_autre') }}" maxlength="100">
            </div>
        </div>
    </div>

    <div id="pied-formulaire" class="d-flex justify-content-between align-items-center flex-wrap gap-3" hidden>
        <span class="muted" id="resume-document"></span>
        <x-bouton type="submit">Envoyer la demande</x-bouton>
    </div>
</form>
</div>
@endsection

@push('scripts')
@unless (session('succes') || session('erreur') || $errors->any())
<script>
    document.getElementById('ma-section').scrollIntoView();
</script>
@endunless
<script>
    (function () {
        var services = {
            attestation_scolarite: 'Service scolarité',
            attestation_reussite: 'Service scolarité',
            releve_notes: 'Service scolarité',
            convention_stage: 'Service stage'
        };
        var noms = {
            attestation_scolarite: 'Attestation de scolarité',
            attestation_reussite: 'Attestation de réussite',
            releve_notes: 'Relevé de notes',
            convention_stage: 'Convention de stage'
        };
        var options = document.querySelectorAll('[data-option]');
        var sections = document.querySelectorAll('[data-section]');
        var pied = document.getElementById('pied-formulaire');
        var resume = document.getElementById('resume-document');
        var blocAutre = document.getElementById('bloc-type-autre');
        var champAutre = document.getElementById('type_stage_autre');
        var chips = document.querySelectorAll('[data-chip]');

        function afficher(type) {
            options.forEach(function (o) {
                var actif = o.querySelector('input').value === type;
                o.classList.toggle('is-selected', actif);
            });
            sections.forEach(function (s) {
                var actif = s.getAttribute('data-section') === type;
                s.hidden = !actif;
                s.querySelectorAll('input, select, textarea').forEach(function (champ) {
                    champ.disabled = !actif;
                });
            });
            if (type) {
                pied.hidden = false;
                resume.textContent = 'Document : ' + noms[type] + ' · ' + services[type] + ' · Délai : 7 jours maximum · Réception : par email';
            } else {
                pied.hidden = true;
            }
            majTypeAutre(type);
        }

        function majTypeAutre(type) {
            var choisi = document.querySelector('input[name="type_stage"]:checked');
            var visible = type === 'convention_stage' && choisi && choisi.value === 'autre';
            blocAutre.hidden = !visible;
            champAutre.disabled = !visible;
            chips.forEach(function (c) {
                c.classList.toggle('is-active', c.querySelector('input').checked);
            });
        }

        function lierAnnee(idAnnee, idListe, texteChoix, texteVide) {
            var annee = document.getElementById(idAnnee);
            var liste = document.getElementById(idListe);
            var choixVide = liste.options[0];
            var choix = Array.from(liste.querySelectorAll('option[data-annee]'));

            function mettreAJour() {
                var choisi = liste.selectedOptions[0];
                var visibles = choix.filter(function (option) {
                    return option.dataset.annee === annee.value;
                });

                liste.replaceChildren(choixVide, ...visibles);

                if (!annee.value) {
                    choixVide.textContent = "Choisissez d'abord une année";
                } else if (visibles.length === 0) {
                    choixVide.textContent = texteVide;
                } else {
                    choixVide.textContent = texteChoix;
                }

                (visibles.includes(choisi) ? choisi : choixVide).selected = true;
            }

            annee.addEventListener('change', mettreAJour);
            mettreAJour();
        }

        lierAnnee('annee_reussite', 'niveau_reussite', 'Choisissez un niveau', 'Aucun niveau validé pour cette année');
        lierAnnee('annee_releve', 'semestre_releve', 'Choisissez un semestre', 'Aucune note pour cette année');

        options.forEach(function (o) {
            o.querySelector('input').addEventListener('change', function () {
                afficher(this.value);
            });
        });

        chips.forEach(function (c) {
            c.querySelector('input').addEventListener('change', function () {
                var courant = document.querySelector('input[name="type_document"]:checked');
                majTypeAutre(courant ? courant.value : null);
            });
        });

        var initial = document.querySelector('input[name="type_document"]:checked');
        afficher(initial ? initial.value : null);
    })();
</script>
@endpush