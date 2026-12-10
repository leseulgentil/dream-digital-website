@extends('layouts/layoutMaster')

@section('title', 'Journal d’activité -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h1 class="h3 mb-2">Journal d’activité</h1>
          <p class="mb-0 text-muted">Connexions, échecs de connexion, sécurité des comptes et modifications faites dans l’admin. Seuls les noms des champs modifiés sont conservés, jamais leurs valeurs.</p>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
              <label class="form-label" for="f-user">Utilisateur</label>
              <select id="f-user" name="user_id" class="form-select">
                <option value="">Tous</option>
                @foreach($users as $u)
                  <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label" for="f-event">Type</label>
              <select id="f-event" name="event" class="form-select">
                <option value="">Tous</option>
                @foreach($events as $key => $label)
                  <option value="{{ $key }}" @selected(($filters['event'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label" for="f-from">Du</label>
              <input type="date" id="f-from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-2">
              <label class="form-label" for="f-to">Au</label>
              <input type="date" id="f-to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-2">
              <label class="form-label" for="f-q">Recherche</label>
              <input type="search" id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="texte ou IP">
            </div>
            <div class="col-12 d-flex gap-2">
              <button type="submit" class="btn btn-primary">Filtrer</button>
              <a href="{{ route('admin.activity-log.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr><th>Date</th><th>Utilisateur</th><th>Type</th><th>Détail</th><th>IP</th></tr>
            </thead>
            <tbody>
              @forelse($logs as $log)
                <tr>
                  <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                  <td>{{ $log->user?->name ?? '—' }}</td>
                  <td>
                    <span @class(['badge', 'bg-label-danger' => str_contains($log->event, 'failed'), 'bg-label-warning' => str_starts_with($log->event, 'security.') || $log->event === 'deleted', 'bg-label-primary' => ! str_contains($log->event, 'failed') && ! str_starts_with($log->event, 'security.') && $log->event !== 'deleted'])>{{ $log->eventLabel() }}</span>
                  </td>
                  <td>
                    {{ $log->description }}
                    @if(!empty($log->properties['champs']))
                      <div class="small text-muted">Champs : {{ implode(', ', $log->properties['champs']) }}</div>
                    @endif
                  </td>
                  <td class="small text-muted" title="{{ $log->user_agent }}">{{ $log->ip_address }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-5">Aucune activité pour ces filtres.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body">{{ $logs->links() }}</div>
      </div>
    </div>
  </div>
@endsection
