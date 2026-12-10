@extends('layouts/layoutMaster')

@section('title', 'Incident -- Admin Dream Digital')

@section('content')
  @php($editing = $incident->exists)
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <a href="{{ route('admin.service-status.index') }}" class="small">&larr; Statut des services</a>
          <h1 class="h3 mb-0 mt-2">{{ $editing ? 'Modifier l’incident' : 'Déclarer un incident' }}</h1>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <form method="POST" action="{{ $editing ? route('admin.service-status.incidents.update', $incident) : route('admin.service-status.incidents.store') }}" class="card-body row g-4">
          @csrf
          @if($editing) @method('PUT') @endif

          <div class="col-md-6">
            <label class="form-label" for="service_status_id">Service</label>
            <select id="service_status_id" name="service_status_id" class="form-select @error('service_status_id') is-invalid @enderror">
              @foreach($services as $service)
                <option value="{{ $service->id }}" @selected((int) old('service_status_id', $incident->service_status_id) === $service->id)>{{ $service->name_fr }}</option>
              @endforeach
            </select>
            @error('service_status_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-3">
            <label class="form-label" for="severity">Gravité</label>
            <select id="severity" name="severity" class="form-select @error('severity') is-invalid @enderror">
              @foreach($severities as $key => $label)
                <option value="{{ $key }}" @selected(old('severity', $incident->severity) === $key)>{{ $label }}</option>
              @endforeach
            </select>
            @error('severity')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-3">
            <label class="form-label" for="status">Statut</label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
              @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $incident->status) === $key)>{{ $label }}</option>
              @endforeach
            </select>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label class="form-label" for="title_fr">Titre (FR)</label>
            <input id="title_fr" name="title_fr" class="form-control @error('title_fr') is-invalid @enderror" value="{{ old('title_fr', $incident->title_fr) }}" required maxlength="190">
            @error('title_fr')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-6">
            <label class="form-label" for="title_en">Titre (EN)</label>
            <input id="title_en" name="title_en" class="form-control @error('title_en') is-invalid @enderror" value="{{ old('title_en', $incident->title_en) }}" maxlength="190">
            @error('title_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-6">
            <label class="form-label" for="body_fr">Détail (FR)</label>
            <textarea id="body_fr" name="body_fr" rows="4" class="form-control @error('body_fr') is-invalid @enderror">{{ old('body_fr', $incident->body_fr) }}</textarea>
            @error('body_fr')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-6">
            <label class="form-label" for="body_en">Détail (EN)</label>
            <textarea id="body_en" name="body_en" rows="4" class="form-control @error('body_en') is-invalid @enderror">{{ old('body_en', $incident->body_en) }}</textarea>
            @error('body_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label class="form-label" for="started_at">Début</label>
            <input id="started_at" type="datetime-local" name="started_at" class="form-control @error('started_at') is-invalid @enderror" value="{{ old('started_at', $incident->started_at?->format('Y-m-d\TH:i')) }}" required>
            @error('started_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label class="form-label" for="resolved_at">Fin</label>
            <input id="resolved_at" type="datetime-local" name="resolved_at" class="form-control @error('resolved_at') is-invalid @enderror" value="{{ old('resolved_at', $incident->resolved_at?->format('Y-m-d\TH:i')) }}">
            @error('resolved_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check">
              <input type="hidden" name="is_published" value="0">
              <input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $incident->is_published))>
              <label class="form-check-label" for="is_published">Publier sur la page publique</label>
            </div>
          </div>

          <div class="col-12">
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Enregistrer' : 'Déclarer l’incident' }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
