@props([
    'name',
    'value' => null,
    'label' => 'Image',
    'folder' => 'pages',
    'help' => null,
    'altName' => null,
    'altValue' => null,
    'id' => null,
])
@php
  $inputId = $id ?: 'dd-img-' . \Illuminate\Support\Str::slug($name, '_') . '-' . substr(md5($name . uniqid('', true)), 0, 6);
  $current = old($name, $value);
  $previewUrl = $current ? (preg_match('#^https?://#i', $current) ? $current : asset(ltrim($current, '/'))) : null;
@endphp
<div class="dd-image-picker" data-dd-image-picker data-folder="{{ $folder }}">
  <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
  <div class="d-flex gap-3 align-items-start">
    <div class="dd-image-picker__preview border rounded bg-body-tertiary d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 120px; height: 80px;">
      <img src="{{ $previewUrl }}" alt="" class="w-100 h-100 object-fit-cover {{ $previewUrl ? '' : 'd-none' }}" data-dd-image-preview>
      <span class="small text-muted {{ $previewUrl ? 'd-none' : '' }}" data-dd-image-empty>Aucune image</span>
    </div>
    <div class="flex-grow-1">
      <input type="text" id="{{ $inputId }}" name="{{ $name }}" value="{{ $current }}" maxlength="500"
             class="form-control form-control-sm mb-2 @error($name) is-invalid @enderror" placeholder="/img/cms/pages/..." data-dd-image-input>
      @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary" data-dd-image-choose>Choisir dans la médiathèque</button>
        <label class="btn btn-sm btn-outline-secondary mb-0">
          Téléverser
          <input type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" class="d-none" data-dd-image-upload>
        </label>
        <button type="button" class="btn btn-sm btn-outline-danger" data-dd-image-clear>Retirer</button>
      </div>
      <small class="d-block text-muted mt-1" data-dd-image-status aria-live="polite">{{ $help }}</small>
    </div>
  </div>
  @if($altName)
    <label class="form-label mt-2 small" for="{{ $inputId }}_alt">Texte alternatif</label>
    <input type="text" id="{{ $inputId }}_alt" name="{{ $altName }}" value="{{ old($altName, $altValue) }}" maxlength="220" class="form-control form-control-sm" data-dd-image-alt>
  @endif
</div>

@once
  <div class="modal fade" id="ddMediaPickerModal" tabindex="-1" aria-labelledby="ddMediaPickerTitle" aria-hidden="true"
       data-library-url="{{ route('admin.media.library') }}" data-upload-url="{{ route('admin.media.store') }}" data-csrf="{{ csrf_token() }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title h5" id="ddMediaPickerTitle">Médiathèque</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3">
            <input type="search" class="form-control" style="max-width: 320px" placeholder="Rechercher (nom, texte alternatif)" data-dd-media-search>
            <select class="form-select" style="width: auto" aria-label="Filtrer par dossier" data-dd-media-folder>
              <option value="">Tous les dossiers</option>
              @foreach(\App\Services\Cms\MediaLibrary::FOLDERS as $folderKey => $folderLabel)
                <option value="{{ $folderKey }}">{{ $folderLabel }}</option>
              @endforeach
            </select>
            <label class="btn btn-primary mb-0">
              Téléverser une nouvelle image
              <input type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" class="d-none" data-dd-media-upload>
            </label>
            <span class="small text-muted align-self-center" data-dd-media-status aria-live="polite"></span>
          </div>
          <div class="row g-3" data-dd-media-grid></div>
          <div class="text-center mt-3">
            <button type="button" class="btn btn-sm btn-outline-secondary d-none" data-dd-media-more>Afficher plus</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    (function () {
      var modalEl = document.getElementById('ddMediaPickerModal');
      if (!modalEl || window.ddImagePicker) return;
      var grid = modalEl.querySelector('[data-dd-media-grid]');
      var status = modalEl.querySelector('[data-dd-media-status]');
      var more = modalEl.querySelector('[data-dd-media-more]');
      var search = modalEl.querySelector('[data-dd-media-search]');
      var folderSelect = modalEl.querySelector('[data-dd-media-folder]');
      var state = { page: 1, lastPage: 1, onSelect: null, folder: null, timer: null };

      function modal() { return window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(modalEl) : null; }

      function upload(file, folder) {
        var data = new FormData();
        data.append('image', file);
        if (folder) data.append('folder', folder);
        return fetch(modalEl.dataset.uploadUrl, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': modalEl.dataset.csrf },
          body: data
        }).then(function (r) {
          return r.json().then(function (body) {
            if (!r.ok) throw new Error((body.errors && body.errors.image && body.errors.image[0]) || 'Téléversement impossible.');
            return body;
          });
        });
      }

      function card(item) {
        var col = document.createElement('div');
        col.className = 'col-6 col-md-3 col-xl-2';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn p-0 border rounded w-100 text-start overflow-hidden';
        var img = document.createElement('img');
        img.src = item.url; img.alt = item.alt_text || ''; img.loading = 'lazy';
        img.className = 'w-100 object-fit-cover'; img.style.height = '110px';
        var cap = document.createElement('span');
        cap.className = 'd-block small text-truncate px-2 py-1'; cap.textContent = item.filename;
        btn.appendChild(img); btn.appendChild(cap);
        btn.addEventListener('click', function () { select(item); });
        col.appendChild(btn);
        return col;
      }

      function load(reset) {
        if (reset) { state.page = 1; grid.innerHTML = ''; }
        var url = new URL(modalEl.dataset.libraryUrl, window.location.origin);
        url.searchParams.set('page', state.page);
        if (search.value.trim()) url.searchParams.set('q', search.value.trim());
        if (folderSelect.value) url.searchParams.set('folder', folderSelect.value);
        status.textContent = 'Chargement…';
        fetch(url, { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (body) {
            body.data.forEach(function (item) { grid.appendChild(card(item)); });
            state.lastPage = body.meta.last_page;
            more.classList.toggle('d-none', state.page >= state.lastPage);
            status.textContent = body.meta.total + ' image(s)';
          })
          .catch(function () { status.textContent = 'Médiathèque indisponible.'; });
      }

      function select(item) {
        if (state.onSelect) state.onSelect(item);
        var m = modal(); if (m) m.hide();
      }

      more.addEventListener('click', function () { state.page += 1; load(false); });
      folderSelect.addEventListener('change', function () { load(true); });
      search.addEventListener('input', function () { clearTimeout(state.timer); state.timer = setTimeout(function () { load(true); }, 300); });
      modalEl.querySelector('[data-dd-media-upload]').addEventListener('change', function (event) {
        var file = event.target.files[0];
        if (!file) return;
        status.textContent = 'Téléversement…';
        upload(file, state.folder).then(select).catch(function (e) { status.textContent = e.message; });
        event.target.value = '';
      });

      window.ddImagePicker = {
        open: function (options) {
          state.onSelect = options.onSelect; state.folder = options.folder || null;
          folderSelect.value = state.folder && folderSelect.querySelector('option[value="' + state.folder + '"]') ? state.folder : '';
          load(true);
          var m = modal(); if (m) m.show();
        },
        upload: upload,
        // Renseigne un sélecteur depuis un autre script (ex. image générée par IA).
        set: function (inputId, item) {
          var input = document.getElementById(inputId);
          var root = input ? input.closest('[data-dd-image-picker]') : null;
          if (root && root.ddApply) root.ddApply(item); else if (input) input.value = item ? item.path : '';
        }
      };

      function bind(root) {
        var input = root.querySelector('[data-dd-image-input]');
        var preview = root.querySelector('[data-dd-image-preview]');
        var empty = root.querySelector('[data-dd-image-empty]');
        var alt = root.querySelector('[data-dd-image-alt]');
        var info = root.querySelector('[data-dd-image-status]');
        function apply(item) {
          input.value = item ? item.path : '';
          preview.src = item ? item.url : '';
          preview.classList.toggle('d-none', !item);
          empty.classList.toggle('d-none', !!item);
          if (alt && item && !alt.value && item.alt_text) alt.value = item.alt_text;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        root.ddApply = apply;
        root.querySelector('[data-dd-image-choose]').addEventListener('click', function () {
          window.ddImagePicker.open({ folder: root.dataset.folder, onSelect: apply });
        });
        root.querySelector('[data-dd-image-clear]').addEventListener('click', function () { apply(null); });
        root.querySelector('[data-dd-image-upload]').addEventListener('change', function (event) {
          var file = event.target.files[0];
          if (!file) return;
          info.textContent = 'Téléversement…';
          upload(file, root.dataset.folder).then(function (item) { apply(item); info.textContent = 'Image ajoutée à la médiathèque.'; })
            .catch(function (e) { info.textContent = e.message; });
          event.target.value = '';
        });
      }

      function init() { document.querySelectorAll('[data-dd-image-picker]').forEach(function (root) { if (!root.dataset.bound) { root.dataset.bound = '1'; bind(root); } }); }
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
      window.ddImagePicker.init = init;
    })();
  </script>
@endonce
