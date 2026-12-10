@extends('layouts/layoutMaster')

@section('title', 'Demande -- Admin Dream Digital')

@section('content')
  @php
    $canManage = auth()->user()?->hasPermission(\App\Models\RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE);
    $details = $lead->details ?? [];
  @endphp
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <a href="{{ route('admin.contact-leads.index') }}" class="small">&larr; Toutes les demandes</a>
            <h1 class="h3 mb-1 mt-2">{{ $lead->full_name }}</h1>
            <p class="mb-0 text-muted">{{ $lead->company_name ?? 'Sans société' }} · {{ $lead->formLabel() }} · reçue le {{ $lead->created_at?->format('d/m/Y H:i') }}</p>
          </div>
          <span class="badge bg-label-primary align-self-start fs-6">{{ $lead->statusLabel() }}</span>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-lg-8">
      <div class="card mb-6">
        <div class="card-header"><h2 class="h5 mb-0">Coordonnées</h2></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a></dd>
            <dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8">{{ $lead->phone ?? '--' }}</dd>
            <dt class="col-sm-4">Langue</dt><dd class="col-sm-8">{{ strtoupper($lead->locale) }}</dd>
            <dt class="col-sm-4">Pays du site</dt><dd class="col-sm-8">{{ $lead->country_code ? strtoupper($lead->country_code) : 'Global' }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-6">
        <div class="card-header"><h2 class="h5 mb-0">Demande</h2></div>
        <div class="card-body">
          <dl class="row">
            <dt class="col-sm-4">Service</dt><dd class="col-sm-8">{{ $lead->service_interest ?? '--' }}</dd>
            <dt class="col-sm-4">Volume mensuel</dt><dd class="col-sm-8">{{ $lead->monthly_volume ?? '--' }}</dd>
            @foreach($details as $key => $value)
              <dt class="col-sm-4">{{ $fields[$key]['label']['fr'] ?? $key }}</dt>
              <dd class="col-sm-8">{{ is_array($value) ? implode(', ', $value) : $value }}</dd>
            @endforeach
          </dl>
          <div class="border rounded p-3 bg-body" style="white-space: pre-line">{{ $lead->message !== '' ? $lead->message : 'Pas de message.' }}</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Origine</h2></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Page</dt><dd class="col-sm-8 text-break">{{ $lead->source_page ?? '--' }}</dd>
            <dt class="col-sm-4">Consentement</dt><dd class="col-sm-8">{{ $lead->consent_at?->format('d/m/Y H:i') ?? 'Non enregistré (ancien formulaire)' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Traitement</h2></div>
        <div class="card-body">
          @if($canManage)
            <form method="POST" action="{{ route('admin.contact-leads.update', $lead) }}" class="d-flex flex-column gap-3">
              @csrf
              @method('PUT')
              <div>
                <label class="form-label" for="status">Statut</label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                  @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('status', $lead->status) === $key)>{{ $label }}</option>
                  @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div>
                <label class="form-label" for="assigned_to">Assignée à</label>
                <select id="assigned_to" name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
                  <option value="">Personne</option>
                  @foreach($assignees as $user)
                    <option value="{{ $user->id }}" @selected((int) old('assigned_to', $lead->assigned_to) === $user->id)>{{ $user->name }}</option>
                  @endforeach
                </select>
                @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div>
                <label class="form-label" for="internal_notes">Notes internes</label>
                <textarea id="internal_notes" name="internal_notes" rows="5" class="form-control @error('internal_notes') is-invalid @enderror">{{ old('internal_notes', $lead->internal_notes) }}</textarea>
                @error('internal_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
            <form method="POST" action="{{ route('admin.contact-leads.destroy', $lead) }}" class="mt-4 pt-4 border-top" onsubmit="return confirm('Supprimer définitivement cette demande et les données du contact ?');">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-danger w-100">Supprimer la demande</button>
            </form>
          @else
            <dl class="mb-0">
              <dt>Assignée à</dt><dd>{{ $lead->assignee?->name ?? 'Personne' }}</dd>
              <dt>Notes internes</dt><dd style="white-space: pre-line">{{ $lead->internal_notes ?? '--' }}</dd>
            </dl>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
