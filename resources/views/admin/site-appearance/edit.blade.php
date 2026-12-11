@extends('layouts/layoutMaster')

@section('title', 'Apparence du site -- Admin Dream Digital')

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <h1 class="h3 mb-2">Apparence du site</h1>
            <p class="mb-0 text-muted">Largeur d’affichage du site public, en français et en anglais. Le changement est immédiat et réversible.</p>
          </div>
          <a href="{{ url('/fr') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary align-self-start">Voir le site</a>
        </div>
      </div>
    </div>

    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-lg-8">
      <form method="POST" action="{{ route('admin.site-appearance.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-body d-flex flex-column gap-4">
          <fieldset>
            <legend class="form-label fs-6 fw-semibold">Largeur du site</legend>
            <div class="row g-4">
              @foreach ([
                'boxed' => ['Centrée (boxed)', 'Le contenu reste centré, sur 1440 px au plus, avec des marges sur les grands écrans.'],
                'full' => ['Pleine largeur', 'L’en-tête, les pages et le pied de page occupent toute la largeur de l’écran.'],
              ] as $value => [$label, $help])
                <div class="col-md-6">
                  <label class="form-check-label border rounded-3 p-4 d-flex gap-3 h-100 {{ old('layout_width', $width) === $value ? 'border-primary' : '' }}" for="layout_width_{{ $value }}" style="cursor: pointer">
                    <input class="form-check-input mt-1" type="radio" name="layout_width" id="layout_width_{{ $value }}" value="{{ $value }}" @checked(old('layout_width', $width) === $value)>
                    <span class="d-flex flex-column gap-2">
                      <b>{{ $label }}</b>
                      <span class="text-muted small">{{ $help }}</span>
                      <span aria-hidden="true" class="d-block rounded-2 bg-label-secondary p-2" style="height: 56px">
                        <span class="d-block h-100 rounded-1 bg-primary opacity-50" style="{{ $value === 'boxed' ? 'width: 64%; margin: 0 auto' : 'width: 100%' }}"></span>
                      </span>
                    </span>
                  </label>
                </div>
              @endforeach
            </div>
          </fieldset>
        </div>
        <div class="card-footer d-flex justify-content-end">
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
@endsection
