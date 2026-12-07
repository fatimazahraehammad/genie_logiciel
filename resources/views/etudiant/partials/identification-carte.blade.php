<div class="container">
    <div class="identification-carte">
        @if ($etudiant)
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h3>Commencez par vous identifier</h3>
                <span class="tag-valide">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Identification validée
                </span>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Email institutionnel</label>
                    <input type="text" class="form-control" value="{{ $etudiant->email }}" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">N° Apogée</label>
                    <input type="text" class="form-control" value="{{ $etudiant->num_apogee }}" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">CIN</label>
                    <input type="text" class="form-control" value="{{ $etudiant->cin }}" readonly>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100" disabled style="background: #d8cdbf; border-color: #d8cdbf;">Continuer</button>
                </div>
            </div>

            <p class="note">Choisissez maintenant une option ci-dessous.</p>
        @else
            <h3 class="mb-3">Commencez par vous identifier</h3>

            <form method="POST" action="{{ route('etudiant.verifier') }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="email" class="form-label">Email institutionnel</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="{{ old('email') }}" placeholder="prenom.nom@etu.uae.ac.ma" required>
                    </div>
                    <div class="col-md-3">
                        <label for="num_apogee" class="form-label">N° Apogée</label>
                        <input type="text" class="form-control" id="num_apogee" name="num_apogee"
                               value="{{ old('num_apogee') }}" placeholder="22014587" required>
                    </div>
                    <div class="col-md-3">
                        <label for="cin" class="form-label">CIN</label>
                        <input type="text" class="form-control" id="cin" name="cin"
                               value="{{ old('cin') }}" placeholder="LK123456" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Continuer</button>
                    </div>
                </div>
            </form>

            <p class="note">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                Les 4 options ci-dessous sont bloquées tant que l'identification n'est pas validée.
            </p>
        @endif
    </div>
</div>