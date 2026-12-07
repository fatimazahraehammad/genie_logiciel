<section class="accueil-hero">
    <div class="container accueil-hero__grille">
        <div>
            <span class="hero__badge">Espace étudiant · 2026-2027</span>
            <h1 class="hero__titre">Vos documents universitaires, <span class="accent">en quelques clics.</span></h1>
            <p class="hero__texte">Attestations, relevés de notes et conventions de stage : faites votre demande en ligne et recevez le document directement par email.</p>
            <div class="hero__actions">
                <a href="{{ route('etudiant.demande') }}" class="btn btn-blanc">Faire une demande</a>
                <a href="{{ route('etudiant.suivi') }}" class="btn btn-transparent">Suivre ma demande</a>
            </div>
        </div>

        <div class="hero-photo">
            <img src="{{ asset('images/hero-etudiants.jpg') }}" alt="Étudiants de l'ENSA Tétouan">

            <div class="hero-badge hero-badge--haut">
                <span class="hero-badge__icone">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <span>
                    <strong>Demande envoyée</strong>
                    <small>N° DEM-2026-0148</small>
                </span>
            </div>

            <div class="hero-badge hero-badge--bas">
                <span class="hero-badge__icone">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <span>
                    <strong>Document reçu par email</strong>
                    <small>Traitement : 7 jours maximum</small>
                </span>
            </div>
        </div>
    </div>
</section>