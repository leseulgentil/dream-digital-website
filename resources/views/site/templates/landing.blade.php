{{-- Généré depuis la maquette TplLanding.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>
<section aria-labelledby="titre" style="border-radius: 18px; border: 1px solid #e6e6e6; overflow: hidden; display: flex; flex-wrap: wrap; {{ $hero['secSt'] ?? '' }}">
  <div style="flex: 999 1 520px; min-width: 0; padding: clamp(22px, 3cqi, 44px); display: flex; flex-direction: column; gap: 14px">
    <div style="display: flex; align-items: center; gap: 12px">
      @if (!empty($hero['isEsim']))<img src="{{ $esimMark ?? '' }}" alt="" style="width: 48px; height: 48px; border-radius: 13px; background: #FFFFFF; flex-shrink: 0">@endif
      @if (!empty($hero['isDialo']))<span style="width: 48px; height: 48px; border-radius: 13px; background: #FFFFFF; color: #1E3A8A; display: grid; place-items: center; font-weight: 800; font-size: 22px; flex-shrink: 0">D</span>@endif
      @if (!empty($hero['plain']))<span style="width: 48px; height: 48px; border-radius: 13px; display: grid; place-items: center; flex-shrink: 0; {{ $hero['tileSt'] ?? '' }}"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $hero['icon'] ?? '' }}"></path></svg></span>@endif
      <span style="font-size: 12.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; {{ $hero['eyeSt'] ?? '' }}">{{ $hero['eyebrow'] ?? '' }}</span>
    </div>
    <h1 id="titre" style="margin: 0; font-size: clamp(30px, 3.6cqi, 48px); font-weight: 800; line-height: 1.08; letter-spacing: -0.02em; max-width: 900px">{{ $hero['title'] ?? '' }}</h1>
    <p style="margin: 0; font-size: clamp(15px, 1.3cqi, 17.5px); max-width: 780px; {{ $hero['leadSt'] ?? '' }}">{{ $hero['lead'] ?? '' }}</p>
    @if (!empty($hero['hasBadges']))<div style="display: flex; flex-wrap: wrap; gap: 6px">@foreach (($hero['badges'] ?? []) as $l_b)<span style="padding: 2px 11px; border-radius: 999px; font-size: 12.5px; font-weight: 700; {{ $hero['badgeSt'] ?? '' }}">{{ $l_b ?? '' }}</span>@endforeach</div>@endif
    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 4px">
      <a href="{{ $hero['cta1']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; font-weight: 700; text-decoration: none; white-space: nowrap; {{ $hero['b1St'] ?? '' }}">{{ $hero['cta1']['label'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
      @if (!empty($hero['has2']))<a href="{{ $hero['cta2']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; font-weight: 700; text-decoration: none; white-space: nowrap; {{ $hero['b2St'] ?? '' }}">{{ $hero['cta2']['label'] ?? '' }}</a>@endif
    </div>
  </div>
  @if (!empty($hero['hasPoints']))<aside style="flex: 1 1 340px; min-width: 0; padding: clamp(18px, 2.4cqi, 32px); display: flex; flex-direction: column; gap: 12px; {{ $hero['asideSt'] ?? '' }}">
    <b style="font-size: 15px">{{ $hero['pointsTitle'] ?? '' }}</b>
    <ul style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 10px">@foreach (($hero['points'] ?? []) as $l_x)<li style="display: flex; gap: 10px; font-weight: 600"><span style="width: 20px; height: 20px; border-radius: 50%; background: #e6f5f0; color: #0b8b6b; display: grid; place-items: center; flex-shrink: 0; margin-top: 2px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12l5 5L20 7"></path></svg></span><span>{{ $l_x ?? '' }}</span></li>@endforeach</ul>
  </aside>@endif
</section>

@foreach (($groups ?? []) as $l_g)<section style="display: flex; flex-direction: column; gap: 12px">
  <div style="display: flex; flex-direction: column; gap: 4px; padding: 0 4px"><span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847">{{ $l_g['eyebrow'] ?? '' }}</span><h2 style="margin: 0; font-size: clamp(22px, 2.3cqi, 30px); font-weight: 800; line-height: 1.15; letter-spacing: -0.015em">{{ $l_g['label'] ?? '' }}</h2></div>
  <div class="g3">@foreach (($l_g['items'] ?? []) as $l_x)<a href="{{ $l_x['href'] ?? '' }}" class="lift" style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 18px; display: flex; flex-direction: column; gap: 10px; color: #2d2d2d; text-decoration: none">
    <span style="display: flex; align-items: center; gap: 12px">
      @if (!empty($l_x['plain']))<span style="width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; flex-shrink: 0; {{ $l_x['tileSt'] ?? '' }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $l_x['icon'] ?? '' }}"></path></svg></span>@endif
      @if (!empty($l_x['isDialo']))<span style="width: 40px; height: 40px; border-radius: 11px; background: #1E3A8A; color: #FFFFFF; display: grid; place-items: center; font-weight: 800; flex-shrink: 0">D</span>@endif
      @if (!empty($l_x['isEsim']))<img src="{{ $esimMark ?? '' }}" alt="" style="width: 40px; height: 40px; border-radius: 11px; border: 1px solid #e6e6e6; flex-shrink: 0">@endif
      <b style="font-size: 17px">{{ $l_x['t'] ?? '' }}</b>
    </span>
    <span style="color: #6e6e6e; font-size: 14.5px">{{ $l_x['d'] ?? '' }}</span>
    @if (!empty($l_x['hasB']))<span style="display: flex; flex-wrap: wrap; gap: 6px">@foreach (($l_x['b'] ?? []) as $l_b)<span style="padding: 1px 9px; border-radius: 999px; background: #f0f0f0; color: #444444; font-size: 12px; font-weight: 700">{{ $l_b ?? '' }}</span>@endforeach</span>@endif
    @if (!empty($l_x['hasK']))<ul style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 6px">@foreach (($l_x['k'] ?? []) as $l_k)<li style="display: flex; gap: 8px; font-size: 14px; font-weight: 600"><span style="width: 20px; height: 20px; border-radius: 50%; background: #e6f5f0; color: #0b8b6b; display: grid; place-items: center; flex-shrink: 0; margin-top: 2px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12l5 5L20 7"></path></svg></span><span>{{ $l_k ?? '' }}</span></li>@endforeach</ul>@endif
    <span style="margin-top: auto; display: inline-flex; align-items: center; gap: 6px; font-size: 13.5px; font-weight: 700; color: #083433">{{ $t['see'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
  </a>@endforeach</div>
</section>@endforeach
<section style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(18px, 2.4cqi, 28px); display: flex; flex-direction: column; gap: 14px">
  <div style="display: flex; flex-direction: column; gap: 6px; padding: 0 4px"><span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847">{{ $proofsHead['eyebrow'] ?? '' }}</span><h2 style="margin: 0; font-size: clamp(22px, 2.3cqi, 30px); font-weight: 800; line-height: 1.15; letter-spacing: -0.015em">{{ $proofsHead['title'] ?? '' }}</h2>@if (!empty($proofsHead['hasLead']))<p style="margin: 0; color: #6e6e6e; max-width: 820px">{{ $proofsHead['lead'] ?? '' }}</p>@endif</div>
  <div class="g4">@foreach (($proofs ?? []) as $l_x)<div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 18px; display: flex; flex-direction: column; gap: 10px"><span style="width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; {{ $l_x['tileSt'] ?? '' }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $l_x['icon'] ?? '' }}"></path></svg></span><b style="font-size: 16.5px; line-height: 1.3">{{ $l_x['t'] ?? '' }}</b><span style="color: #6e6e6e; font-size: 14.5px">{{ $l_x['d'] ?? '' }}</span></div>@endforeach</div>
</section>
<section style="border-radius: 18px; background: #0B4847; color: #FFFFFF; padding: clamp(22px, 3cqi, 40px); display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between">
  <div style="flex: 1 1 420px; min-width: 0; display: flex; flex-direction: column; gap: 6px"><h2 style="margin: 0; font-size: clamp(22px, 2.2cqi, 30px); font-weight: 800; line-height: 1.15">{{ $band['title'] ?? '' }}</h2><p style="margin: 0; color: rgba(255,255,255,0.86)">{{ $band['text'] ?? '' }}</p></div>
  <div style="display: flex; flex-wrap: wrap; gap: 10px">
    <a href="{{ $band['cta1']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; background: #FFFFFF; color: #0B4847; font-weight: 700; text-decoration: none; white-space: nowrap">{{ $band['cta1']['label'] ?? '' }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
    @if (!empty($band['has2']))<a href="{{ $band['cta2']['href'] ?? '' }}" style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.5); color: #FFFFFF; font-weight: 700; text-decoration: none; white-space: nowrap">{{ $band['cta2']['label'] ?? '' }}</a>@endif
  </div>
</section></main>
</div>
