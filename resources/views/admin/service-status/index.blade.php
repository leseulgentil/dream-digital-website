@extends('layouts/layoutMaster')

@section('title', 'Statut des services -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Statut des services</h1>
            <p class="mb-0 text-muted">Alimente la page publique « Statut des services » (données publiées via <code>/api/status</code>). Saisie manuelle en attendant un outil de supervision.</p>
          </div>
          <a href="{{ route('admin.service-status.incidents.create') }}" class="btn btn-primary align-self-start">
            <i class="bx bx-plus me-1"></i> Déclarer un incident
          </a>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Services</h2></div>
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead>
              <tr>
                <th>Service</th>
                <th>État</th>
                <th>Visible</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($services as $service)
                <tr>
                  <td>
                    <strong>{{ $service->name_fr }}</strong>
                    <div class="small text-muted">{{ $service->description_fr }}</div>
                  </td>
                  <td colspan="3">
                    <form method="POST" action="{{ route('admin.service-status.services.update', $service) }}" class="d-flex flex-wrap align-items-center gap-3">
                      @csrf
                      @method('PUT')
                      <select name="status" class="form-select w-auto" aria-label="État de {{ $service->name_fr }}">
                        @foreach($statuses as $key => $labels)
                          <option value="{{ $key }}" @selected($service->status === $key)>{{ $labels['fr'] }}</option>
                        @endforeach
                      </select>
                      <div class="form-check mb-0">
                        <input type="hidden" name="is_public" value="0">
                        <input class="form-check-input" type="checkbox" name="is_public" value="1" id="public-{{ $service->id }}" @checked($service->is_public)>
                        <label class="form-check-label" for="public-{{ $service->id }}">Page publique</label>
                      </div>
                      <button type="submit" class="btn btn-sm btn-outline-primary ms-auto">Enregistrer</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-5">Aucun service. Lancez le seeder ServiceStatusSeeder.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Incidents</h2></div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Incident</th>
                <th>Service</th>
                <th>Gravité</th>
                <th>Statut</th>
                <th>Début</th>
                <th>Publié</th>
              </tr>
            </thead>
            <tbody>
              @forelse($incidents as $incident)
                <tr>
                  <td><a href="{{ route('admin.service-status.incidents.edit', $incident) }}">{{ $incident->title_fr }}</a></td>
                  <td>{{ $incident->service?->name_fr }}</td>
                  <td>{{ \App\Models\ServiceIncident::SEVERITIES[$incident->severity] ?? $incident->severity }}</td>
                  <td><span class="badge {{ $incident->isOpen() ? 'bg-label-warning' : 'bg-label-success' }}">{{ \App\Models\ServiceIncident::STATUSES[$incident->status] ?? $incident->status }}</span></td>
                  <td class="small text-muted">{{ $incident->started_at?->format('d/m/Y H:i') }}</td>
                  <td>{{ $incident->is_published ? 'Oui' : 'Non' }}</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-5">Aucun incident déclaré.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($incidents->hasPages())
          <div class="card-footer">{{ $incidents->links() }}</div>
        @endif
      </div>
    </div>
  </div>
@endsection
