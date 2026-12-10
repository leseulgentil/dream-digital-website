@extends('layouts/layoutMaster')

@section('title', 'Pages du site -- Admin Dream Digital')

@php
  $badge = [
    'published' => ['bg-label-success', 'Modifiée, publiée'],
    'draft' => ['bg-label-warning', 'Brouillon'],
    'pending' => ['bg-label-info', 'Publiée, brouillon en cours'],
    'mockup' => ['bg-label-secondary', 'Maquette'],
    'fallback' => ['bg-label-info', 'Français affiché'],
    'missing' => ['bg-label-danger', 'Absente'],
  ];
  $groupLabels = [
    'accueil' => 'Accueil', 'services' => 'Services', 'plateformes' => 'Plateformes', 'developpeurs' => 'Développeurs',
    'couverture' => 'Couverture', 'ressources' => 'Ressources', 'operateurs' => 'Opérateurs', 'entreprises' => 'Entreprises',
    'mobilite' => 'Mobilité', 'tarifs' => 'Tarifs', 'contact' => 'Contact', 'legal' => 'Légal', 'a-propos' => 'À propos', 'recherche' => 'Recherche',
  ];
@endphp

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Pages du site</h1>
            <p class="mb-0 text-muted">Modifiez les textes, images, liens et le référencement de chaque page du site, en français et en anglais. Tant qu’une page n’est pas modifiée, le site affiche le contenu de la maquette.</p>
          </div>
          <a href="{{ route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/_menu']) }}" class="btn btn-outline-primary align-self-start">
            Menu principal <span class="badge {{ $badge[$menu['state']][0] }} ms-1">{{ $badge[$menu['state']][1] }}</span>
          </a>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Rechercher une page (titre ou adresse)">
            <button class="btn btn-primary">Rechercher</button>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Page</th><th>Français</th><th>Anglais</th></tr></thead>
            <tbody>
              @forelse($groups as $group => $items)
                <tr class="table-light"><td colspan="3" class="fw-semibold small text-uppercase">{{ $groupLabels[$group] ?? ucfirst($group) }}</td></tr>
                @foreach($items as $row)
                  <tr>
                    <td>
                      <div class="fw-medium">{{ $row['title'] }}</div>
                      <div class="small text-muted"><code>{{ $row['path'] }}</code></div>
                    </td>
                    @foreach(['fr', 'en'] as $loc)
                      <td class="text-nowrap">
                        <span class="badge {{ $badge[$row[$loc]['state']][0] }}">{{ $badge[$row[$loc]['state']][1] }}</span>
                        <a href="{{ route('admin.site-pages.edit', ['locale' => $loc, 'path' => $row['path']]) }}" class="btn btn-sm btn-outline-primary ms-2">Modifier</a>
                        <a href="{{ $row['url_' . $loc] }}" target="_blank" rel="noopener" class="btn btn-sm btn-icon btn-text-secondary" title="Voir sur le site"><i class="bx bx-link-external"></i></a>
                        @if($row[$loc]['updated_at'])<div class="small text-muted">{{ $row[$loc]['updated_at']->format('d/m/Y H:i') }}</div>@endif
                      </td>
                    @endforeach
                  </tr>
                @endforeach
              @empty
                <tr><td colspan="3" class="text-center text-muted py-5">Aucune page trouvée.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
