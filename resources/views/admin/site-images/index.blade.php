@extends('layouts/layoutMaster')

@section('title', 'Images du site -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Images du site</h1>
            <p class="mb-0 text-muted">Chaque image des pages publiques (bandeaux, illustrations, logos) se remplace ici, sans toucher au code. « Rétablir » remet l’image d’origine.</p>
          </div>
          <form method="GET" class="d-flex gap-2 align-self-start">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Rechercher une image">
            <button class="btn btn-outline-primary">Rechercher</button>
          </form>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    @forelse($groups as $group => $images)
      <div class="col-12">
        <div class="card">
          <div class="card-header"><h2 class="h5 mb-0 text-capitalize">{{ $group }}</h2></div>
          <div class="card-body">
            <div class="row g-4">
              @foreach($images as $image)
                <div class="col-lg-6">
                  <form method="POST" action="{{ route('admin.site-images.update', $image) }}" enctype="multipart/form-data" class="border rounded p-3 h-100">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="q" value="{{ $search }}">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                      <div>
                        <strong>{{ $image->label ?: $image->key }}</strong>
                        <code class="d-block small">{{ $image->key }}</code>
                      </div>
                      @if($image->isCustomized())
                        <span class="badge bg-label-primary align-self-start">Personnalisée</span>
                      @else
                        <span class="badge bg-label-secondary align-self-start">Image d’origine</span>
                      @endif
                    </div>
                    <x-admin.image-picker name="image_path" :value="$image->currentPath()" label="Image" folder="site" />
                    <div class="row g-2 mt-1">
                      <div class="col-md-6">
                        <label class="form-label small" for="alt_fr_{{ $image->id }}">Texte alternatif FR</label>
                        <input id="alt_fr_{{ $image->id }}" name="alt_fr" value="{{ $image->alt_fr }}" maxlength="220" class="form-control form-control-sm">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small" for="alt_en_{{ $image->id }}">Texte alternatif EN</label>
                        <input id="alt_en_{{ $image->id }}" name="alt_en" value="{{ $image->alt_en }}" maxlength="220" class="form-control form-control-sm">
                      </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                      <button class="btn btn-sm btn-primary">Enregistrer</button>
                      @if($image->isCustomized())
                        <button class="btn btn-sm btn-outline-secondary" formaction="{{ route('admin.site-images.reset', $image) }}" formmethod="POST" name="_method" value="POST">Rétablir l’image d’origine</button>
                      @endif
                    </div>
                    @if($image->updatedBy)
                      <small class="text-muted d-block mt-2">Modifiée par {{ $image->updatedBy->name }} le {{ $image->updated_at?->format('d/m/Y H:i') }}</small>
                    @endif
                  </form>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="card"><div class="card-body text-muted">Aucun emplacement pour l’instant. Ils apparaissent automatiquement dès qu’une page publique affiche une image remplaçable.</div></div>
      </div>
    @endforelse
  </div>
@endsection
