<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Services pour les étudiants') · ENSA Tétouan</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:500,600,700|dm-sans:400,500,600,700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/ensa.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <header class="site-header">
        <div class="container site-header__inner">
            <x-brand :href="route('etudiant.identification')" class="text-white" />

            <nav class="site-nav">
                <a class="nav-chip" href="{{ route('etudiant.demande') }}">Demander</a>
                <a class="nav-chip" href="{{ route('etudiant.reclamation') }}">Réclamer</a>
                <a class="nav-chip" href="{{ route('etudiant.suivi') }}">Suivre</a>
                <a class="btn btn-light" href="{{ route('admin.login') }}">Se connecter en tant qu'administrateur</a>
            </nav>
        </div>
    </header>

    {{-- Pour une page pleine largeur (ex. accueil avec hero) : @section('pleine-largeur') @endsection --}}
    @hasSection('pleine-largeur')
        <main class="pleine-largeur-main">
            <div class="container pt-3"><x-messages /></div>
            @yield('contenu')
        </main>
    @else
        <main class="container py-4">
            <x-messages />
            @yield('contenu')
        </main>
    @endif

    <footer class="site-footer">
        <div class="container">École Nationale des Sciences Appliquées de Tétouan · Gestion des services étudiants</div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>