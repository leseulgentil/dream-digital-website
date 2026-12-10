@extends('layouts/layoutMaster')

@section('title', $title . ' -- Pages du site')

@section('content')
  @php
    $stateLabel = $page === null || empty($page->content_blocks)
      ? ['bg-label-secondary', 'Contenu de la maquette']
      : ($page->is_published
          ? ($draft ? ['bg-label-info', 'Publiée · brouillon en cours'] : ['bg-label-success', 'Publiée'])
          : ['bg-label-warning', 'Brouillon non publié']);
  @endphp
  <div class="row g-6">
    <div class="col-12">
      <div class="card">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-4">
          <div>
            <a href="{{ route('admin.site-pages.index') }}" class="small">← Pages du site</a>
            <h1 class="h3 my-2">{{ $title }} <span class="badge bg-label-primary align-middle">{{ strtoupper($locale) }}</span></h1>
            <p class="mb-0 text-muted"><code>{{ $path }}</code> · <span class="badge {{ $stateLabel[0] }}">{{ $stateLabel[1] }}</span>
              @if($baseLocale && $baseLocale !== $locale) · <span class="text-warning">pas encore de version anglaise dans la maquette : le texte français sert de point de départ</span>@endif
            </p>
          </div>
          <div class="d-flex gap-2 align-self-start flex-wrap">
            @unless($isMenu)
              <a href="{{ route('admin.site-pages.edit', ['locale' => $otherLocale, 'path' => $path]) }}" class="btn btn-outline-secondary">Version {{ strtoupper($otherLocale) }}</a>
            @endunless
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary">Voir sur le site</a>
          </div>
        </div>
      </div>
    </div>

    @if($draft)
      <div class="col-12"><div class="alert alert-info" role="alert">Vous modifiez un brouillon enregistré{{ !empty($draft['saved_at']) ? ' le ' . \Illuminate\Support\Carbon::parse($draft['saved_at'])->format('d/m/Y à H:i') : '' }} : le site affiche toujours la version publiée tant que vous ne cliquez pas sur « Publier ».</div></div>
    @endif
    @if(session('status'))
      <div class="col-12"><div class="alert alert-success" role="alert">{{ session('status') }}</div></div>
    @endif
    @if($errors->any())
      <div class="col-12"><div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif

    <form method="POST" action="{{ route('admin.site-pages.update', ['locale' => $locale, 'path' => $path]) }}" id="ddSitePageForm" class="col-12">
      @csrf
      @method('PUT')
      <input type="hidden" name="content_json" id="ddContentJson">
      <div class="row g-6">
        <div class="col-xl-8">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h2 class="h5 mb-0">Contenu</h2>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-text-secondary" data-dd-expand="1">Tout déplier</button>
                <button type="button" class="btn btn-sm btn-text-secondary" data-dd-expand="0">Tout replier</button>
              </div>
            </div>
            <div class="card-body">
              <p class="small text-muted">Les blocs suivent la mise en page du design. Vous pouvez modifier les textes, les liens et les images, ajouter, retirer ou réordonner les éléments d’une liste. Les liens internes s’écrivent avec le chemin français (ex. <code>/tarifs/demande</code>) : la version anglaise est calculée automatiquement.</p>
              <div id="ddTree" class="dd-tree"></div>
              <noscript><div class="alert alert-warning">JavaScript est nécessaire pour modifier le contenu.</div></noscript>
            </div>
          </div>
        </div>

        <div class="col-xl-4">
          <div class="card mb-6 position-sticky" style="top: 90px">
            <div class="card-body d-flex flex-column gap-2">
              <button type="submit" name="action" value="publish" class="btn btn-primary">Publier</button>
              <button type="submit" name="action" value="draft" class="btn btn-outline-secondary">Enregistrer en brouillon</button>
              <p class="small text-muted mb-0">Un brouillon n’apparaît pas sur le site tant qu’il n’est pas publié.</p>
            </div>
          </div>

          @unless($isMenu)
            <div class="card mb-6">
              <div class="card-body">
                <h2 class="h6">Référencement (SEO)</h2>
                <label class="form-label small" for="seo_title">Titre dans Google</label>
                <input type="text" id="seo_title" name="seo_title" maxlength="180" class="form-control mb-1" value="{{ old('seo_title', $meta['seo_title'] ?? '') }}" placeholder="{{ $title }} — Dream Digital">
                <div class="form-text mb-3">Idéalement 50 à 60 caractères.</div>
                <label class="form-label small" for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="320" class="form-control mb-1">{{ old('description', $meta['description'] ?? '') }}</textarea>
                <div class="form-text mb-3">Idéalement 120 à 160 caractères.</div>
                <label class="form-label small" for="keywords">Mots-clés (séparés par des virgules)</label>
                <input type="text" id="keywords" name="keywords" class="form-control mb-3" value="{{ old('keywords', implode(', ', (array) ($meta['keywords'] ?? []))) }}">
                <x-admin.image-picker id="seo_image" name="image" label="Image de partage (réseaux sociaux)" folder="site" :value="old('image', $meta['image'] ?? '')" help="1200 × 630 px conseillé." />
                <div class="form-check mt-3">
                  <input type="hidden" name="noindex" value="0">
                  <input class="form-check-input" type="checkbox" id="noindex" name="noindex" value="1" @checked(old('noindex', $meta['noindex'] ?? false))>
                  <label class="form-check-label" for="noindex">Ne pas indexer cette page</label>
                </div>
              </div>
            </div>
          @else
            <div class="card mb-6"><div class="card-body small text-muted">
              Le menu se modifie en français. Les libellés anglais des entrées existantes viennent de la traduction du design ; une nouvelle entrée garde son libellé français sur le site anglais.
            </div></div>
          @endunless

          <div class="card">
            <div class="card-body">
              <h2 class="h6">Historique</h2>
              @forelse($revisions as $revision)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                  <div>{{ $revision->created_at?->format('d/m/Y H:i') }} · {{ $revision->user?->name ?? '—' }}<br><span class="text-muted">{{ ['created' => 'Création', 'updated' => 'Brouillon', 'published' => 'Publication', 'reset' => 'Retour à la maquette', 'restored' => 'Restauration'][$revision->action] ?? $revision->action }}</span></div>
                  @if(!empty($revision->content_blocks))
                    <button type="submit" form="ddRestore{{ $revision->id }}" class="btn btn-sm btn-text-primary">Restaurer</button>
                  @endif
                </div>
              @empty
                <p class="small text-muted mb-0">Aucune modification pour l’instant.</p>
              @endforelse
              @if($page && !empty($page->content_blocks))
                <button type="submit" form="ddReset" class="btn btn-sm btn-outline-danger mt-3">Revenir au contenu de la maquette</button>
              @endif
            </div>
          </div>
        </div>
      </div>
    </form>

    @foreach($revisions as $revision)
      <form id="ddRestore{{ $revision->id }}" method="POST" action="{{ route('admin.site-pages.restore', ['locale' => $locale, 'revision' => $revision, 'path' => $path]) }}" class="d-none" onsubmit="return confirm('Restaurer cette version en brouillon ?');">@csrf</form>
    @endforeach
    <form id="ddReset" method="POST" action="{{ route('admin.site-pages.reset', ['locale' => $locale, 'path' => $path]) }}" class="d-none" onsubmit="return confirm('Retirer les modifications et revenir au contenu de la maquette ? L’historique est conservé.');">@csrf @method('DELETE')</form>
  </div>

  <style>
    .dd-tree details { border: 1px solid var(--bs-border-color); border-radius: .5rem; padding: .5rem .75rem; margin-bottom: .5rem; background: var(--bs-body-bg); }
    .dd-tree details > summary { cursor: pointer; font-weight: 600; }
    .dd-tree .dd-item-tools { display: flex; gap: .25rem; justify-content: flex-end; }
    .dd-tree .dd-field { margin-bottom: .5rem; }
    .dd-tree .dd-tuple { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: .5rem; }
  </style>

  <script>
    (function () {
      var content = @json($content ?: new \stdClass());
      var base = @json($base ?: new \stdClass());
      var oldJson = @json(old('content_json'));
      if (oldJson) { try { content = JSON.parse(oldJson); } catch (e) {} }

      var LABELS = {
        hero: 'En-tête', eyebrow: 'Surtitre', title: 'Titre', lead: 'Introduction', icon: 'Icône', color: 'Couleur',
        badges: 'Badges', cta1: 'Bouton principal', cta2: 'Bouton secondaire', points: 'Points clés', pointsTitle: 'Titre des points clés',
        proofs: 'Arguments', steps: 'Étapes', cases: 'Cas d’usage', specs: 'Caractéristiques', faq: 'Questions fréquentes',
        q: 'Question', a: 'Réponse', band: 'Bandeau d’appel', crumbs: 'Fil d’Ariane', secs: 'Sections', h: 'Titre', paras: 'Paragraphes',
        html: 'Texte', img: 'Image', image: 'Image', alt: 'Texte alternatif', href: 'Lien', link: 'Lien', label: 'Libellé',
        t: 'Titre', d: 'Description', k: 'Points clés', items: 'Éléments', cats: 'Catégories', menu: 'Entrées du menu',
        foot: 'Texte du bas', footLink: 'Lien du bas', cta: 'Bouton', ctaHref: 'Lien du bouton', text: 'Texte', sub: 'Sous-titre',
        stats: 'Chiffres', cards: 'Cartes', tabs: 'Onglets', rows: 'Lignes', cols: 'Colonnes', quote: 'Citation', author: 'Auteur',
        updated: 'Mise à jour', version: 'Version', intro: 'Introduction', note: 'Note', price: 'Prix', unit: 'Unité'
      };
      function label(key) { return LABELS[key] || String(key).replace(/[_-]/g, ' ').replace(/^./, function (c) { return c.toUpperCase(); }); }
      function isPlainObject(v) { return v && typeof v === 'object' && !Array.isArray(v); }
      function isScalar(v) { return v === null || ['string', 'number', 'boolean'].indexOf(typeof v) !== -1; }
      function isImage(key, v) { return /^(img|image|photo|logo|cover|avatar)$/i.test(String(key)) || (typeof v === 'string' && /\.(png|jpe?g|webp|gif|avif|svg)(\?.*)?$/i.test(v)); }
      function blank(v) {
        if (Array.isArray(v)) return v.length && v.every(isScalar) ? v.map(function (x) { return typeof x === 'string' ? '' : x; }) : [];
        if (isPlainObject(v)) { var o = {}; Object.keys(v).forEach(function (k) { o[k] = blank(v[k]); }); return o; }
        if (typeof v === 'string') return '';
        return v;
      }
      function summaryText(v, i) {
        var s = '';
        if (Array.isArray(v)) s = v.filter(function (x) { return typeof x === 'string'; }).slice(0, 2).join(' · ');
        else if (isPlainObject(v)) s = v.t || v.title || v.h || v.q || v.label || v.name || '';
        s = String(s).replace(/<[^>]+>/g, '');
        return '#' + (i + 1) + (s ? ' — ' + (s.length > 70 ? s.slice(0, 70) + '…' : s) : '');
      }

      function scalarInput(container, obj, key, value, labelText) {
        var wrap = document.createElement('div');
        wrap.className = 'dd-field';
        if (labelText !== null) {
          var l = document.createElement('label');
          l.className = 'form-label small mb-1';
          l.textContent = labelText;
          wrap.appendChild(l);
        }
        var input;
        if (typeof value === 'boolean') {
          input = document.createElement('input');
          input.type = 'checkbox';
          input.className = 'form-check-input ms-2';
          input.checked = value;
          input.addEventListener('change', function () { obj[key] = input.checked; });
        } else if (typeof value === 'number') {
          input = document.createElement('input');
          input.type = 'number';
          input.step = 'any';
          input.className = 'form-control form-control-sm';
          input.value = value;
          input.addEventListener('input', function () { obj[key] = input.value === '' ? null : Number(input.value); });
        } else {
          var text = value === null ? '' : String(value);
          var long = text.length > 90 || text.indexOf('\n') !== -1 || /^(lead|a|d|html|text|intro|body|paras?|note|quote)$/i.test(String(key));
          input = document.createElement(long ? 'textarea' : 'input');
          if (long) input.rows = Math.min(8, Math.max(2, Math.ceil(text.length / 90)));
          input.className = 'form-control form-control-sm';
          input.value = text;
          input.addEventListener('input', function () { obj[key] = input.value; });
          if (isImage(key, value)) {
            var group = document.createElement('div');
            group.className = 'input-group input-group-sm';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-primary';
            btn.textContent = 'Médiathèque';
            btn.addEventListener('click', function () {
              if (!window.ddImagePicker) return;
              window.ddImagePicker.open({ folder: 'site', onSelect: function (item) { if (item) { input.value = item.path; obj[key] = item.path; } } });
            });
            group.appendChild(input);
            group.appendChild(btn);
            wrap.appendChild(group);
            container.appendChild(wrap);
            return;
          }
        }
        wrap.appendChild(input);
        container.appendChild(wrap);
      }

      function render(container, value, key, parent, baseValue, depth) {
        if (isScalar(value)) { scalarInput(container, parent, key, value, typeof key === 'number' ? null : label(key)); return; }

        var box = document.createElement('details');
        box.open = depth < 1;
        var sum = document.createElement('summary');
        sum.textContent = typeof key === 'number' ? summaryText(value, key) : label(key);
        box.appendChild(sum);
        var body = document.createElement('div');
        body.className = 'pt-2';
        box.appendChild(body);
        container.appendChild(box);

        // Groupe de forme fixe : element d'une liste (ex. [icône, titre, texte]) ou paire [libellé, lien].
        var looksLikeLink = function (x) { return typeof x === 'string' && /^(\/|https?:|mailto:|tel:|#)/.test(x); };
        if (Array.isArray(value) && value.length && value.every(isScalar) && (Array.isArray(parent) || value.some(looksLikeLink))) {
          var grid = document.createElement('div');
          grid.className = 'dd-tuple';
          value.forEach(function (v, i) { scalarInput(grid, value, i, v, null); });
          body.appendChild(grid);
          return;
        }

        if (Array.isArray(value)) {
          value.forEach(function (item, i) {
            var itemWrap = document.createElement('div');
            render(itemWrap, item, i, value, Array.isArray(baseValue) ? (baseValue[i] !== undefined ? baseValue[i] : baseValue[0]) : undefined, depth + 1);
            var tools = document.createElement('div');
            tools.className = 'dd-item-tools mb-2';
            [['↑', -1], ['↓', 1]].forEach(function (m) {
              var b = document.createElement('button');
              b.type = 'button'; b.className = 'btn btn-xs btn-sm btn-text-secondary py-0'; b.textContent = m[0]; b.title = m[1] < 0 ? 'Monter' : 'Descendre';
              b.addEventListener('click', function () { var j = i + m[1]; if (j < 0 || j >= value.length) return; var t = value[i]; value[i] = value[j]; value[j] = t; rerender(); });
              tools.appendChild(b);
            });
            var del = document.createElement('button');
            del.type = 'button'; del.className = 'btn btn-sm btn-text-danger py-0'; del.textContent = 'Retirer';
            del.addEventListener('click', function () { if (confirm('Retirer cet élément ?')) { value.splice(i, 1); rerender(); } });
            tools.appendChild(del);
            itemWrap.appendChild(tools);
            body.appendChild(itemWrap);
          });
          listTools(body, value, baseValue);
          return;
        }

        Object.keys(value).forEach(function (k) {
          render(body, value[k], k, value, isPlainObject(baseValue) ? baseValue[k] : undefined, depth + 1);
        });
      }

      function listTools(body, list, baseValue) {
        var add = document.createElement('button');
        add.type = 'button';
        add.className = 'btn btn-sm btn-outline-primary';
        add.textContent = '+ Ajouter un élément';
        add.addEventListener('click', function () {
          var model = list.length ? list[list.length - 1] : (Array.isArray(baseValue) && baseValue.length ? baseValue[0] : '');
          list.push(blank(model));
          rerender();
        });
        body.appendChild(add);
      }

      var tree = document.getElementById('ddTree');
      function rerender() {
        var opened = Array.prototype.map.call(tree.querySelectorAll('details'), function (d) { return d.open; });
        tree.innerHTML = '';
        Object.keys(content).forEach(function (k) { render(tree, content[k], k, content, base[k], 0); });
        Array.prototype.forEach.call(tree.querySelectorAll('details'), function (d, i) { if (opened[i] !== undefined) d.open = opened[i]; });
      }
      rerender();

      document.querySelectorAll('[data-dd-expand]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var open = btn.getAttribute('data-dd-expand') === '1';
          tree.querySelectorAll('details').forEach(function (d) { d.open = open; });
        });
      });

      document.getElementById('ddSitePageForm').addEventListener('submit', function () {
        document.getElementById('ddContentJson').value = JSON.stringify(content);
      });
    })();
  </script>
@endsection
