<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Attestation de scolarité {{ $demande->code }}</title>
    <style>
        @page { margin: 36px 50px 30px 50px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11.5px; color: #000; line-height: 1.5; }

        .entete { width: 100%; }
        .entete td { vertical-align: top; }
        .entete .fr { font-size: 11px; line-height: 1.45; }
        .entete .fr .service { border-bottom: 1px solid #000; display: inline-block; padding-bottom: 2px; }

        h1 { text-align: center; font-size: 17px; margin: 40px 0 30px; }
        h1 span { border-bottom: 2px solid #000; padding-bottom: 2px; }

        .texte { margin: 0 0 16px; }
        .ligne { margin: 0 0 12px; }
        .sec { margin: 0 0 10px; }
        .sec .lib { text-decoration: underline; margin-right: 6px; }

        .alerte { margin: 18px 0; padding: 9px 12px; border: 1px solid #b3261e; background: #fde6e6; color: #9b1c1c; font-weight: bold; font-size: 11px; }

        .fait { text-align: right; margin-top: 26px; }
        .signature { width: 100%; margin-top: 6px; }
        .signature td { vertical-align: top; font-size: 11.5px; }
        .signature .dir { width: 38%; text-align: right; padding-right: 10px; }
        .signature .cachet { width: 17%; text-align: center; }
        .signature .serv { width: 45%; }

        .pied { position: fixed; bottom: 0; left: 0; right: 0; font-size: 10px; line-height: 1.4; }
        .pied .adresse { border-top: 1px solid #000; padding-top: 6px; }
        .pied .note { text-align: center; margin-top: 6px; border-top: 1px solid #000; padding-top: 4px; }
    </style>
</head>
<body>
@php
    $etudiant = $demande->etudiant;
    $annee = $demande->annee_universitaire;
    $anneeAffichee = $annee ? str_replace('-', '/', $annee) : '—';
    $anneeTerminee = $annee && $annee < \App\Models\Demande::anneeUniversitaireCourante();
    $inscription = $etudiant->inscriptions->firstWhere('annee_universitaire', $annee);
    $niveau = $demande->diplome_niveau ?: ($inscription->diplome_niveau ?? null);
    $dateFr = \Carbon\Carbon::now()->locale('fr')->translatedFormat('j F Y');

    // Code national de l'étudiant : colonne "cne" (ajoutée par la migration), ou "code_massar" si elle existe
    $codeNational = $etudiant->cne ?? $etudiant->code_massar ?? null;
        // Cachet bleu : image facultative dans public/images/cachet-ensa.png
    $cachet = public_path('images/cachet-ensa.png');
    $cachetExiste = file_exists($cachet);

    // En-tête complet (logo + texte arabe) : image facultative dans public/images/entete-ensa.png
    // La taille est calculée ici (max 680 x 120) pour que l'image ne fasse jamais sauter de page.
    $enteteImg = public_path('images/entete-ensa.png');
    $enteteW = null;
    $enteteH = null;
    if (file_exists($enteteImg) && ($taille = @getimagesize($enteteImg))) {
        $ratio = $taille[0] / max($taille[1], 1);
        $enteteW = 680;
        $enteteH = $enteteW / $ratio;
        if ($enteteH > 120) {
            $enteteH = 120;
            $enteteW = $enteteH * $ratio;
        }
    }
@endphp

{{-- ===== En-tête ===== --}}
@if ($enteteW)
    <img src="{{ $enteteImg }}" width="{{ round($enteteW) }}" height="{{ round($enteteH) }}" alt="">
@else
    <table class="entete">
        <tr>
            <td class="fr">
                ROYAUME DU MAROC<br>
                Université Abdelmalek Essaâdi<br>
                École Nationale des Sciences<br>
                Appliquées<br>
                Tétouan<br>
                <span class="service">Service des Affaires Estudiantines</span>
            </td>
        </tr>
    </table>
@endif

<h1><span>ATTESTATION DE SCOLARITÉ</span></h1>

<div class="texte">
    Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que l’étudiant(e) :
</div>

<div class="ligne"><strong>Monsieur/Madame {{ mb_strtoupper($etudiant->nom) }} {{ mb_strtoupper($etudiant->prenom) }}</strong></div>

<div class="ligne">Numéro de la carte d’identité nationale : {{ $etudiant->cin }}</div>

@if (! empty($codeNational))
    <div class="ligne">Code national de l’étudiant : {{ $codeNational }}</div>
@endif

@if (! empty($etudiant->date_naissance))
    <div class="ligne">
        né(e) le {{ \Carbon\Carbon::parse($etudiant->date_naissance)->locale('fr')->translatedFormat('j F Y') }}
        @if (! empty($etudiant->lieu_naissance)) à {{ $etudiant->lieu_naissance }} @endif
    </div>
@endif

<div class="texte">
    {{ $anneeTerminee ? 'A poursuivi' : 'Poursuit' }} ses études à l’École Nationale des Sciences Appliquées - Tétouan pour l’année universitaire {{ $anneeAffichee }}.
</div>

@if (! empty($inscription->diplome))
    <div class="sec"><span class="lib">Diplôme :</span> {{ $inscription->diplome }}</div>
@endif
@if (! empty($inscription->filiere))
    <div class="sec"><span class="lib">Filière :</span> {{ $inscription->filiere }}</div>
@endif
<div class="sec"><span class="lib">Année :</span> {{ $niveau ?? '—' }}</div>

@if (! $inscription)
    <div class="alerte">
        ATTENTION : aucune inscription trouvée pour cet étudiant pour l’année {{ $anneeAffichee }}.
        Ce document ne doit pas être validé.
    </div>
@endif

<div class="fait">Fait à TÉTOUAN, le {{ $dateFr }}</div>

<table class="signature">
    <tr>
        <td class="dir">Le Directeur</td>
        <td class="cachet">
            @if ($cachetExiste)
                <img src="{{ $cachet }}" width="95" height="95" alt="">
            @endif
        </td>
        <td class="serv">
            Service des Affaires Estudiantines<br><br><br>
            N° étudiant : {{ $etudiant->num_apogee }}
        </td>
    </tr>
</table>

{{-- ===== Pied de page ===== --}}
<div class="pied">
    <div class="adresse">
        <u>Adresse :</u> M’Hannech II<br>
        B.P. 2222 Tétouan<br>
        Tél : 0539968802 &nbsp; FAX : 0539994624
    </div>
    <div class="note">
        Le présent document n’est délivré qu’en un seul exemplaire.<br>
        Il appartient à l’étudiant d’en faire des photocopies certifiées conformes.
    </div>
</div>
</body>
</html>