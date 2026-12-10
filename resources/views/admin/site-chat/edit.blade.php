@extends('layouts/layoutMaster')

@section('title', 'Chat du site -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Chat du site</h1>
            <p class="mb-0 text-muted">Le chat public est le module « Chat du site » de Dialo. Les conversations, la base de connaissances (dont les données eSIM Zone) et les réponses se gèrent dans Dialo ; ici, on installe seulement le script sur le site.</p>
          </div>
          <span class="badge {{ $active ? 'bg-label-success' : 'bg-label-secondary' }} align-self-start fs-6">{{ $active ? 'Actif' : 'Inactif' }}</span>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-lg-8">
      <form method="POST" action="{{ route('admin.site-chat.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-body d-flex flex-column gap-4">
          <div>
            <label class="form-label" for="provider">Chat affiché sur le site</label>
            <select id="provider" name="provider" class="form-select">
              <option value="dialo" @selected(old('provider', $provider) === 'dialo')>Dialo (Chat du site)</option>
              <option value="none" @selected(old('provider', $provider) === 'none')>Aucun chat</option>
            </select>
          </div>
          <div>
            <label class="form-label" for="script_url">Adresse du script</label>
            <input type="url" id="script_url" name="script_url" value="{{ old('script_url', $scriptUrl) }}" class="form-control @error('script_url') is-invalid @enderror" placeholder="https://cdn.dialo…/chat.js">
            <div class="form-text">Dans Dialo : Chat du site &gt; Installation.</div>
          </div>
          <div>
            <label class="form-label" for="site_key">Clé du site (<code>data-site</code>)</label>
            <input type="text" id="site_key" name="site_key" value="{{ old('site_key', $siteKey) }}" class="form-control @error('site_key') is-invalid @enderror" autocomplete="off">
          </div>

          <div>
            <h2 class="h6 mb-1">Lignes CSP</h2>
            <p class="small text-muted">Copiez les hôtes donnés par Dialo (« Lignes CSP »), séparés par des virgules. Sans cela, le navigateur bloque le chat.</p>
            @foreach($directives as $directive)
              <label class="form-label small" for="csp-{{ $directive }}"><code>{{ $directive }}</code></label>
              <input type="text" id="csp-{{ $directive }}" name="csp[{{ $directive }}]" value="{{ old('csp.' . $directive, $csp[$directive]) }}" class="form-control mb-2 @error('csp.' . $directive) is-invalid @enderror" placeholder="https://chat.dialo…, wss://chat.dialo…">
            @endforeach
          </div>

          <div><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </div>
      </form>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h2 class="h6">Ce qui est injecté</h2>
          @if($active)
            <pre class="small bg-lighter p-3 rounded mb-3"><code>&lt;script async src="{{ $scriptUrl }}" data-site="{{ $siteKey }}"&gt;&lt;/script&gt;</code></pre>
            <ul class="small mb-0">
              @foreach($effectiveCsp as $directive => $hosts)
                @if($hosts)<li><code>{{ $directive }}</code> : {{ implode(' ', $hosts) }}</li>@endif
              @endforeach
            </ul>
          @else
            <p class="small text-muted mb-0">Rien : le chat est désactivé ou il manque l’adresse du script ou la clé du site.</p>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
