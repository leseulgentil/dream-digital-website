{{-- Généré depuis la maquette TplTarifs.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" data-filter-scope="multi" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<header style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(20px, 2.6cqi, 28px); display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; justify-content: space-between">
  <div style="max-width: 720px; display: flex; flex-direction: column; gap: 8px"><span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847">{{ $p['eyebrow'] ?? '' }}</span><h1 style="margin: 0; font-size: clamp(28px, 3cqi, 38px); font-weight: 800; letter-spacing: -0.02em; line-height: 1.1">{{ $p['title'] ?? '' }}</h1><p style="margin: 0; color: #6e6e6e">{{ $p['lead'] ?? '' }}</p></div>
  <div role="group" aria-label="{{ $p['profileLabel'] ?? '' }}" style="display: inline-flex; padding: 3px; gap: 3px; border: 1px solid #d0d0d0; border-radius: 999px">@foreach (($profiles ?? []) as $l_x)<button type="button" aria-pressed="{{ !empty($l_x['on']) ? 'true' : 'false' }}" data-filter-chip="{{ $l_x['key'] ?? '' }}" data-st-on="background: #0B4847; color: #FFFFFF" data-st-off="background: transparent; color: #2d2d2d" style="min-height: 40px; padding: 0 16px; border: 0; border-radius: 999px; font-weight: 700; font-size: 13.5px; {{ $l_x['st'] ?? '' }}">{{ $l_x['label'] ?? '' }}</button>@endforeach</div>
</header>
<div class="g4">@foreach (($cards ?? []) as $l_c)<div data-filter-item data-cat="{{ $l_c['aud'] ?? '' }}" style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden; display: flex; flex-direction: column">
  <div style="padding: 16px; display: flex; gap: 12px; align-items: center">
    @if (!empty($l_c['plain']))<span style="width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; flex-shrink: 0; color: #FFFFFF; {{ $l_c['bg'] ?? '' }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $l_c['icon'] ?? '' }}"></path></svg></span>@endif
    @if (!empty($l_c['isDialo']))<span style="width: 40px; height: 40px; border-radius: 11px; background: #1E3A8A; color: #FFFFFF; display: grid; place-items: center; font-weight: 800; font-size: 18px; flex-shrink: 0">D</span>@endif
    @if (!empty($l_c['isEsim']))<img src="{{ $esimMark ?? '' }}" alt="" style="width: 40px; height: 40px; border-radius: 11px; border: 1px solid #e6e6e6; flex-shrink: 0">@endif
    <span style="flex: 1; min-width: 0"><b style="font-size: 16px">{{ $l_c['t'] ?? '' }}</b><br><span style="font-size: 12.5px; color: #6e6e6e">{{ $l_c['d'] ?? '' }}</span></span>
  </div>
  <div style="padding: 0 16px 12px"><span style="font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px; {{ $l_c['sst'] ?? '' }}">{{ $l_c['s'] ?? '' }}</span></div>
  <div style="margin-top: auto; padding: 10px 16px; background: #3E7E6E; display: flex; flex-wrap: wrap; gap: 8px; align-items: center">
    @if (!empty($l_c['pub']))<a href="{{ $l_c['seeHref'] ?? '' }}" style="min-height: 40px; padding: 0 12px; display: inline-flex; align-items: center; border-radius: 10px; border: 1px solid rgba(255,255,255,0.5); color: #FFFFFF; font-size: 13px; font-weight: 700; text-decoration: none">{{ $t['seePrices'] ?? '' }}</a>@endif
    <a href="{{ $l_c['reqHref'] ?? '' }}" style="margin-left: auto; min-height: 40px; padding: 0 12px; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; background: #FFFFFF; color: #0B4847; font-size: 13px; font-weight: 700; text-decoration: none">{{ $t['reqPrice'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
  </div>
</div>@endforeach</div>
<p style="margin: 0; padding: 0 4px; font-size: 13.5px; color: #6e6e6e">{{ $p['note'] ?? '' }}</p></main>
</div>
