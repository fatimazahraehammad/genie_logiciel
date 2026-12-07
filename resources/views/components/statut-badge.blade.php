{{-- Badge de statut. Usage : <x-statut-badge :statut="$demande->statut" />
     Accepte : en_attente, acceptee, refusee, en_attente_traitement, traitee --}}
@props(['statut'])
@php
    $correspondance = [
        'en_attente'            => ['En attente', 'pill-wait'],
        'en_attente_traitement' => ['En attente', 'pill-wait'],
        'acceptee'              => ['Acceptée', 'pill-ok'],
        'refusee'               => ['Refusée', 'pill-ko'],
        'traitee'               => ['Traitée', 'pill-wait'],
    ];
    [$libelle, $classe] = $correspondance[$statut] ?? [ucfirst(str_replace('_', ' ', (string) $statut)), 'pill-wait'];
@endphp
<span {{ $attributes->class(['pill', $classe]) }}>{{ $libelle }}</span>