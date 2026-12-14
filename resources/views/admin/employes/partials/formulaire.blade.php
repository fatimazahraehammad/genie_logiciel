@php
    $modification = isset($employe) && $employe;
    $serviceChoisi = old('service', $modification ? $employe->service : 'scolarite');
@endphp

<x-carte class="emp-form" :titre="$modification ? 'Modifier l\'employé' : 'Ajouter un employé'">
    @if ($modification)
        <x-bouton variante="outline" class="w-100 mb-2" :href="route('admin.employes')">+ Ajouter un nouvel employé</x-bouton>
    @endif

    <form method="POST" autocomplete="off"
          action="{{ $modification ? route('admin.employes.update', $employe->id_admin) : route('admin.employes.store') }}">
        @csrf
        @if ($modification)
            @method('PUT')
        @endif

        <div class="emp-form__ligne">
            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="{{ old('nom', $modification ? $employe->nom : '') }}">
                @error('nom')
                    <div class="emp-erreur">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="{{ old('prenom', $modification ? $employe->prenom : '') }}">
                @error('prenom')
                    <div class="emp-erreur">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="off" value="{{ old('email', $modification ? $employe->email : '') }}">
        @error('email')
            <div class="emp-erreur">{{ $message }}</div>
        @enderror

        <label for="login">Login</label>
        <input type="text" id="login" name="login" value="{{ old('login', $modification ? $employe->login : '') }}">
        @error('login')
            <div class="emp-erreur">{{ $message }}</div>
        @enderror

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
               placeholder="{{ $modification ? 'Laisser vide pour le garder' : '' }}">
        @error('mot_de_passe')
            <div class="emp-erreur">{{ $message }}</div>
        @enderror

        <label>Service</label>
        <div class="emp-service">
            <label>
                <input type="radio" name="service" value="scolarite" {{ $serviceChoisi === 'scolarite' ? 'checked' : '' }}>
                <span>Scolarité</span>
            </label>
            <label>
                <input type="radio" name="service" value="stage" {{ $serviceChoisi === 'stage' ? 'checked' : '' }}>
                <span>Stage</span>
            </label>
        </div>
        @error('service')
            <div class="emp-erreur">{{ $message }}</div>
        @enderror

        <p class="emp-form__note">Un employé appartient à un seul service et ne traite que les demandes de celui-ci.</p>

        @if ($modification)
            <div class="emp-form__actions">
                <x-bouton type="submit">Enregistrer</x-bouton>
                <x-bouton variante="outline" :href="route('admin.employes')">Annuler</x-bouton>
            </div>
        @else
            <x-bouton type="submit">Ajouter l'employé</x-bouton>
        @endif
    </form>
</x-carte>