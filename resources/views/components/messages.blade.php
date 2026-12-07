{{-- Messages flash + erreurs de validation. Déjà inclus dans les deux layouts.
     Clés flash reconnues : succes / success / status (succès) ; erreur / error (erreur) --}}
@php
    $succes = session('succes') ?? session('success') ?? session('status');
    $erreur = session('erreur') ?? session('error');
@endphp
@if ($succes)
    <x-alerte type="succes">{{ $succes }}</x-alerte>
@endif
@if ($erreur)
    <x-alerte type="erreur">{{ $erreur }}</x-alerte>
@endif
<x-erreurs />