<div class="container">
    <div class="identification-carte">
        <h3 class="mb-3">Commencez par vous identifier</h3>

        <div class="alerte alerte-erreur" id="identification-erreur" role="alert" hidden></div>

        <form id="form-identification" autocomplete="off" novalidate>
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="email" class="form-label">Email institutionnel</label>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="prenom.nom@etu.uae.ac.ma" required>
                </div>
                <div class="col-md-4">
                    <label for="num_apogee" class="form-label">N° Apogée</label>
                    <input type="text" class="form-control" id="num_apogee" name="num_apogee"
                           placeholder="22014587" required>
                </div>
                <div class="col-md-4">
                    <label for="cin" class="form-label">CIN</label>
                    <input type="text" class="form-control" id="cin" name="cin"
                           placeholder="LK123456" required>
                </div>
            </div>
        </form>

        <p class="note" id="note-bloquee" @if ($etudiant) hidden @endif>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            Les 4 options ci-dessous sont bloquées tant que l'identification n'est pas validée.
        </p>
        <p class="note" id="note-ouverte" @if (!$etudiant) hidden @endif>
            Choisissez maintenant une option ci-dessous, ou remplissez les 3 champs pour identifier un autre étudiant.
        </p>
    </div>
</div>

@push('scripts')
<script id="script-identification">
    (function () {
        var form = document.getElementById('form-identification');
        var email = document.getElementById('email');
        var apogee = document.getElementById('num_apogee');
        var cin = document.getElementById('cin');
        var erreur = document.getElementById('identification-erreur');
        var optionsBloquees = document.getElementById('options-bloquees');
        var optionsOuvertes = document.getElementById('options-ouvertes');
        var rechargerPage = @json(!request()->routeIs('etudiant.identification', 'etudiant.accueil'));
        var minuteur = null;
        var numeroSaisie = 0;
        var dernierLien = null;

        function champsValides() {
            return email.value.trim() !== ''
                && email.checkValidity()
                && apogee.value.trim() !== ''
                && cin.value.trim() !== '';
        }

        function afficherErreur(message) {
            erreur.textContent = message;
            erreur.hidden = false;
        }

        function afficherSucces() {
            clearTimeout(minuteur);
            form.reset();
            erreur.hidden = true;

            if (rechargerPage) {
                afficherPage(window.location.origin + window.location.pathname + window.location.search);
                return;
            }

            document.getElementById('note-bloquee').hidden = true;
            document.getElementById('note-ouverte').hidden = false;

            if (optionsOuvertes) {
                optionsBloquees.hidden = true;
                optionsOuvertes.hidden = false;
            }

            retirerMessages();
        }

        function retirerMessages() {
            document.querySelectorAll('.pleine-largeur-main > .pt-3 .alerte').forEach(function (alerte) {
                alerte.remove();
            });
        }

        function remplacerContenu(page) {
            var carte = form.closest('.container');
            var nouvelleCarte = page.getElementById('form-identification').closest('.container');

            while (carte.nextElementSibling) {
                carte.nextElementSibling.remove();
            }

            while (nouvelleCarte.nextElementSibling) {
                carte.parentNode.appendChild(nouvelleCarte.nextElementSibling);
            }

            page.querySelectorAll('body script:not([src])').forEach(function (ancien) {
                if (ancien.id === 'script-identification' || ancien.textContent.includes('scrollIntoView')) {
                    return;
                }
                var script = document.createElement('script');
                script.textContent = ancien.textContent;
                document.body.appendChild(script);
                script.remove();
            });

            document.title = page.title;
            retirerMessages();
            rechargerPage = true;
            carte.parentNode.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function afficherPage(lien) {
            dernierLien = lien;

            fetch(lien).then(function (reponse) {
                if (!reponse.ok || reponse.redirected) {
                    throw new Error('Page indisponible');
                }
                return reponse.text();
            }).then(function (html) {
                if (lien !== dernierLien) {
                    return;
                }
                remplacerContenu(new DOMParser().parseFromString(html, 'text/html'));
                if (lien !== window.location.href) {
                    history.pushState(null, '', lien);
                }
            }).catch(function () {
                window.location.href = lien;
            });
        }

        function verifier() {
            if (!champsValides()) {
                return;
            }

            var numero = numeroSaisie;

            fetch("{{ route('etudiant.verifier.auto') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    email: email.value.trim(),
                    num_apogee: apogee.value.trim(),
                    cin: cin.value.trim()
                })
            }).then(function (reponse) {
                if (!reponse.ok && reponse.status !== 422) {
                    throw new Error('Erreur serveur');
                }
                return reponse.json();
            }).then(function (donnees) {
                if (donnees.statut === 'ok') {
                    afficherSucces();
                } else if (numero === numeroSaisie) {
                    afficherErreur(donnees.message);
                }
            }).catch(function () {
                afficherErreur('Vérification impossible pour le moment. Rechargez la page et réessayez.');
            });
        }

        form.addEventListener('input', function () {
            numeroSaisie++;
            erreur.hidden = true;
            clearTimeout(minuteur);
            minuteur = setTimeout(verifier, 800);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
        });

        document.addEventListener('click', function (e) {
            var option = e.target.closest('a.option');

            if (!option || e.ctrlKey || e.metaKey || e.shiftKey) {
                return;
            }

            e.preventDefault();
            afficherPage(option.href);
        });

        window.addEventListener('popstate', function () {
            window.location.reload();
        });
    })();
</script>
@endpush