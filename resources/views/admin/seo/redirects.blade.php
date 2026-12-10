@extends('layouts/layoutMaster')

@section('title', 'Redirections -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Redirections</h1>
            <p class="mb-0 text-muted">Quand une adresse change, redirigez l’ancienne vers la nouvelle (301) pour garder le référencement et les liens partagés. Appliquées avant toute page, compteur de visites inclus.</p>
          </div>
          <div class="d-flex gap-2 align-self-start">
            <a href="{{ route('admin.seo.index') }}" class="btn btn-outline-secondary">SEO</a>
            <a href="{{ route('admin.seo.redirects.export') }}" class="btn btn-outline-primary">Exporter (CSV)</a>
          </div>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if(session('import_errors'))
      <div class="col-12"><div class="alert alert-warning" role="alert"><strong>Lignes ignorées :</strong><ul class="mb-0">@foreach(session('import_errors') as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-lg-7">
      <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="card h-100">
        @csrf
        <div class="card-header"><h2 class="h5 mb-0">Ajouter une redirection</h2></div>
        <div class="card-body row g-3">
          <div class="col-md-6">
            <label class="form-label" for="from_path">Ancienne adresse</label>
            <input id="from_path" name="from_path" value="{{ old('from_path') }}" required maxlength="500" class="form-control" placeholder="/fr/products/sms">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="to_url">Nouvelle adresse</label>
            <input id="to_url" name="to_url" value="{{ old('to_url') }}" maxlength="500" class="form-control" placeholder="/fr/services/sms">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="status_code">Type</label>
            <select id="status_code" name="status_code" class="form-select">
              @foreach($codes as $code => $label)
                <option value="{{ $code }}" @selected((int) old('status_code', 301) === $code)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="note">Note</label>
            <input id="note" name="note" value="{{ old('note') }}" maxlength="255" class="form-control" placeholder="Refonte décembre 2026">
          </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Ajouter</button></div>
      </form>
    </div>

    <div class="col-lg-5">
      <form method="POST" action="{{ route('admin.seo.redirects.import') }}" enctype="multipart/form-data" class="card h-100">
        @csrf
        <div class="card-header"><h2 class="h5 mb-0">Importer un fichier</h2></div>
        <div class="card-body">
          <p class="small text-muted">CSV (virgule ou point-virgule) : ancienne adresse, nouvelle adresse, code (301 par défaut). Une adresse déjà présente est mise à jour.</p>
          <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="form-control" aria-label="Fichier CSV">
        </div>
        <div class="card-footer text-end"><button class="btn btn-outline-primary">Importer</button></div>
      </form>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="h5 mb-0">{{ $redirects->total() }} redirection(s)</h2>
          <form method="GET" class="d-flex gap-2"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Rechercher"><button class="btn btn-sm btn-outline-primary">OK</button></form>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>Ancienne adresse</th><th>Nouvelle adresse</th><th>Type</th><th>Actif</th><th>Visites</th><th></th></tr></thead>
            <tbody>
              @forelse($redirects as $redirect)
                <tr>
                  <form method="POST" action="{{ route('admin.seo.redirects.update', $redirect) }}" id="redirect-{{ $redirect->id }}">@csrf @method('PUT')</form>
                  <td><input form="redirect-{{ $redirect->id }}" name="from_path" value="{{ $redirect->from_path }}" class="form-control form-control-sm" aria-label="Ancienne adresse"></td>
                  <td><input form="redirect-{{ $redirect->id }}" name="to_url" value="{{ $redirect->to_url }}" class="form-control form-control-sm" aria-label="Nouvelle adresse"></td>
                  <td>
                    <select form="redirect-{{ $redirect->id }}" name="status_code" class="form-select form-select-sm" aria-label="Type">
                      @foreach($codes as $code => $label)<option value="{{ $code }}" @selected($redirect->status_code === $code)>{{ $code }}</option>@endforeach
                    </select>
                  </td>
                  <td>
                    <input form="redirect-{{ $redirect->id }}" type="hidden" name="is_active" value="0">
                    <input form="redirect-{{ $redirect->id }}" type="checkbox" name="is_active" value="1" class="form-check-input" @checked($redirect->is_active) aria-label="Active">
                  </td>
                  <td class="small">{{ $redirect->hits }}@if($redirect->last_hit_at)<br><span class="text-muted">{{ $redirect->last_hit_at->format('d/m/Y') }}</span>@endif</td>
                  <td class="text-end text-nowrap">
                    <button form="redirect-{{ $redirect->id }}" class="btn btn-sm btn-outline-primary">Enregistrer</button>
                    <form method="POST" action="{{ route('admin.seo.redirects.destroy', $redirect) }}" class="d-inline" onsubmit="return confirm('Supprimer cette redirection ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-muted">Aucune redirection.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body">{{ $redirects->links() }}</div>
      </div>
    </div>
  </div>
@endsection
