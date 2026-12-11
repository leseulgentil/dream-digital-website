@php
  $pageConfigs = ['myLayout' => 'blank'];
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Double authentification -- Admin Dream Digital')

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
@endsection

@section('content')
  <div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y adm-auth">
      <div class="authentication-inner">
        <div class="card px-sm-6 px-0">
          <div class="card-body">
            <a href="{{ url('/fr') }}" class="adm-auth-brand" aria-label="Dream Digital, retour au site">
              <span class="adm-auth-mark" aria-hidden="true"><img src="{{ asset('img/brand/logo-dd-icon.svg') }}" alt="" width="24" height="26"></span>
              <span class="adm-auth-name"><b>Dream Digital</b><span>Administration</span></span>
            </a>

            <h1 class="h4 mb-1">Double authentification</h1>
            <p class="mb-6 text-muted">Entrez le code à 6 chiffres affiché par votre application d’authentification.</p>

            <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="mb-4" novalidate>
              @csrf
              <div class="mb-6">
                <label for="code" class="form-label">Code</label>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" autofocus
                  class="form-control form-control-lg text-center @error('code') is-invalid @enderror" placeholder="123 456">
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <button type="submit" class="btn btn-primary d-grid w-100">Valider</button>
            </form>

            <details>
              <summary class="small text-muted">Téléphone perdu ? Utiliser un code de secours</summary>
              <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="mt-3" novalidate>
                @csrf
                <label for="recovery_code" class="form-label">Code de secours</label>
                <input type="text" id="recovery_code" name="recovery_code" autocomplete="off" class="form-control mb-3" placeholder="xxxxx-xxxxx">
                <button type="submit" class="btn btn-outline-secondary d-grid w-100">Se connecter avec ce code</button>
              </form>
            </details>

            <p class="text-center mt-4 small mb-0"><a href="{{ route('login') }}">Revenir à la connexion</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
