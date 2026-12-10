@extends('layouts/layoutMaster')

@section('title', 'Boîte de réception -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Boîte de réception</h1>
            <p class="mb-0 text-muted">Toutes les demandes du site au même endroit : formulaires (contact, devis, partenariats…) et demandes de suppression des données.</p>
          </div>
          @if($canManage)
            <a href="{{ route('admin.inbox.export', request()->query()) }}" class="btn btn-outline-primary align-self-start">Exporter (CSV)</a>
          @endif
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-12">
      <div class="row g-4">
        @foreach([
          ['Nouvelles demandes', $counts['new_leads'], 'primary'],
          ['Demandes ouvertes', $counts['open_leads'], 'info'],
          ['Sans responsable', $counts['unassigned'], 'warning'],
          ['Suppressions en cours', $counts['open_deletions'], 'secondary'],
          ['Suppressions en retard', $counts['overdue_deletions'], 'danger'],
        ] as [$label, $value, $tone])
          <div class="col-6 col-lg">
            <div class="card h-100"><div class="card-body">
              <div class="text-muted small">{{ $label }}</div>
              <div class="h3 mb-0 text-{{ $tone }}">{{ $value }}</div>
            </div></div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
              <label class="form-label" for="f-kind">Type</label>
              <select id="f-kind" name="kind" class="form-select">
                <option value="">Tous</option>
                @foreach($kinds as $key => $label)
                  <option value="{{ $key }}" @selected(($filters['kind'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label" for="f-state">État</label>
              <select id="f-state" name="state" class="form-select">
                <option value="open" @selected(($filters['state'] ?? 'open') === 'open')>À traiter</option>
                <option value="closed" @selected(($filters['state'] ?? '') === 'closed')>Traitées</option>
                <option value="all" @selected(($filters['state'] ?? '') === 'all')>Toutes</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label" for="f-assigned">Responsable</label>
              <select id="f-assigned" name="assigned" class="form-select">
                <option value="all">Tous</option>
                <option value="me" @selected(($filters['assigned'] ?? '') === 'me')>Moi</option>
                <option value="none" @selected(($filters['assigned'] ?? '') === 'none')>Personne</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="f-q">Recherche</label>
              <input type="search" id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="nom, e-mail, entreprise, référence">
            </div>
            <div class="col-md-2 d-flex gap-2">
              <button type="submit" class="btn btn-primary">Filtrer</button>
              <a href="{{ route('admin.inbox.index') }}" class="btn btn-outline-secondary">×</a>
            </div>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr><th>Reçue</th><th>Type</th><th>Contact</th><th>Formulaire / réf.</th><th>Statut</th><th>Responsable</th><th></th></tr>
            </thead>
            <tbody>
              @forelse($items as $item)
                @php
                  $url = $item->kind === 'deletion' ? route('admin.data-deletion.show', $item->id) : route('admin.contact-leads.show', $item->id);
                  $overdue = $item->kind === 'deletion' && $item->due_at && \Illuminate\Support\Carbon::parse($item->due_at)->isPast() && in_array($item->status, \App\Services\Inbox\Inbox::OPEN_STATUSES, true);
                @endphp
                <tr>
                  <td class="text-nowrap small">{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td>
                  <td><span class="badge {{ $item->kind === 'deletion' ? 'bg-label-warning' : 'bg-label-primary' }}">{{ $kinds[$item->kind] }}</span></td>
                  <td>
                    <a href="{{ $url }}" class="fw-medium">{{ $item->full_name }}</a>
                    <div class="small text-muted">{{ $item->email }}@if($item->company_name) · {{ $item->company_name }}@endif</div>
                  </td>
                  <td class="small">
                    {{ $item->kind === 'lead' ? (config('dream-digital.forms.forms.' . ($item->category ?: 'contact') . '.label.fr') ?? $item->category) : $item->category }}
                    @if($overdue)<span class="badge bg-label-danger ms-1">En retard</span>@endif
                  </td>
                  <td>{{ \App\Services\Inbox\Inbox::statusLabel($item->kind, $item->status) }}</td>
                  <td style="min-width: 180px">
                    @if($canAssign[$item->kind] ?? false)
                      <form method="POST" action="{{ route('admin.inbox.assign', [$item->kind, $item->id]) }}">
                        @csrf
                        @method('PUT')
                        <select name="assigned_to" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Responsable">
                          <option value="">Personne</option>
                          @foreach($assignees[$item->kind] ?? [] as $u)
                            <option value="{{ $u->id }}" @selected((int) $item->assigned_to === $u->id)>{{ $u->name }}</option>
                          @endforeach
                        </select>
                      </form>
                    @else
                      <span class="small">{{ $item->assigned_to ? ($userNames[$item->assigned_to] ?? '—') : 'Personne' }}</span>
                    @endif
                  </td>
                  <td><a href="{{ $url }}" class="btn btn-sm btn-outline-primary">Ouvrir</a></td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">Aucune demande pour ces filtres.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body">{{ $items->links() }}</div>
      </div>
    </div>

    @if($canManage)
      <div class="col-lg-8">
        <div class="card">
          <div class="card-body">
            <h2 class="h5">Alertes e-mail</h2>
            <p class="text-muted small">Un e-mail est envoyé à chaque nouvelle demande, sans le message du visiteur : il contient un lien vers la fiche dans l’admin.</p>
            <form method="POST" action="{{ route('admin.inbox.settings.update') }}">
              @csrf
              @method('PUT')
              <div class="form-check form-switch mb-3">
                <input type="hidden" name="alert_enabled" value="0">
                <input class="form-check-input" type="checkbox" id="alert_enabled" name="alert_enabled" value="1" @checked($alertEnabled)>
                <label class="form-check-label" for="alert_enabled">Envoyer les alertes</label>
              </div>
              <label class="form-label" for="alert_emails">Destinataires (séparés par des virgules)</label>
              <input type="text" id="alert_emails" name="alert_emails" value="{{ old('alert_emails', $alertEmails) }}" class="form-control mb-3" placeholder="sales@dream-digital.info, support@dream-digital.info">
              <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection
