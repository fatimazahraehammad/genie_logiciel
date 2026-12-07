@extends('layouts.app')

@section('titre', 'Connexion administrateur')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Espace administration</h4>

                @if (session('erreur'))
                    <div class="alert alert-danger">{{ session('erreur') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">Veuillez remplir tous les champs.</div>
                @endif

                <form method="POST" action="{{ route('admin.login.submit') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="login" class="form-label">Login</label>
                        <input type="text" class="form-control" id="login" name="login"
                               value="{{ old('login') }}" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <div class="mb-3">
                        <label for="service" class="form-label">Service</label>
                        <select class="form-select" id="service" name="service" required>
                            <option value="">-- Choisir --</option>
                            <option value="scolarite" @selected(old('service') === 'scolarite')>Scolarité</option>
                            <option value="stage" @selected(old('service') === 'stage')>Stage</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection