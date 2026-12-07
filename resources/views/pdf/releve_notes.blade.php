<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Relevé de notes</title>
    <style>
        @page { margin: 40px 50px 50px 50px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .entete img { width: 100%; }
        .pointilles { border-bottom: 1.5px dotted #333; margin: 6px 0 18px; }
        h1 { text-align: center; font-size: 19px; margin: 0 0 4px; letter-spacing: .5px; }
        .sous-titre { text-align: center; color: #555; font-size: 10px; margin: 0 0 3px; }
        .infos { width: 100%; margin: 18px 0 10px; border-collapse: collapse; }
        .infos td { padding: 4px 0; font-size: 11px; }
        .atteste { margin: 6px 10px 10px; line-height: 1.6; }
        .notes { width: 100%; border-collapse: collapse; }
        .notes th, .notes td { border: 1px solid #333; padding: 7px 6px; text-align: center; }
        .notes .titre-semestre { background: #ebebeb; font-size: 12px; font-weight: bold; padding: 8px; }
        .notes .entetes th { background: #ebebeb; font-size: 10px; }
        .notes .gauche { text-align: left; }
        .notes .gras { font-weight: bold; }
        .notes .moyenne td { font-weight: bold; }
        .legende { font-size: 8.5px; margin: -6px 4px 22px; }
        .signature { width: 100%; }
        .signature td { text-align: center; }
        .signature img { width: 140px; }
        .pied { position: fixed; bottom: -30px; left: 0; right: 0; border-top: 1px solid #333; padding-top: 6px; font-size: 8px; font-style: italic; color: #555; }
    </style>
</head>
<body>
    @php
        $etudiant = $demande->etudiant;

        $filieres = [
            '2AP' => 'Années préparatoires',
            'GI' => 'Génie Informatique (GI)',
            'BDIA' => 'Big Data et Intelligence Artificielle (BDIA)',
            'GC' => 'Génie Civil (GC)',
            'GCSE' => 'Génie Cybersécurité et Systèmes Embarqués (GCSE)',
            'GM' => 'Génie Mécatronique (GM)',
            'GSTR' => 'Génie des Systèmes de Télécommunications et Réseaux (GSTR)',
            'SCM' => 'Supply Chain Management (SCM)',
        ];

        $notesModules = \App\Models\NoteModule::with('module')
            ->where('id_etudiant', $etudiant->id_etudiant)
            ->where('annee_universitaire', $demande->annee_universitaire)
            ->orderBy('id_module')
            ->get();

        if ($demande->semestre) {
            $notesModules = $notesModules->filter(fn ($n) => $n->module->semestre == $demande->semestre);
        }

        $semestres = $notesModules->groupBy(fn ($n) => $n->module->semestre);

        $premier = $notesModules->first();
        $codeNiveau = $premier ? $premier->module->niveau : ($demande->diplome_niveau ?? '');
        $codeFiliere = $premier ? $premier->module->filiere : '';

        $annee = (int) substr($codeNiveau, -1);
        if ($codeFiliere == '2AP') {
            $niveau = 'Années préparatoires — ' . ($annee == 1 ? '1ère' : '2ème') . ' année';
        } elseif ($annee > 0) {
            $niveau = 'Cycle Ingénieur — ' . ($annee == 1 ? '1ère' : $annee . 'ème') . ' année';
        } else {
            $niveau = $codeNiveau;
        }

        $anneeTexte = str_replace('-', '/', $demande->annee_universitaire);

        if ($demande->semestre) {
            $periode = 'Semestre ' . substr($demande->semestre, 1) . ' (' . $demande->semestre . ')';
        } else {
            $periode = 'Tous les semestres';
        }

        $mention = function ($moyenne, $valide) {
            if (!$valide) {
                return '—';
            }
            if ($moyenne >= 16) {
                return 'Très bien';
            }
            if ($moyenne >= 14) {
                return 'Bien';
            }
            return 'Assez bien';
        };

        $entete = base64_encode(file_get_contents(public_path('images/pdf/entete-releve.png')));
        $signature = base64_encode(file_get_contents(public_path('images/pdf/signature-directeur.png')));
    @endphp

    <div class="entete">
        <img src="data:image/png;base64,{{ $entete }}" alt="ENSA Tétouan">
    </div>
    <div class="pointilles"></div>

    <h1>RELEVÉ DE NOTES ET RÉSULTATS</h1>
    <p class="sous-titre">Année universitaire {{ $anneeTexte }} &nbsp;•&nbsp; {{ $periode }} &nbsp;•&nbsp; Session normale</p>
    <p class="sous-titre">N° de la demande : <strong>{{ $demande->code }}</strong></p>

    <table class="infos">
        <tr>
            <td style="width: 60%;">Nom et prénom : <strong>{{ strtoupper($etudiant->nom) }} {{ $etudiant->prenom }}</strong></td>
            <td>N° Apogée : <strong>{{ $etudiant->num_apogee }}</strong></td>
        </tr>
        <tr>
            <td>Niveau : <strong>{{ $niveau }}</strong></td>
            <td>CIN : <strong>{{ $etudiant->cin }}</strong></td>
        </tr>
        <tr>
            <td>Filière : <strong>{{ $filieres[$codeFiliere] ?? $codeFiliere }}</strong></td>
            <td>Semestre : <strong>{{ $demande->semestre ?? 'Tous' }}</strong></td>
        </tr>
    </table>

    <p class="atteste">
        Le Directeur de l'École Nationale des Sciences Appliquées de Tétouan atteste que
        l'étudiant(e) désigné(e) ci-dessus a obtenu les notes suivantes :
    </p>

    @forelse ($semestres as $semestre => $notes)
        @php
            $moyenne = $notes->avg('note');
            $valide = $notes->every(fn ($n) => $n->note >= 12);
        @endphp

        <table class="notes">
            <tr>
                <th colspan="5" class="titre-semestre">SEMESTRE {{ substr($semestre, 1) }} ({{ $semestre }})</th>
            </tr>
            <tr class="entetes">
                <th style="width: 12%;">Code</th>
                <th>Intitulé du module</th>
                <th style="width: 15%;">Note / 20</th>
                <th style="width: 13%;">Session</th>
                <th style="width: 13%;">Résultat</th>
            </tr>

            @foreach ($notes as $note)
                <tr>
                    <td>{{ $note->module->code }}</td>
                    <td class="gauche">{{ $note->module->intitule }}</td>
                    <td class="gras">{{ number_format($note->note, 2, '.', '') }}</td>
                    <td>{{ ucfirst($note->session) }}</td>
                    <td>{{ $note->note >= 12 ? 'V' : 'NV' }}</td>
                </tr>
            @endforeach

            <tr class="moyenne">
                <td colspan="2" style="text-align: right;">Moyenne du semestre</td>
                <td colspan="2">{{ number_format($moyenne, 2, '.', '') }}</td>
                <td>{{ $valide ? 'V' : 'NV' }}</td>
            </tr>
            <tr>
                <td colspan="5">
                    Résultat du semestre : <strong>{{ $valide ? 'Validé' : 'Non validé' }}</strong>
                    &nbsp;&nbsp;&nbsp; Mention : <strong>{{ $mention($moyenne, $valide) }}</strong>
                </td>
            </tr>
        </table>
        <div style="height: 14px;"></div>
    @empty
        <table class="notes">
            <tr>
                <td>Aucune note enregistrée pour cette période.</td>
            </tr>
        </table>
    @endforelse

    <p class="legende">V : Validé &nbsp;•&nbsp; NV : Non validé &nbsp;•&nbsp; Un module est validé lorsque sa note est supérieure ou égale à 12/20.</p>

    <table class="signature">
        <tr>
            <td style="width: 55%;"></td>
            <td>
                <p style="margin: 0 0 6px;">Fait à Tétouan, le {{ now()->format('d/m/Y') }}</p>
                <p style="margin: 0 0 10px;"><strong>Le Directeur</strong></p>
                <img src="data:image/png;base64,{{ $signature }}" alt="Signature">
            </td>
        </tr>
    </table>

    <div class="pied">
        Document généré par l'application « Services pour les étudiants » — ENSA Tétouan (démonstration).
    </div>
</body>
</html>