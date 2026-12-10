@extends('layouts/layoutMaster')

@section('title', 'Fournisseurs IA -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Fournisseurs IA</h1>
            <p class="mb-0 text-muted">Clés d’API (chiffrées, jamais réaffichées) et choix du fournisseur pour chaque usage : rédaction, images, mots-clés, traduction. Sans fournisseur, l’admin utilise sa génération locale.</p>
          </div>
          <a href="{{ route('admin.ai-providers.create') }}" class="btn btn-primary align-self-start"><i class="bx bx-plus me-1"></i> Ajouter un fournisseur</a>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if(session('error'))
      <div class="col-12"><div class="alert alert-warning" role="alert">{{ session('error') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Fournisseurs</h2></div>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr><th>Nom</th><th>Type</th><th>Clé</th><th>Modèles</th><th>Dernier test</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              @forelse($providers as $provider)
                <tr>
                  <td>
                    <strong>{{ $provider->name }}</strong>
                    @unless($provider->is_active)<span class="badge bg-label-secondary ms-1">Désactivé</span>@endunless
                  </td>
                  <td>{{ $provider->driverLabel() }}</td>
                  <td><code>{{ $provider->maskedKey() ?? '—' }}</code></td>
                  <td class="small">
                    Texte : {{ $provider->resolvedTextModel() ?? '—' }}<br>
                    Image : {{ $provider->supportsImages() ? ($provider->resolvedImageModel() ?? '—') : 'non' }}
                  </td>
                  <td class="small">
                    @if($provider->last_tested_at)
                      <span class="badge {{ $provider->last_test_ok ? 'bg-label-success' : 'bg-label-danger' }}">{{ $provider->last_test_ok ? 'OK' : 'Échec' }}</span>
                      {{ $provider->last_tested_at->format('d/m/Y H:i') }}
                    @else
                      Jamais testé
                    @endif
                  </td>
                  <td class="text-end text-nowrap">
                    <form method="POST" action="{{ route('admin.ai-providers.test', $provider) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Tester</button></form>
                    <a href="{{ route('admin.ai-providers.edit', $provider) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                    <form method="POST" action="{{ route('admin.ai-providers.destroy', $provider) }}" class="d-inline" onsubmit="return confirm('Supprimer ce fournisseur et sa clé ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-muted">Aucun fournisseur. Ajoutez-en un pour activer la rédaction et les images par IA.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <form method="POST" action="{{ route('admin.ai-usages.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-header"><h2 class="h5 mb-0">Fournisseur par usage</h2></div>
        <div class="card-body">
          <div class="row g-4">
            @foreach($usages as $usage => $meta)
              @php($setting = $settings->get($usage))
              <div class="col-lg-6">
                <div class="border rounded p-3 h-100">
                  <h3 class="h6">{{ $meta['label'] }}</h3>
                  <p class="small text-muted mb-2">Actuellement : {{ $sources[$usage] }}</p>
                  <div class="row g-2">
                    <div class="col-md-7">
                      <label class="form-label small" for="usage_{{ $usage }}_provider">Fournisseur</label>
                      <select id="usage_{{ $usage }}_provider" name="usages[{{ $usage }}][provider_id]" class="form-select form-select-sm">
                        <option value="">Aucun (génération locale)</option>
                        @foreach($providers as $provider)
                          @if($meta['kind'] !== 'image' || $provider->supportsImages())
                            <option value="{{ $provider->id }}" @selected(old("usages.$usage.provider_id", $setting?->ai_provider_id) == $provider->id)>{{ $provider->name }}</option>
                          @endif
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-5">
                      <label class="form-label small" for="usage_{{ $usage }}_model">Modèle (optionnel)</label>
                      <input id="usage_{{ $usage }}_model" name="usages[{{ $usage }}][model]" value="{{ old("usages.$usage.model", $setting?->model) }}" maxlength="120" class="form-control form-control-sm" placeholder="Modèle du fournisseur">
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Enregistrer les choix</button></div>
      </form>
    </div>
  </div>
@endsection
