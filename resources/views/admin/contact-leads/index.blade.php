@extends('layouts/layoutMaster')

@section('title', 'Demandes de contact -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Demandes de contact</h1>
            <p class="mb-0 text-muted">Demandes entrantes depuis les formulaires publics Dream Digital (contact, commercial, support, interconnexion, demande de tarif).</p>
          </div>
          <form method="GET" action="{{ route('admin.contact-leads.index') }}" class="d-flex flex-wrap gap-2 align-self-start">
            <select name="form_type" class="form-select" aria-label="Type de formulaire">
              <option value="">Tous les formulaires</option>
              @foreach($formTypes as $key => $label)
                <option value="{{ $key }}" @selected($formType === $key)>{{ $label }}</option>
              @endforeach
            </select>
            <select name="status" class="form-select" aria-label="Statut">
              <option value="">Tous les statuts</option>
              @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
              @endforeach
            </select>
            <button type="submit" class="btn btn-outline-primary">Filtrer</button>
          </form>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Contact</th>
                <th>Formulaire</th>
                <th>Société</th>
                <th>Service</th>
                <th>Volume</th>
                <th>Statut</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              @forelse($leads as $lead)
                <tr>
                  <td>
                    <a href="{{ route('admin.contact-leads.show', $lead) }}"><strong>{{ $lead->full_name }}</strong></a>
                    <div class="small text-muted">{{ $lead->email }}</div>
                    @if($lead->phone)
                      <div class="small text-muted">{{ $lead->phone }}</div>
                    @endif
                  </td>
                  <td><span class="badge bg-label-info">{{ $lead->formLabel() }}</span></td>
                  <td>{{ $lead->company_name ?? '--' }}</td>
                  <td>{{ $lead->service_interest ?? '--' }}</td>
                  <td>{{ $lead->monthly_volume ?? '--' }}</td>
                  <td><span class="badge bg-label-primary">{{ $lead->statusLabel() }}</span></td>
                  <td class="small text-muted">{{ $lead->created_at?->format('Y-m-d H:i') }}</td>
                </tr>
                <tr>
                  <td colspan="7" class="border-top-0 pt-0">
                    <div class="text-muted">{{ \Illuminate\Support\Str::limit($lead->message, 240) }}</div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center text-muted py-5">Aucun lead pour le moment.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($leads->hasPages())
          <div class="card-footer">
            {{ $leads->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
