@extends('layouts/layoutMaster')

@section('title', ($provider->exists ? 'Modifier' : 'Ajouter') . ' un fournisseur IA -- Admin Dream Digital')

@section('content')
  <div class="card">
    <div class="card-header">
      <h1 class="h4 mb-1">{{ $provider->exists ? 'Modifier ' . $provider->name : 'Ajouter un fournisseur IA' }}</h1>
      <p class="text-muted mb-0">La clé est chiffrée en base et n’est plus jamais affichée.</p>
    </div>
    <form method="POST" action="{{ $provider->exists ? route('admin.ai-providers.update', $provider) : route('admin.ai-providers.store') }}" class="card-body row g-4">
      @csrf
      @if($provider->exists) @method('PUT') @endif

      <div class="col-md-6">
        <label class="form-label" for="name">Nom</label>
        <input id="name" name="name" value="{{ old('name', $provider->name) }}" maxlength="120" required class="form-control @error('name') is-invalid @enderror" placeholder="OpenAI production">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="driver">Type</label>
        <select id="driver" name="driver" class="form-select @error('driver') is-invalid @enderror">
          @foreach($drivers as $key => $driver)
            <option value="{{ $key }}" @selected(old('driver', $provider->driver) === $key)>{{ $driver['label'] }}</option>
          @endforeach
        </select>
        @error('driver')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Images possibles avec OpenAI et Google Gemini.</small>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="api_key">Clé d’API</label>
        <input id="api_key" name="api_key" type="password" autocomplete="new-password" maxlength="500" class="form-control @error('api_key') is-invalid @enderror"
               placeholder="{{ $provider->exists ? 'Laisser vide pour garder la clé actuelle (' . $provider->maskedKey() . ')' : 'sk-…' }}" @required(! $provider->exists)>
        @error('api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="base_url">Adresse de l’API <small class="text-muted">(uniquement pour « Compatible OpenAI », en https)</small></label>
        <input id="base_url" name="base_url" type="url" value="{{ old('base_url', $provider->base_url) }}" maxlength="300" class="form-control @error('base_url') is-invalid @enderror" placeholder="Par défaut selon le type">
        @error('base_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="text_model">Modèle de texte</label>
        <input id="text_model" name="text_model" value="{{ old('text_model', $provider->text_model) }}" maxlength="120" class="form-control @error('text_model') is-invalid @enderror" placeholder="{{ $drivers[$provider->driver]['text_model'] ?? '' }}">
        @error('text_model')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="image_model">Modèle d’image</label>
        <input id="image_model" name="image_model" value="{{ old('image_model', $provider->image_model) }}" maxlength="120" class="form-control" placeholder="{{ $drivers[$provider->driver]['image_model'] ?? '' }}">
      </div>
      <div class="col-12">
        <div class="form-check form-switch">
          <input type="hidden" name="is_active" value="0">
          <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $provider->is_active))>
          <label class="form-check-label" for="is_active">Actif</label>
        </div>
      </div>
      <div class="col-12 d-flex justify-content-end gap-2">
        <a href="{{ route('admin.ai-providers.index') }}" class="btn btn-outline-secondary">Annuler</a>
        <button class="btn btn-primary">Enregistrer</button>
      </div>
    </form>
  </div>
@endsection
