{{-- Message. Types : erreur, succes, info.
     Usage : <x-alerte type="erreur">Code invalide</x-alerte> --}}
@props(['type' => 'erreur'])
@php
    $classe = ['erreur' => 'alerte-erreur', 'succes' => 'alerte-succes', 'info' => 'alerte-info'][$type] ?? 'alerte-info';
@endphp
<div {{ $attributes->class(['alerte', $classe]) }} role="alert">{{ $slot }}</div>