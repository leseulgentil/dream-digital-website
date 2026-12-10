@extends('layouts/layoutMaster')

@section('title', 'Référencement -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Référencement</h1>
            <p class="mb-0 text-muted">
              Indexation : <strong>{{ $indexable ? 'ouverte' : 'fermée (noindex, sitemap désactivé)' }}</strong> ·
              {{ $publishedCount }} page(s) CMS publiée(s) · {{ $redirectCount }} redirection(s).
              <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener">Voir le sitemap</a> ·
              <a href="{{ url('/robots.txt') }}" target="_blank" rel="noopener">robots.txt</a>
            </p>
          </div>
          <a href="{{ route('admin.seo.redirects') }}" class="btn btn-primary align-self-start"><i class="bx bx-transfer me-1"></i> Redirections</a>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Points à corriger</h2></div>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Page</th><th>Langue</th><th>Problèmes</th><th></th></tr></thead>
            <tbody>
              @forelse($issues as $row)
                <tr>
                  <td>{{ $row['page']->title }} <code class="small d-block">{{ $row['page']->section }}/{{ $row['page']->slug }}</code></td>
                  <td>{{ strtoupper($row['page']->locale) }}</td>
                  <td>
                    @foreach($row['problems'] as $problem)
                      <span class="badge bg-label-warning me-1 mb-1">{{ $problem }}</span>
                    @endforeach
                  </td>
                  <td class="text-end"><a href="{{ route('admin.pages.edit', $row['page']) }}" class="btn btn-sm btn-outline-primary">Corriger</a></td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-muted">Aucun problème détecté sur les pages publiées.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <form method="POST" action="{{ route('admin.seo.settings.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-header"><h2 class="h5 mb-0">Réglages globaux</h2></div>
        <div class="card-body row g-4">
          <div class="col-md-4">
            <label class="form-label" for="seo_title_suffix">Suffixe des titres</label>
            <input id="seo_title_suffix" name="seo_title_suffix" value="{{ old('seo_title_suffix', $settings['seo.title_suffix']) }}" maxlength="80" class="form-control" placeholder=" | Dream Digital">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="seo_google_site_verification">Google Search Console (code)</label>
            <input id="seo_google_site_verification" name="seo_google_site_verification" value="{{ old('seo_google_site_verification', $settings['seo.google_site_verification']) }}" maxlength="120" class="form-control @error('seo_google_site_verification') is-invalid @enderror">
            @error('seo_google_site_verification')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label class="form-label" for="seo_bing_site_verification">Bing Webmaster (code)</label>
            <input id="seo_bing_site_verification" name="seo_bing_site_verification" value="{{ old('seo_bing_site_verification', $settings['seo.bing_site_verification']) }}" maxlength="120" class="form-control @error('seo_bing_site_verification') is-invalid @enderror">
            @error('seo_bing_site_verification')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-6">
            <label class="form-label" for="seo_default_description_fr">Description par défaut (FR)</label>
            <textarea id="seo_default_description_fr" name="seo_default_description_fr" rows="2" maxlength="300" class="form-control">{{ old('seo_default_description_fr', $settings['seo.default_description_fr']) }}</textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="seo_default_description_en">Description par défaut (EN)</label>
            <textarea id="seo_default_description_en" name="seo_default_description_en" rows="2" maxlength="300" class="form-control">{{ old('seo_default_description_en', $settings['seo.default_description_en']) }}</textarea>
          </div>
          <div class="col-md-6">
            <x-admin.image-picker id="seo_default_og_image" name="seo_default_og_image" :value="$settings['seo.default_og_image']" label="Image de partage par défaut" folder="site" help="Utilisée quand une page n’a pas d’image (Facebook, LinkedIn, WhatsApp)." />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="seo_robots_extra">Lignes robots.txt supplémentaires</label>
            <textarea id="seo_robots_extra" name="seo_robots_extra" rows="4" class="form-control font-monospace small" placeholder="Disallow: /recherche">{{ old('seo_robots_extra', $settings['seo.robots_extra']) }}</textarea>
            <small class="text-muted">Seules les lignes Allow, Disallow, Crawl-delay et User-agent sont reprises.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="seo_sitemap_extra">Adresses à ajouter au sitemap (une par ligne)</label>
            <textarea id="seo_sitemap_extra" name="seo_sitemap_extra" rows="4" class="form-control font-monospace small" placeholder="/fr/services/sms">{{ old('seo_sitemap_extra', $settings['seo.sitemap_extra']) }}</textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="seo_sitemap_exclude">Adresses à retirer du sitemap (une par ligne)</label>
            <textarea id="seo_sitemap_exclude" name="seo_sitemap_exclude" rows="4" class="form-control font-monospace small" placeholder="/fr/test">{{ old('seo_sitemap_exclude', $settings['seo.sitemap_exclude']) }}</textarea>
            <small class="text-muted">Les adresses redirigées et les pages en noindex sont déjà retirées.</small>
          </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Enregistrer</button></div>
      </form>
    </div>
  </div>
@endsection
