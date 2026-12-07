{{-- Affiche les erreurs de validation Laravel ($errors). Usage : <x-erreurs /> --}}
@if ($errors->any())
    <x-alerte type="erreur">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $erreur)
                <li>{{ $erreur }}</li>
            @endforeach
        </ul>
    </x-alerte>
@endif