<div class="emp-modal" id="emp-modal-desactiver" role="dialog" aria-modal="true" aria-labelledby="emp-modal-titre">
    <div class="emp-modal__boite">
        <h2 id="emp-modal-titre">Désactiver cet employé ?</h2>
        <p class="muted mb-0">
            <strong id="emp-modal-nom"></strong> ne pourra plus se connecter.
            Vous pourrez le réactiver plus tard.
        </p>

        <form method="POST" id="emp-modal-form" action="#">
            @csrf
            @method('PATCH')
            <div class="emp-modal__actions">
                <button type="button" class="btn btn-outline-secondary" id="emp-modal-annuler">Annuler</button>
                <button type="submit" class="btn btn-danger">Désactiver</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('emp-modal-desactiver');
    var form = document.getElementById('emp-modal-form');
    var nom = document.getElementById('emp-modal-nom');

    function fermer() { modal.classList.remove('is-open'); }

    document.querySelectorAll('form[action$="/statut"]').forEach(function (f) {
        var bouton = f.querySelector('button[type="submit"]');
        if (!bouton || bouton.textContent.trim() !== 'Désactiver') { return; }

        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var cellules = f.closest('tr').querySelectorAll('td');
            var service = cellules[2].textContent.trim();
            nom.textContent = cellules[0].textContent.trim()
                + ' (' + cellules[1].textContent.trim() + ', service ' + service + ')';
            form.action = f.action;
            modal.classList.add('is-open');
        });
    });

    document.getElementById('emp-modal-annuler').addEventListener('click', fermer);
    modal.addEventListener('click', function (e) { if (e.target === modal) { fermer(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
})();
</script>