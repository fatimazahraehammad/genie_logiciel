<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administration · Services Étudiants</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:500,600,700|dm-sans:400,500,600,700" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: 'DM Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: #f8efe8; color: #4a3a30; font-size: 15px;
            overflow: hidden;                      /* page fixe : pas de barre */
        }

        .page { display: grid; grid-template-columns: 1fr 1fr; height: 100vh; height: 100dvh; }

        /* ---------- Panneau gauche ---------- */
        .gauche {
            background: #5f4636; color: #fff;
            display: flex; flex-direction: column;
            padding: clamp(16px, 3.2vh, 34px) clamp(24px, 4.5vw, 64px);
            gap: clamp(12px, 2.4vh, 24px);
            min-height: 0;
        }
        .marque { display: flex; align-items: center; gap: 12px; flex: none; }
        .marque__icone { width: 40px; height: 40px; border-radius: 12px; background: #7b5a42; display: grid; place-items: center; flex: none; }
        .marque__nom { display: block; font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 18px; line-height: 1.1; }
        .marque__sous { display: block; font-size: 12px; opacity: .85; }

        .photo {
            position: relative; flex: 1 1 auto; min-height: 0;
            width: min(100%, 440px); margin: 0 auto;
            border-radius: 26px;
            background: linear-gradient(160deg, #8a6a50 0%, #5a4030 100%);
            @if (file_exists(public_path('images/admin-login.jpg')))
            background-image: url('{{ asset('images/admin-login.jpg') }}');
            background-size: cover; background-position: left bottom;
            @endif
            box-shadow: 0 18px 40px rgba(0, 0, 0, .25);
        }
        .badge {
            position: absolute; left: -18px; bottom: 18px;
            display: flex; align-items: center; gap: 12px;
            background: #fff; color: #2a1a12; border-radius: 16px; padding: 10px 16px 10px 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .18);
        }
        .badge__icone { width: 34px; height: 34px; border-radius: 10px; background: #efe3d8; color: #5f4636; display: grid; place-items: center; flex: none; }
        .badge strong { display: block; font-size: 13.5px; line-height: 1.2; }
        .badge span   { display: block; font-size: 11.5px; color: #7a6a5e; }

        .accroche { flex: none; }
        .accroche h1 { font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: clamp(26px, 4.4vh, 40px); margin: 0 0 8px; color: #fff; line-height: 1.1; }
        .accroche p  { margin: 0; color: rgba(255, 255, 255, .85); font-size: 14.5px; }

        /* ---------- Panneau droit ---------- */
        .droite { display: grid; place-items: center; padding: 20px; min-height: 0; overflow-y: auto; }
        .carte {
            width: min(100%, 430px); background: #fff; border-radius: 22px;
            padding: clamp(20px, 3.4vh, 32px) 30px; box-shadow: 0 12px 40px rgba(95, 70, 54, .12);
        }
        .carte h2 { font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 28px; margin: 0 0 4px; color: #2a1a12; }
        .carte .sous { margin: 0 0 clamp(12px, 2.4vh, 20px); font-size: 14px; color: #6b5a4e; }

        .etiquette { display: block; font-weight: 700; font-size: 13.5px; color: #2a1a12; margin: 0 0 8px; }
        .services { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: clamp(10px, 2vh, 18px); }
        .services input { position: absolute; opacity: 0; pointer-events: none; }
        .service {
            padding: 9px 20px; border-radius: 999px; border: 1px solid #e3d6ca; background: #fff;
            color: #2a1a12; font-weight: 700; font-size: 14px; cursor: pointer; user-select: none;
        }
        .services input:checked + .service { background: #7b5a42; border-color: #7b5a42; color: #fff; }
        .services input:focus-visible + .service { outline: 2px solid #c9ab92; outline-offset: 2px; }
        .service--off { color: #a8998c; border-color: #eee4da; cursor: not-allowed; }

        .champ { margin-bottom: clamp(10px, 2vh, 16px); }
        .champ input {
            width: 100%; height: 46px; border: 1px solid #e3d6ca; border-radius: 12px; padding: 0 14px;
            font-family: inherit; font-size: 15px; color: #2a1a12; background: #fff;
        }
        .champ input:focus { outline: 2px solid #c9ab92; border-color: #c9ab92; }

        .erreur { background: #fde6e6; color: #9b1c1c; border-radius: 12px; padding: 9px 14px; margin-bottom: 12px; font-size: 13.5px; font-weight: 500; }

        .bouton {
            width: 100%; height: 48px; border: 0; border-radius: 14px; background: #7b5a42; color: #fff;
            font-family: inherit; font-weight: 700; font-size: 15px; cursor: pointer;
        }
        .bouton:hover { background: #5f4636; }
        .retour { display: block; text-align: center; margin-top: clamp(10px, 2vh, 18px); font-size: 13.5px; color: #6b5a4e; text-decoration: none; }
        .retour:hover { color: #2a1a12; text-decoration: underline; }

        /* ---------- Petits écrans : une seule colonne, la page défile normalement ---------- */
        @media (max-width: 860px) {
            body { overflow: auto; }
            .page { grid-template-columns: 1fr; height: auto; }
            .gauche { padding: 22px; }
            .photo { flex: none; height: 220px; }
            .badge { left: 10px; }
            .droite { overflow: visible; padding: 24px 16px 40px; }
        }
    </style>
</head>
<body>
<div class="page">

    {{-- Panneau gauche --}}
    <section class="gauche">
        <div class="marque">
            <span class="marque__icone">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
            </span>
            <span>
                <span class="marque__nom">Services Étudiants</span>
                <span class="marque__sous">ENSA Tétouan</span>
            </span>
        </div>

        <div class="photo">
            {{-- Le badge est déjà dessiné dans la photo : on ne l'ajoute que sans photo --}}
            @unless (file_exists(public_path('images/admin-login.jpg')))
                <div class="badge">
                    <span class="badge__icone">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                    </span>
                    <div>
                        <strong>Demandes traitées</strong>
                        <span>Scolarité et Stage</span>
                    </div>
                </div>
            @endunless
        </div>

        <div class="accroche">
            <h1>Espace administration</h1>
            <p>Traitez les demandes et les réclamations de votre service.</p>
        </div>
    </section>

    {{-- Panneau droit : formulaire --}}
    <section class="droite">
        <div class="carte">
            <h2>Connexion</h2>
            <p class="sous">Chaque administrateur appartient à un service.</p>

            @if (session('erreur'))
                <div class="erreur">{{ session('erreur') }}</div>
            @elseif ($errors->any())
                <div class="erreur">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login') }}">
                @csrf

                <span class="etiquette">Votre service</span>
                <div class="services">
                    <label>
                        <input type="radio" name="service" value="scolarite" {{ old('service', 'scolarite') === 'scolarite' ? 'checked' : '' }}>
                        <span class="service">Scolarité</span>
                    </label>
                    <label>
                        <input type="radio" name="service" value="stage" {{ old('service') === 'stage' ? 'checked' : '' }}>
                        <span class="service">Stage</span>
                    </label>
                    <label>
                        <input type="radio" name="service" value="super_admin" {{ old('service') === 'super_admin' ? 'checked' : '' }}>

                        <span class="service">Super admin</span>
                    </label>
                </div>

                <div class="champ">
                    <label class="etiquette" for="login">Login</label>
                    <input type="text" id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
                </div>

                <div class="champ">
                    <label class="etiquette" for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>

                <button type="submit" class="bouton">Se connecter</button>
            </form>

            <a class="retour" href="{{ route('etudiant.identification') }}">← Retour à l’espace étudiant</a>
        </div>
    </section>

</div>
</body>
</html>