@extends('layouts/layoutMaster')

@section('title', 'Médias -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Médiathèque</h1>
            <p class="mb-0 text-muted">Images téléversées, textes alternatifs et endroits où elles sont utilisées. « Remplacer » change le fichier partout où l’image apparaît.</p>
          </div>
          <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-self-start">
            @csrf
            <select name="folder" class="form-select form-select-sm" style="width: auto" aria-label="Dossier">
              @foreach($folders as $key => $labelFolder)
                <option value="{{ $key }}">{{ $labelFolder }}</option>
              @endforeach
            </select>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" class="form-control form-control-sm" style="max-width: 240px" required aria-label="Image">
            <button class="btn btn-sm btn-primary"><i class="bx bx-upload me-1"></i> Téléverser</button>
          </form>
        </div>
        <div class="card-body pt-0">
          <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" style="max-width: 280px" placeholder="Rechercher">
            <select name="folder" class="form-select form-select-sm" style="width: auto" aria-label="Filtrer par dossier">
              <option value="">Tous les dossiers</option>
              @foreach($folders as $key => $labelFolder)
                <option value="{{ $key }}" @selected($folder === $key)>{{ $labelFolder }}</option>
              @endforeach
            </select>
            <button class="btn btn-sm btn-outline-primary">Filtrer</button>
          </form>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12">
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
      </div>
    @endif
    @if(session('error'))
      <div class="col-12">
        <div class="alert alert-warning" role="alert">{{ session('error') }}</div>
      </div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          @if($media->isEmpty())
            <p class="text-muted mb-0">Aucun media local pour le moment.</p>
          @else
            <div class="row g-4">
              @foreach($media as $item)
                @php($asset = $item['asset'])
                @php($usage = $item['usage'])
                @php($siteImages = $item['site_images'])
                @php($profiles = $item['profiles'])
                <div class="col-xl-6">
                  <article class="border rounded p-3 h-100">
                    <div class="row g-3">
                      <div class="col-md-5">
                        <img src="{{ asset(ltrim($asset->path, '/')) }}" alt="{{ $asset->alt_text ?? '' }}" class="img-fluid rounded mb-3" loading="lazy">
                        <h2 class="h6 mb-1 text-truncate">{{ $asset->filename }}</h2>
                        <code class="small d-block text-break">{{ $asset->path }}</code>
                        <p class="small text-muted mb-0 mt-2">
                          {{ $item['size_kb'] ? $item['size_kb'] . ' KB' : 'Taille inconnue' }}
                          @if($asset->width && $asset->height)
                            · {{ $asset->width }}×{{ $asset->height }}
                          @endif
                        </p>
                      </div>
                      <div class="col-md-7">
                        <form method="POST" action="{{ route('admin.media.replace', $asset) }}" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                          @csrf
                          <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" class="form-control form-control-sm" required aria-label="Nouveau fichier pour {{ $asset->filename }}">
                          <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Remplacer</button>
                        </form>
                        <form method="POST" action="{{ route('admin.media.update', $asset) }}" class="d-flex flex-column gap-3">
                          @csrf
                          @method('PUT')
                          <div>
                            <label class="form-label" for="alt_text_{{ $asset->id }}">Texte alternatif</label>
                            <input type="text" id="alt_text_{{ $asset->id }}" name="alt_text" maxlength="220" class="form-control" value="{{ old('alt_text', $asset->alt_text) }}">
                          </div>
                          <div>
                            <label class="form-label" for="credit_{{ $asset->id }}">Credit</label>
                            <input type="text" id="credit_{{ $asset->id }}" name="credit" maxlength="220" class="form-control" value="{{ old('credit', $asset->credit) }}">
                          </div>
                          <div>
                            <label class="form-label" for="source_url_{{ $asset->id }}">URL source</label>
                            <input type="url" id="source_url_{{ $asset->id }}" name="source_url" maxlength="500" class="form-control" value="{{ old('source_url', $asset->source_url) }}">
                          </div>
                          <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-sm btn-primary">
                              <i class="bx bx-save me-1"></i> Enregistrer
                            </button>
                          </div>
                        </form>

                        <div class="mt-3">
                          <h3 class="h6 mb-2">Utilisation</h3>
                          @if($usage->isEmpty() && $siteImages->isEmpty() && $profiles->isEmpty())
                            <p class="small text-muted mb-2">Cette image n’est utilisée nulle part.</p>
                            <form method="POST" action="{{ route('admin.media.destroy', $asset) }}" onsubmit="return confirm('Supprimer ce media du disque ?');">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bx bx-trash me-1"></i> Supprimer
                              </button>
                            </form>
                          @else
                            <ul class="small mb-0 ps-3">
                              @foreach($usage as $page)
                                <li>
                                  <a href="{{ route('admin.pages.edit', $page) }}">{{ $page->title }}</a>
                                  <span class="text-muted">({{ $page->section }}/{{ strtoupper($page->locale) }})</span>
                                </li>
                              @endforeach
                              @foreach($siteImages as $siteImage)
                                <li>
                                  <a href="{{ route('admin.site-images.index', ['q' => $siteImage->key]) }}">{{ $siteImage->label ?: $siteImage->key }}</a>
                                  <span class="text-muted">(image du site)</span>
                                </li>
                              @endforeach
                              @foreach($profiles as $profile)
                                <li>
                                  <a href="{{ route('admin.company-profile.edit') }}">{{ $profile->company_name ?: 'Profil société' }}</a>
                                  <span class="text-muted">(image de partage {{ strtoupper((string) $profile->country_code) }}/{{ strtoupper((string) $profile->locale) }})</span>
                                </li>
                              @endforeach
                            </ul>
                          @endif
                        </div>
                      </div>
                    </div>
                  </article>
                </div>
              @endforeach
            </div>
          @endif
        </div>
        @if($media->hasPages())
          <div class="card-footer">{{ $media->links() }}</div>
        @endif
      </div>
    </div>
  </div>
@endsection
