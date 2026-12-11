{{-- Généré depuis la maquette TplListe.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" data-filter-scope="cat" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<header style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(20px, 2.6cqi, 32px); display: flex; flex-direction: column; gap: 10px">
  <span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847; color: {{ $accent ?? '' }}">{{ $p['eyebrow'] ?? '' }}</span>
  <h1 style="margin: 0; font-size: clamp(28px, 3cqi, 42px); font-weight: 800; line-height: 1.1; letter-spacing: -0.02em">{{ $p['title'] ?? '' }}</h1>
  <p style="margin: 0; color: #555555; max-width: 820px">{{ $p['lead'] ?? '' }}</p>
  @if (!empty($hasNote))<span style="font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px; background: #fef3e2; color: #8a5a10; align-self: flex-start">{{ $p['note'] ?? '' }}</span>@endif
</header>
<div role="group" aria-label="{{ $t['filters'] ?? '' }}" style="display: flex; flex-wrap: wrap; gap: 6px; padding: 0 2px">@foreach (($chips ?? []) as $l_c)<button type="button" aria-pressed="{{ !empty($l_c['on']) ? 'true' : 'false' }}" data-filter-chip="{{ $l_c['key'] ?? '' }}" data-st-on="background: #0B4847; border-color: #0B4847; color: #FFFFFF" data-st-off="background: #FFFFFF; border-color: #d0d0d0; color: #2d2d2d" style="min-height: 42px; padding: 0 16px; border-radius: 999px; border: 1px solid; font-weight: 700; font-size: 14px; {{ $l_c['st'] ?? '' }}">{{ $l_c['label'] ?? '' }}</button>@endforeach</div>
<div class="g3">@foreach (($items ?? []) as $l_x)<a href="{{ $l_x['href'] ?? '' }}" class="lift" data-filter-item data-cat="{{ $l_x['cat'] ?? '' }}" style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden; display: flex; flex-direction: column; color: #2d2d2d; text-decoration: none">
  <span aria-hidden="true" style="height: 96px; display: flex; align-items: flex-end; justify-content: space-between; padding: 14px 16px; {{ $l_x['coverSt'] ?? '' }}"><span style="width: 42px; height: 42px; border-radius: 12px; background: rgba(255,255,255,0.18); color: #FFFFFF; display: grid; place-items: center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $l_x['icon'] ?? '' }}"></path></svg></span><span style="font-size: 26px; font-weight: 800; color: rgba(255,255,255,0.9)">{{ $l_x['big'] ?? '' }}</span></span>
  <span style="padding: 16px; display: flex; flex-direction: column; gap: 8px; flex: 1">
    <span style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center"><span style="padding: 1px 9px; border-radius: 999px; background: #E2E9E9; color: #083433; font-size: 12px; font-weight: 700">{{ $l_x['cat'] ?? '' }}</span><span style="font-size: 12.5px; color: #6e6e6e">{{ $l_x['meta'] ?? '' }}</span></span>
    <b style="font-size: 17px; line-height: 1.3">{{ $l_x['title'] ?? '' }}</b>
    <span style="color: #6e6e6e; font-size: 14.5px">{{ $l_x['text'] ?? '' }}</span>
    @if (!empty($l_x['hasBadge']))<span style="font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px; background: #fef3e2; color: #8a5a10; align-self: flex-start">{{ $l_x['badge'] ?? '' }}</span>@endif
    <span style="margin-top: auto; display: inline-flex; align-items: center; gap: 6px; font-size: 13.5px; font-weight: 700; color: #083433">{{ $l_x['cta'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
  </span>
</a>@endforeach</div>
<p data-filter-empty @if (empty($empty)) hidden @endif style="margin: 0; padding: 24px; text-align: center; color: #6e6e6e">{{ $t['noResult'] ?? '' }}</p>
<section style="border-radius: 18px; background: #0B4847; color: #FFFFFF; padding: clamp(22px, 3cqi, 40px); display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between">
  <div style="flex: 1 1 420px; min-width: 0; display: flex; flex-direction: column; gap: 6px"><h2 style="margin: 0; font-size: clamp(22px, 2.2cqi, 30px); font-weight: 800; line-height: 1.15">{{ $band['title'] ?? '' }}</h2><p style="margin: 0; color: rgba(255,255,255,0.86)">{{ $band['text'] ?? '' }}</p></div>
  <div style="display: flex; flex-wrap: wrap; gap: 10px">
    <a href="{{ $band['cta1']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; background: #FFFFFF; color: #0B4847; font-weight: 700; text-decoration: none; white-space: nowrap">{{ $band['cta1']['label'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
    @if (!empty($band['has2']))<a href="{{ $band['cta2']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.5); color: #FFFFFF; font-weight: 700; text-decoration: none; white-space: nowrap">{{ $band['cta2']['label'] ?? '' }}</a>@endif
  </div>
</section></main>
</div>
