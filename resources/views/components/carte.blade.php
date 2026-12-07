{{-- Carte blanche arrondie. Usage : <x-carte titre="Détail de la demande"> ... </x-carte> --}}
@props(['titre' => null])
<div {{ $attributes->class(['carte']) }}>
    @if ($titre)
        <h3 class="carte__titre">{{ $titre }}</h3>
    @endif
    {{ $slot }}
</div>