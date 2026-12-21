@php
    // Administrateur connecté (guard "admin")
    $admin = \Illuminate\Support\Facades\Auth::guard('admin')->user();
    $service = $admin->service ?? 'scolarite';
    $estSuperAdmin = $service === 'super_admin';
    $estStage = $service === 'stage';

    if ($estSuperAdmin) {
        $nomService = 'Super administrateur';
        $nomAdmin = 'Super Admin';
        $description = 'Vous ajoutez et gérez les employés des services Scolarité et Stage.';
    } elseif ($estStage) {
        $nomService = 'Service de stage';
        $nomAdmin = 'Admin Stage';
        $description = 'Vous traitez les conventions de stage de vos étudiants.';
    } else {
        $nomService = 'Service de scolarité';
        $nomAdmin = 'Admin Scolarité';
        $description = 'Vous traitez les attestations de scolarité, attestations de réussite et relevés de notes.';
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Administration') · Services Étudiants</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:500,600,700|dm-sans:400,500,600,700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/ensa.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<div class="admin-shell">

    <aside class="admin-sidebar">
<x-brand :href="$estSuperAdmin ? route('admin.superadmin.dashboard') : route('admin.dashboard')" class="text-white" />
        <div class="service-tag">{{ $nomService }}</div>

        <nav class="side-nav">
            @if ($estSuperAdmin)

             <a href="{{ route('admin.superadmin.dashboard') }}" class="{{ request()->routeIs('admin.superadmin.dashboard') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.employes') }}" class="{{ request()->routeIs('admin.employes*') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/></svg>
                    Employés
                </a>
            @else
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.demandes') }}" class="{{ request()->routeIs('admin.demandes*') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>
                    Demandes
                </a>
                <a href="{{ route('admin.historique') }}" class="{{ request()->routeIs('admin.historique*') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Historique
                </a>
                <a href="{{ route('admin.reclamations') }}" class="{{ request()->routeIs('admin.reclamations*') ? 'is-active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/></svg>
                    Réclamations
                </a>
            @endif
        </nav>

        <div class="side-user">
            <small>Connecté en tant que</small>
            <strong>{{ $nomAdmin }}</strong>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn btn-light btn-sm">Se déconnecter</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-banner admin-banner--{{ $estStage ? 'stage' : 'scolarite' }}">
            <div>
                <h1>Bonjour, {{ $nomAdmin }}</h1>
                <p>{{ $description }}</p>
            </div>
            <span class="admin-banner__tag">{{ $nomService }}</span>
        </header>

        <x-messages />

        @yield('contenu')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>