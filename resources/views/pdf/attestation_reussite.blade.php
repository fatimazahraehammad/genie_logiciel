<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Attestation de réussite {{ $demande->code }}</title>
    <style>
        @page { margin: 36px 50px 30px 50px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11.5px; color: #000; line-height: 1.55; }

        .entete-img { width: 100%; }
        .entete .fr { font-size: 11px; line-height: 1.5; text-transform: uppercase; }
        .entete .fr .service { text-transform: none; border-bottom: 1px solid #000; display: inline-block; padding-bottom: 2px; }

        h1 { text-align: center; font-size: 17px; margin: 40px 0 8px; }
        h1 span { border-bottom: 2px solid #000; padding-bottom: 2px; }
        .annee { text-align: center; margin: 0 0 30px; font-size: 12px; }

        .texte { margin: 0 0 14px; }
        .liste { margin: 0 0 18px 18px; }
        .liste div { margin-bottom: 7px; }
        .liste .lib { display: inline-block; width: 150px; }

        .formation { margin: 0 0 10px; }
        .mention { margin: 0 0 18px; }

        .alerte { margin: 18px 0; padding: 9px 12px; border: 1px solid #b3261e; background: #fde6e6; color: #9b1c1c; font-weight: bold; font-size: 11px; }

        .fait { margin-top: 30px; }
        .signature { margin-top: 8px; font-weight: bold; }

        .pied { position: fixed; bottom: 0; left: 0; right: 0; font-size: 10px; line-height: 1.4; text-align: center; border-top: 1px solid #000; padding-top: 6px; }
    </style>
</head>
<body>
@php
    $etudiant = $demande->etudiant;
    $annee = $demande->annee_universitaire;
    $anneeAffichee = $annee ? str_replace('-', ' / ', $annee) : '—';
    // Inscription de l'année (et du niveau demandé) avec le résultat « admis »
    $admis = $etudiant->inscriptions
        ->where('annee_universitaire', $annee)
        ->when($demande->diplome_niveau, fn ($c) => $c->where('diplome_niveau', $demande->diplome_niveau))
        ->firstWhere('resultat', 'admis');
    $niveau = $demande->diplome_niveau ?: ($admis->diplome_niveau ?? null);
    $derniereAnnee = $niveau && str_ends_with($niveau, '3');
    $dateFr = \Carbon\Carbon::now()->locale('fr')->translatedFormat('j F Y');
    // En-tête complet (logo + texte arabe) : image facultative à déposer dans public/images/entete-ensa.png
    $enteteImg = public_path('images/entete-ensa.png');
@endphp

{{-- ===== En-tête ===== --}}
@if (file_exists($enteteImg))
    <img class="entete-img" src="{{ $enteteImg }}" alt="">
@else
    <table class="entete">
        <tr>
            <td class="fr">
                Royaume du Maroc<br>
                Université Abdelmalek Essaâdi<br>
                École Nationale des Sciences Appliquées de Tétouan<br>
                <span class="service">Service des Affaires Estudiantines / Scolarité</span>
            </td>
        </tr>
    </table>
@endif

<h1><span>ATTESTATION DE RÉUSSITE</span></h1>
<div class="annee">Année universitaire : {{ $anneeAffichee }}</div>

<div class="texte">
    Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que :
</div>

<div class="liste">
    <div><span class="lib">Nom et Prénom :</span> <strong>{{ mb_strtoupper($etudiant->nom) }} {{ mb_strtoupper($etudiant->prenom) }}</strong></div>
    <div>
        <span class="lib">N° CIN / Code Massar :</span>
        {{ $etudiant->cin }}@if (! empty($etudiant->code_massar)) / {{ $etudiant->code_massar }}@endif
    </div>
    @if (! empty($etudiant->date_naissance))
        <div>
            <span class="lib">Né(e) le :</span>
            {{ \Carbon\Carbon::parse($etudiant->date_naissance)->locale('fr')->translatedFormat('d/m/Y') }}
            @if (! empty($etudiant->lieu_naissance)) à {{ $etudiant->lieu_naissance }} @endif
        </div>
    @endif
</div>

@if ($admis)
    <div class="texte">
        a validé avec succès l’ensemble des modules / la formation correspondant à :
    </div>
    <div class="formation">
        <strong>
            @if ($derniereAnnee) {{ $admis->diplome ?: 'Diplôme d’Ingénieur d’État' }} — @endif
            @if (! empty($admis->filiere)) Filière : {{ $admis->filiere }} — @endif
            Niveau / Année validée : {{ $niveau ?? '—' }}
        </strong>
    </div>
    @if (! empty($admis->mention))
        <div class="mention">Mention : <strong>{{ $admis->mention }}</strong></div>
    @endif

    <div class="texte" style="margin-top: 22px;">
        La présente attestation est délivrée à l’intéressé(e) pour servir et valoir ce que de droit.
    </div>
@else
    <div class="alerte">
        ATTENTION : aucun résultat « admis » trouvé pour cet étudiant pour l’année {{ $anneeAffichee }}
        @if ($demande->diplome_niveau) et le niveau {{ $demande->diplome_niveau }} @endif.
        Ce document ne doit pas être validé.
    </div>
@endif

<div class="fait">Fait à Tétouan, le {{ $dateFr }}</div>
<div class="signature">Signature et cachet de l’établissement</div>
@if (file_exists(public_path('images/cachet-ensa.png')))
    <div style="margin-top: 8px;">
        <img src="{{ public_path('images/cachet-ensa.png') }}" width="95" height="95" alt="">
    </div>
@endif

<div class="pied">Réf. {{ $demande->code }} · N° Apogée : {{ $etudiant->num_apogee }}</div>
</body>
</html>