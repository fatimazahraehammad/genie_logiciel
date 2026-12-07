{{-- Bouton. Variantes : primary, success, danger, light, outline, ghost.
     Usage : <x-bouton type="submit">Envoyer</x-bouton>
             <x-bouton variante="outline" :href="route('admin.historique')">Voir</x-bouton> --}}
@props(['variante' => 'primary', 'href' => null, 'type' => 'button'])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['btn', 'btn-'.$variante]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['btn', 'btn-'.$variante]) }}>{{ $slot }}</button>
@endif