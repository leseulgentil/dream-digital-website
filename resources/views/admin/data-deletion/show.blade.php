@extends('layouts/layoutMaster')

@section('title', 'Demande de suppression -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <a href="{{ route('admin.data-deletion.index') }}" class="small">&larr; Toutes les demandes</a>
            <h1 class="h3 mb-1 mt-2 font-monospace">{{ $item->reference }}</h1>
            <p class="mb-0 text-muted">Reçue le {{ $item->created_at?->format('d/m/Y H:i') }} · réponse attendue avant le {{ $item->due_at?->format('d/m/Y') ?? '--' }}</p>
          </div>
          <span class="badge {{ $item->isOverdue() ? 'bg-label-danger' : 'bg-label-primary' }} align-self-start fs-6">{{ $item->statusLabel() }}{{ $item->isOverdue() ? ' · en retard' : '' }}</span>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Demandeur</h2></div>
        <div class="card-body">
          <dl class="row">
            <dt class="col-sm-4">Nom</dt><dd class="col-sm-8">{{ $item->full_name }}</dd>
            <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8">{{ $item->email }}</dd>
            <dt class="col-sm-4">Téléphone concerné</dt><dd class="col-sm-8">{{ $item->phone ?? '--' }}</dd>
            <dt class="col-sm-4">Données concernées</dt>
            <dd class="col-sm-8">
              @forelse($item->scopes ?? [] as $scope)
                <span class="badge bg-label-secondary me-1">{{ $scopeLabels[$scope]['fr'] ?? $scope }}</span>
              @empty
                Non précisé
              @endforelse
            </dd>
            <dt class="col-sm-4">Consentement</dt><dd class="col-sm-8">{{ $item->consent_at?->format('d/m/Y H:i') ?? '--' }}</dd>
          </dl>
          <div class="border rounded p-3 bg-body" style="white-space: pre-line">{{ $item->message ?: 'Pas de précision.' }}</div>
          <p class="small text-muted mt-3 mb-0">Avant de supprimer, vérifiez l’identité du demandeur (par exemple par un code envoyé au numéro concerné) et les données à conserver pour raisons légales.</p>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Traitement</h2></div>
        <div class="card-body">
          <form method="POST" action="{{ route('admin.data-deletion.update', $item) }}" class="d-flex flex-column gap-3">
            @csrf
            @method('PUT')
            <div>
              <label class="form-label" for="status">Statut</label>
              <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                @foreach($statuses as $key => $label)
                  <option value="{{ $key }}" @selected(old('status', $item->status) === $key)>{{ $label }}</option>
                @endforeach
              </select>
              @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
              <label class="form-label" for="assigned_to">Responsable</label>
              <select id="assigned_to" name="assigned_to" class="form-select mb-3">
                <option value="">Non attribuée</option>
                @foreach($assignees as $assignee)
                  <option value="{{ $assignee->id }}" @selected((string) old('assigned_to', $item->assigned_to) === (string) $assignee->id)>{{ $assignee->name }}</option>
                @endforeach
              </select>
              <label class="form-label" for="processing_note">Note de traitement</label>
              <textarea id="processing_note" name="processing_note" rows="5" class="form-control @error('processing_note') is-invalid @enderror">{{ old('processing_note', $item->processing_note) }}</textarea>
              @error('processing_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </form>
          @if($item->processed_at)
            <p class="small text-muted mt-3 mb-0">Clôturée le {{ $item->processed_at->format('d/m/Y H:i') }} par {{ $item->processor?->name ?? '--' }}.</p>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
