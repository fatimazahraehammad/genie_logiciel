@php
    $options = [
        'demande' => [
            'titre' => 'Demander un document',
            'texte' => 'Attestations, relevé de notes ou convention de stage.',
            'lien' => route('etudiant.demande'),
            'icone' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/>',
        ],
        'reclamation' => [
            'titre' => 'Faire une réclamation',
            'texte' => 'Retard après 7 jours, refus ou erreur dans le document.',
            'lien' => route('etudiant.reclamation'),
            'icone' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        ],
        'suivi-demande' => [
            'titre' => 'Suivre une demande',
            'texte' => 'Avec le code DEM reçu par email.',
            'lien' => route('etudiant.suivi'),
            'icone' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        ],
        'suivi-reclamation' => [
            'titre' => 'Suivre une réclamation',
            'texte' => 'Avec le code REC reçu par email.',
            'lien' => route('etudiant.suivi', ['type' => 'reclamation']),
            'icone' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        ],
    ];
    $actif = $actif ?? null;
@endphp

<div class="container">
    <h2 class="titre-section">Que souhaitez-vous faire ?</h2>

    <div class="option-grid">
        @foreach ($options as $cle => $option)
            @if ($etudiant)
                <a href="{{ $option['lien'] }}" class="option {{ $actif == $cle ? 'is-selected' : '' }}">
                    <span class="option__check">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
            @else
                <div class="option is-locked">
                    <span class="option__lock">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
            @endif

                    <span class="option__icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $option['icone'] !!}</svg>
                    </span>
                    <span class="option__title">{{ $option['titre'] }}</span>
                    <span class="option__desc">{{ $option['texte'] }}</span>

            @if ($etudiant)
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>
</div>