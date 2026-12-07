@php
    $c = $demande->convention;
    $e = $demande->etudiant;
    $insc = $e->inscriptions->sortByDesc('annee_universitaire')->first();
    $filiere = $insc->diplome_niveau ?? '—';
    $nomEtudiant = mb_strtoupper($e->nom) . ' ' . $e->prenom;
    $dateFait = ($demande->date_traitement ?? now())->format('d/m/Y');
$entete = public_path('images/entete-ensa.jpg');
$enteteSrc = file_exists($entete)
    ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($entete))
    : null;
    $cachet = public_path('images/cachet-ensa.jpg');
$cachetSrc = file_exists($cachet)
    ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($cachet))
    : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Convention de stage {{ $demande->code }}</title>
<style>
    @page { margin: 24px 36px; }
body { font-family: Helvetica, sans-serif; font-size: 11px; line-height: 1.55; color: #000; }
.entete { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 2px; margin-bottom: 8px; }
.entete img { width: 360px; display: block; margin: 0 auto; }
.entete-texte { font-weight: bold; font-size: 12px; text-align: left; }
h1 { text-align: center; font-size: 16px; margin: 8px 0 0; font-weight: normal; }
.sous-titre { text-align: center; font-size: 10px; font-style: italic; text-decoration: underline; margin-bottom: 10px; }
.centre { text-align: center; font-weight: bold; margin: 10px 0 6px; }
.droite { text-align: right; font-weight: bold; }
.article { margin-top: 10px; text-align: justify; page-break-inside: avoid; }
.article h3 { font-size: 12.5px; margin: 0 0 2px; color: #000; }
.code { text-align: right; font-size: 9px; color: #666; }
p { margin: 0 0 4px; }
table.sign { width: 100%; margin-top: 18px; border-collapse: collapse; page-break-inside: avoid; }
table.sign td { width: 50%; vertical-align: top; padding: 6px 4px 46px; }
.pied { margin-top: 14px; text-align: right; }
</style>
</head>
<body>

<div class="entete">
    @if ($enteteSrc)
        <img src="{{ $enteteSrc }}" alt="ENSA Tétouan">
    @else
        <div class="entete-texte">
            Université Abdelmalek Essaâdi<br>
            École Nationale des Sciences Appliquées<br>
            Tétouan
        </div>
    @endif
</div>

<div class="code">Réf. {{ $demande->code }}</div>
<h1>CONVENTION DE STAGE</h1>
<div class="sous-titre">(2 exemplaires imprimés en recto-verso)</div>

<div class="centre">ENTRE</div>
<p>
    L’École Nationale des Sciences Appliquées, Université Abdelmalek Essaâdi - Tétouan<br>
    B.P. 2222, Mhannech II, Tétouan, Maroc<br>
    Tél. +212 5 39 68 80 27 ; Fax. +212 39 99 46 24<br>
    Web : https://ensa-tetouan.ac.ma<br>
    Représenté par le Professeur <strong>Kamal REKLAOUI</strong> en qualité de Directeur.
</p>
<div class="droite">Ci-après dénommé l’Établissement</div>

<div class="centre">ET</div>
<p>
    La Société : <strong>{{ $c->entreprise_nom }}</strong><br>
    Adresse : <strong>{{ $c->entreprise_adresse }}</strong><br>
    Représentée par <strong>{{ $c->tuteur_nom }}</strong> en qualité de <strong>{{ $c->tuteur_fonction }}</strong><br>
    Email : {{ $c->tuteur_email }}
</p>
<div class="droite">Ci-après dénommée L’ENTREPRISE</div>

<div class="article">
    <h3>Article 1 : Engagement</h3>
    <strong>L’ENTREPRISE</strong> accepte de recevoir à titre de stagiaire <strong>{{ $nomEtudiant }}</strong>,
    étudiant(e) de la filière « <em>{{ $filiere }}</em> » de l’ENSA de Tétouan, Université Abdelmalek Essaâdi (Tétouan),
    pour une période allant du <strong>{{ $c->date_debut->format('d/m/Y') }}</strong>
    au <strong>{{ $c->date_fin->format('d/m/Y') }}</strong>
    (type de stage : <strong>{{ $c->type_stage === 'autre' ? ($c->type_stage_autre ?: 'Autre') : ($c->type_stage === 'initiation' ? 'Initiation' : $c->type_stage) }}</strong>).<br>
    <strong>En aucun cas, cette convention ne pourra autoriser les étudiants à s’absenter durant la période des contrôles ou des enseignements.</strong>
</div>

<div class="article">
    <h3>Article 2 : Objet</h3>
    Le stage aura pour objet essentiel d’assurer l’application pratique de l’enseignement donné par
    <strong>l’Établissement</strong>, et ce, en organisant des visites sur les installations et en réalisant des études
    proposées par <strong>L’ENTREPRISE</strong>.
</div>

<div class="article">
    <h3>Article 3 : Encadrement et suivi</h3>
    Pour accompagner le Stagiaire durant son stage, et ainsi instaurer une véritable collaboration
    L’ENTREPRISE/Stagiaire/Établissement, L’ENTREPRISE désigne <strong>{{ $c->tuteur_nom }}</strong> encadrant(e) et
    parrain(e), pour superviser et assurer la qualité du travail fourni par le Stagiaire.<br>
    L’Établissement désigne <strong>{{ $c->encadrant_pedagogique }}</strong> en tant que tuteur qui procurera une assistance pédagogique.
</div>

<div class="article">
    <h3>Article 4 : Programme</h3>
    Le thème du stage est : « <strong>{{ $c->sujet_stage }}</strong> ».<br>
    Ce programme a été défini conjointement par l’Établissement, L’ENTREPRISE et le Stagiaire.
    Le contenu de ce programme doit permettre au Stagiaire une réflexion en relation avec les enseignements ou le
    projet de fin d’études qui s’inscrit dans le programme de formation de l’Établissement.
</div>

<div class="article">
    <h3>Article 5 : Indemnité de stage</h3>
    Au cours du stage, l’étudiant ne pourra prétendre à aucun salaire de la part de <strong>L’ENTREPRISE</strong>.
    Cependant, si L’ENTREPRISE et l’étudiant le conviennent, ce dernier pourra recevoir une indemnité forfaitaire de la
    part de L’ENTREPRISE des frais occasionnés par la mission confiée à l’étudiant.
</div>

<div class="article">
    <h3>Article 6 : Règlement</h3>
    Pendant la durée du stage, le Stagiaire reste placé sous la responsabilité de l’Établissement.
    <strong>Cependant, l’étudiant est tenu d’informer l’école dans un délai de 24h sur toute modification portant sur la
    convention déjà signée, sinon il en assumera toute sa responsabilité sur son non-respect de la convention signée par l’école.</strong><br>
    Toutefois, le Stagiaire est soumis à la discipline et au règlement intérieur de L’ENTREPRISE. En cas de manquement,
    L’ENTREPRISE se réserve le droit de mettre fin au stage après en avoir convenu avec le Directeur de l’Établissement.
</div>

<div class="article">
    <h3>Article 7 : Confidentialité</h3>
    Le Stagiaire et l’ensemble des acteurs liés à son travail (l’administration de l’Établissement, le parrain
    pédagogique …) sont tenus au secret professionnel. Ils s’engagent à ne pas diffuser les informations recueillies à
    des fins de publications, conférences, communications, sans raccord préalable de <strong>L’ENTREPRISE</strong>.
    Cette obligation demeure valable après l’expiration du stage.
</div>

<div class="article">
    <h3>Article 8 : Assurance accident de travail</h3>
    <strong>Le stagiaire devra obligatoirement souscrire une assurance couvrant la Responsabilité Civile et Accident de
    Travail, durant les stages et trajets effectués.</strong><br>
    En cas d’accident de travail survenant durant la période du stage, L’ENTREPRISE s’engage à faire parvenir
    immédiatement à l’Établissement toutes les informations indispensables à la déclaration dudit accident.
</div>

<div class="article">
    <h3>Article 9 : Évaluation de L’ENTREPRISE</h3>
    Le stage accompli, le parrain établira un rapport d’appréciations générales sur le travail effectué et le
    comportement du Stagiaire durant son séjour chez L’ENTREPRISE. L’ENTREPRISE remettra au Stagiaire une attestation
    indiquant la nature et la durée des travaux effectués.
</div>

<div class="article">
    <h3>Article 10 : Rapport de stage</h3>
    A l’issue de chaque stage, le Stagiaire rédigera un rapport de stage faisant état de ses travaux et de son vécu au
    sein de L’ENTREPRISE. Ce rapport sera communiqué à L’ENTREPRISE et restera strictement confidentiel.
</div>

<div class="pied">Fait à Tétouan en deux exemplaires, le <strong>{{ $dateFait }}</strong></div>

<table class="sign">
    <tr>
        <td>Nom et signature du Stagiaire<br><strong>{{ $nomEtudiant }}</strong></td>
        <td>Le Coordonnateur de la filière</td>
    </tr>
    <tr>
<td>
    Signature et cachet de L’Établissement
    @if ($cachetSrc)
        <br><img src="{{ $cachetSrc }}" alt="Cachet" style="width: 150px; margin-top: 4px;">
    @endif
</td>        <td>Signature et cachet de L’ENTREPRISE</td>
    </tr>
</table>

</body>
</html>