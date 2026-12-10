@extends('layouts/layoutMaster')

@section('title', 'Suppression des données -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Suppression des données</h1>
            <p class="mb-0 text-muted">Demandes reçues depuis la page publique « Suppression des données ». Chaque demande a une date limite de réponse.</p>
          </div>
          <form method="GET" action="{{ route('admin.data-deletion.index') }}" class="d-flex gap-2 align-self-start">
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

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Référence</th>
                <th>Demandeur</th>
                <th>Statut</th>
                <th>Reçue le</th>
                <th>Date limite</th>
              </tr>
            </thead>
            <tbody>
              @forelse($requests as $item)
                <tr>
                  <td><a href="{{ route('admin.data-deletion.show', $item) }}" class="font-monospace">{{ $item->reference }}</a></td>
                  <td>
                    <strong>{{ $item->full_name }}</strong>
                    <div class="small text-muted">{{ $item->email }}</div>
                  </td>
                  <td><span class="badge bg-label-primary">{{ $item->statusLabel() }}</span></td>
                  <td class="small text-muted">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                  <td class="small {{ $item->isOverdue() ? 'text-danger fw-semibold' : 'text-muted' }}">
                    {{ $item->due_at?->format('d/m/Y') ?? '--' }}
                    @if($item->isOverdue()) · en retard @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-5">Aucune demande de suppression.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($requests->hasPages())
          <div class="card-footer">{{ $requests->links() }}</div>
        @endif
      </div>
    </div>
  </div>
@endsection
