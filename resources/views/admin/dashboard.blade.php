@extends('layouts/layoutMaster')

@section('title', 'Tableau de bord')

@section('content')
  @php
    $tone = fn (string $status): string => match ($status) {
      'operational' => 'success',
      'degraded', 'maintenance' => 'warning',
      'partial_outage', 'major_outage' => 'danger',
      default => 'secondary',
    };
  @endphp

  <div class="adm-page-head">
    <div>
      <p class="adm-eyebrow">Pilotage</p>
      <h1 class="h3 mb-1">Bonjour {{ \Illuminate\Support\Str::before(auth()->user()?->name ?? '', ' ') }}</h1>
      <p class="mb-0 text-muted">Ce qui demande votre attention aujourd’hui sur le site Dream Digital.</p>
    </div>
  </div>

  @if ($kpis)
    <div class="adm-kpis mb-6">
      @foreach ($kpis as $kpi)
        <div class="adm-kpi{{ ! empty($kpi['alert']) ? ' is-alert' : '' }}">
          <span class="adm-kpi-label">{{ $kpi['label'] }}</span>
          <strong class="adm-kpi-value">{{ $kpi['value'] }}</strong>
          <span class="adm-kpi-note">{{ $kpi['note'] }}</span>
        </div>
      @endforeach
    </div>
  @endif

  <div class="row g-6">
    @if ($canLeads)
      <div class="col-xl-7">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Dernières demandes</h2>
            @if (\Illuminate\Support\Facades\Route::has('admin.inbox.index'))
              <a class="small fw-semibold" href="{{ route('admin.inbox.index') }}">Tout voir</a>
            @endif
          </div>
          @if ($latestLeads->isEmpty())
            <div class="card-body text-muted">Aucune demande pour le moment.</div>
          @else
            <div class="table-responsive">
              <table class="table mb-0">
                <thead><tr><th>Contact</th><th>Formulaire</th><th>Statut</th><th>Reçue</th></tr></thead>
                <tbody>
                  @foreach ($latestLeads as $lead)
                    <tr>
                      <td><a href="{{ route('admin.contact-leads.show', $lead) }}">{{ $lead->full_name }}</a><div class="small text-muted">{{ $lead->company_name }}</div></td>
                      <td>{{ $lead->formLabel() }}</td>
                      <td><span class="badge bg-label-{{ $lead->status === 'new' ? 'primary' : 'secondary' }}">{{ $lead->statusLabel() }}</span></td>
                      <td class="text-nowrap">{{ $lead->created_at?->diffForHumans() }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    @endif

    <div class="{{ $canLeads ? 'col-xl-5' : 'col-xl-6' }}">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="h5 mb-0">État des services</h2>
          @if ($shortcuts->firstWhere('route', 'admin.service-status.index'))
            <a class="small fw-semibold" href="{{ route('admin.service-status.index') }}">Gérer</a>
          @endif
        </div>
        <div class="card-body">
          @forelse ($services as $service)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>{{ $service->name_fr }}</span>
              <span class="badge bg-label-{{ $tone((string) $service->status) }}">{{ $service->statusLabel() }}</span>
            </div>
          @empty
            <p class="mb-0 text-muted">Aucun service suivi pour le moment.</p>
          @endforelse
        </div>
      </div>
    </div>

    @if ($activity->isNotEmpty())
      <div class="col-xl-7">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Activité récente</h2>
            <a class="small fw-semibold" href="{{ route('admin.activity-log.index') }}">Journal complet</a>
          </div>
          <ul class="list-unstyled mb-0 card-body">
            @foreach ($activity as $entry)
              <li class="d-flex justify-content-between gap-3 py-2 border-bottom">
                <span><strong>{{ $entry->user?->name ?? 'Système' }}</strong> · {{ $entry->description ?: $entry->eventLabel() }}</span>
                <span class="small text-muted text-nowrap">{{ $entry->created_at?->diffForHumans() }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    @if ($shortcuts->isNotEmpty())
      <div class="{{ $activity->isNotEmpty() ? 'col-xl-5' : 'col-xl-6' }}">
        <div class="card h-100">
          <div class="card-header">
            <h2 class="h5 mb-0">Raccourcis · {{ auth()->user()?->roleLabel() }}</h2>
          </div>
          <div class="card-body d-grid gap-2">
            @foreach ($shortcuts as $shortcut)
              <a class="btn btn-outline-primary justify-content-start" href="{{ route($shortcut['route']) }}">{{ $shortcut['label'] }}</a>
            @endforeach
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection
