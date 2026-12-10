@extends('layouts/layoutMaster')

@section('title', 'Sécurité du compte -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h1 class="h3 mb-2">Sécurité du compte</h1>
          <p class="mb-0 text-muted">La double authentification demande, après le mot de passe, un code à 6 chiffres généré par une application (Google Authenticator, Microsoft Authenticator, 1Password, Aegis…).</p>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    @if($recoveryCodes)
      <div class="col-12">
        <div class="card border-warning">
          <div class="card-body">
            <h2 class="h5">Vos codes de secours</h2>
            <p class="text-muted">Chaque code ne sert qu’une fois, si vous perdez votre téléphone. Ils ne seront plus affichés : copiez-les maintenant dans un gestionnaire de mots de passe.</p>
            <div class="row g-2 font-monospace" id="dd-recovery-codes">
              @foreach($recoveryCodes as $code)
                <div class="col-6 col-md-3"><code class="fs-6">{{ $code }}</code></div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    @endif

    <div class="col-lg-8">
      <div class="card">
        <div class="card-body">
          @if($enabled)
            <h2 class="h5 mb-1">Double authentification <span class="badge bg-label-success ms-1">Activée</span></h2>
            <p class="text-muted">Activée le {{ $user->two_factor_confirmed_at->format('d/m/Y à H:i') }}. Codes de secours restants : <strong>{{ $remainingCodes }}</strong>.</p>

            <div class="row g-4">
              <form method="POST" action="{{ route('admin.security.two-factor.recovery-codes') }}" class="col-md-6">
                @csrf
                <label class="form-label" for="pwd-regen">Mot de passe actuel</label>
                <input type="password" id="pwd-regen" name="current_password" class="form-control mb-2" autocomplete="current-password" required>
                <label class="form-label" for="code-regen">Code de l’application ou code de secours</label>
                <input type="text" id="code-regen" name="code" maxlength="40" autocomplete="one-time-code" class="form-control mb-2" placeholder="123 456" required>
                <button type="submit" class="btn btn-outline-primary">Régénérer les codes de secours</button>
              </form>
              <form method="POST" action="{{ route('admin.security.two-factor.disable') }}" class="col-md-6" onsubmit="return confirm('Désactiver la double authentification ?');">
                @csrf
                @method('DELETE')
                <label class="form-label" for="pwd-disable">Mot de passe actuel</label>
                <input type="password" id="pwd-disable" name="current_password" class="form-control mb-2" autocomplete="current-password" required>
                <label class="form-label" for="code-disable">Code de l’application ou code de secours</label>
                <input type="text" id="code-disable" name="code" maxlength="40" autocomplete="one-time-code" class="form-control mb-2" placeholder="123 456" required>
                <button type="submit" class="btn btn-outline-danger">Désactiver</button>
              </form>
            </div>
          @elseif($pending)
            <h2 class="h5 mb-3">Étape 2 : relier votre application</h2>
            <ol class="mb-4">
              <li>Dans votre application, choisissez « Ajouter un compte » puis « Saisir une clé ».</li>
              <li>Compte : <strong>{{ $user->email }}</strong>, type « basé sur l’heure ».</li>
              <li>Clé : <code class="fs-6 user-select-all">{{ $secret }}</code></li>
            </ol>
            <p class="small text-muted">Sur le téléphone qui porte l’application, vous pouvez aussi <a href="{{ $otpauthUri }}">ouvrir ce lien</a> pour l’ajouter directement.</p>

            <form method="POST" action="{{ route('admin.security.two-factor.confirm') }}" class="d-flex gap-2 align-items-end flex-wrap">
              @csrf
              <div>
                <label class="form-label" for="code">Code affiché</label>
                <input type="text" id="code" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" class="form-control" placeholder="123 456" required>
              </div>
              <button type="submit" class="btn btn-primary">Activer</button>
            </form>
          @else
            <h2 class="h5 mb-1">Double authentification <span class="badge bg-label-secondary ms-1">Désactivée</span></h2>
            <p class="text-muted">Recommandée pour tous les comptes, et surtout pour les propriétaires et administrateurs.</p>
            <form method="POST" action="{{ route('admin.security.two-factor.enable') }}" class="d-flex gap-2 align-items-end flex-wrap">
              @csrf
              <div>
                <label class="form-label" for="pwd-enable">Mot de passe actuel</label>
                <input type="password" id="pwd-enable" name="current_password" class="form-control" autocomplete="current-password" required>
              </div>
              <button type="submit" class="btn btn-primary">Commencer l’activation</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
