{{-- Généré depuis la maquette TplRecherche.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" data-filter-scope="cat" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<header style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(20px, 2.6cqi, 32px); display: flex; flex-direction: column; gap: 14px">
  <h1 style="margin: 0; font-size: clamp(28px, 3cqi, 40px); font-weight: 800; line-height: 1.1">{{ $p['title'] ?? '' }}</h1>
  <form role="search" method="get" action="{{ $action ?? '' }}" style="display: flex; flex-wrap: wrap; gap: 10px">
    <label for="rq" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0)">{{ $t['search'] ?? '' }}</label>
    <input id="rq" class="fld" type="search" value="{{ $q ?? '' }}" name="q" data-filter-search placeholder="{{ $p['ph'] ?? '' }}" style="flex: 1 1 360px; min-height: 52px; font-size: 16px">
    <button type="submit" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; background: #0B4847; color: #FFFFFF; font-weight: 700; text-decoration: none; white-space: nowrap; border: 0; min-height: 52px"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M11 4a7 7 0 1 0 0 14a7 7 0 1 0 0-14M20 20l-3.5-3.5"></path></svg>{{ $p['btn'] ?? '' }}</button>
  </form>
  <div role="group" aria-label="{{ $t['filters'] ?? '' }}" style="display: flex; flex-wrap: wrap; gap: 6px">@foreach (($chips ?? []) as $l_c)<button type="button" aria-pressed="{{ !empty($l_c['on']) ? 'true' : 'false' }}" data-filter-chip="{{ $l_c['key'] ?? '' }}" data-st-on="background: #0B4847; border-color: #0B4847; color: #FFFFFF" data-st-off="background: #FFFFFF; border-color: #d0d0d0; color: #2d2d2d" style="min-height: 40px; padding: 0 14px; border-radius: 999px; border: 1px solid; font-weight: 700; font-size: 13.5px; {{ $l_c['st'] ?? '' }}">{{ $l_c['label'] ?? '' }} · <span data-chip-count>{{ $l_c['n'] ?? '' }}</span></button>@endforeach</div>
  <span role="status" style="font-size: 13.5px; color: #6e6e6e"><span data-filter-count>{{ $total ?? '' }}</span> {{ $t['results'] ?? '' }}</span>
</header>
@foreach (($groups ?? []) as $l_g)<section data-filter-group="{{ $l_g['key'] ?? '' }}" style="display: flex; flex-direction: column; gap: 8px"><h2 style="margin: 0; padding: 0 4px; font-size: 18px; font-weight: 800">{{ $l_g['label'] ?? '' }}</h2>
  <div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">@foreach (($l_g['items'] ?? []) as $l_x)<a href="{{ $l_x['href'] ?? '' }}" class="row" data-filter-item data-cat="{{ $l_g['key'] ?? '' }}" data-search="{{ $l_x['search'] ?? '' }}" @if (empty($l_x['match'])) hidden @endif style="min-height: 64px; padding: 12px 18px; display: flex; flex-direction: column; gap: 2px; border-bottom: 1px solid #e6e6e6; color: #2d2d2d"><b style="font-size: 15.5px; color: #083433">{{ $l_x['t'] ?? '' }}</b><span style="font-size: 13.5px; color: #6e6e6e">{{ $l_x['d'] ?? '' }}</span><span style="font-size: 12px; color: #767676; font-family: 'JetBrains Mono', monospace">{{ $l_x['route'] ?? '' }}</span></a>@endforeach</div>
</section>@endforeach
<p data-filter-empty @if (empty($empty)) hidden @endif style="margin: 0; padding: 24px; text-align: center; color: #6e6e6e">{{ $t['noResult'] ?? '' }}</p></main>
</div>
