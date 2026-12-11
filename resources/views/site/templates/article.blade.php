{{-- Généré depuis la maquette TplArticle.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<div style="display: flex; flex-wrap: wrap; gap: clamp(14px, 1.6cqi, 20px); align-items: flex-start">
  <article style="flex: 999 1 640px; min-width: 0; border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">
    <header style="padding: clamp(22px, 3cqi, 40px); display: flex; flex-direction: column; gap: 12px; border-bottom: 1px solid #e6e6e6">
      <span style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center"><span style="padding: 2px 10px; border-radius: 999px; background: #E2E9E9; color: #083433; font-size: 12.5px; font-weight: 700">{{ $p['cat'] ?? '' }}</span>@if (!empty($hasConsent))<span style="font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px; background: #fef3e2; color: #8a5a10">{{ $p['consentNote'] ?? '' }}</span>@endif</span>
      <h1 style="margin: 0; font-size: clamp(28px, 3.2cqi, 44px); font-weight: 800; line-height: 1.1; letter-spacing: -0.02em; max-width: 900px">{{ $p['title'] ?? '' }}</h1>
      <p style="margin: 0; color: #555555; font-size: 17px; max-width: 800px">{{ $p['lead'] ?? '' }}</p>
      <span style="display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 13.5px; color: #6e6e6e"><span>{{ $t['by'] ?? '' }} <b style="color: #2d2d2d">{{ $p['author'] ?? '' }}</b></span><span>{{ $p['date'] ?? '' }}</span><span>{{ $p['reading'] ?? '' }} {{ $t['minutes'] ?? '' }}</span></span>
    </header>
    @if (!empty($cover))
    <figure style="margin: 0">
      <img src="{{ $cover }}" alt="{{ $coverAlt ?? '' }}" style="display: block; width: 100%; height: clamp(180px, 26cqi, 360px); object-fit: cover">
      @if (!empty($credit))<figcaption style="padding: 6px clamp(22px, 3cqi, 40px) 0; font-size: 12.5px; color: #767676">@if (!empty($creditUrl))<a href="{{ $creditUrl }}" rel="noopener nofollow" target="_blank" style="color: #767676">{{ $credit }}</a>@else{{ $credit }}@endif</figcaption>@endif
    </figure>
    @else
    <div aria-hidden="true" style="height: clamp(160px, 22cqi, 280px); background: {{ $coverBg ?? '' }}; display: grid; place-items: center; color: rgba(255,255,255,0.9)"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $icon ?? '' }}"></path></svg></div>
    @endif
    <div style="padding: clamp(22px, 3cqi, 40px); display: flex; flex-direction: column; gap: 18px; max-width: 860px">
      @foreach (($secs ?? []) as $l_s)<section style="display: flex; flex-direction: column; gap: 10px"><h2 style="margin: 0; font-size: 23px; font-weight: 800">{{ $l_s['h'] ?? '' }}</h2>@if (!empty($l_s['html']))<div class="site-prose">{!! \App\Support\Site\SiteHtml::inline($l_s['html']) !!}</div>@endif @foreach (($l_s['paras'] ?? []) as $l_x)<p style="margin: 0; color: #3d3d3d; font-size: 16px; line-height: 1.7">{!! \App\Support\Site\SiteHtml::inline($l_x) !!}</p>@endforeach
        @if (!empty($l_s['hasBul']))<ul style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px">@foreach (($l_s['bul'] ?? []) as $l_b)<li style="display: flex; gap: 10px; font-size: 15.5px"><span style="width: 20px; height: 20px; border-radius: 50%; background: #e6f5f0; color: #0b8b6b; display: grid; place-items: center; flex-shrink: 0; margin-top: 2px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12l5 5L20 7"></path></svg></span><span>{{ $l_b ?? '' }}</span></li>@endforeach</ul>@endif
      </section>@endforeach
      @if (!empty($faq))
      <section style="display: flex; flex-direction: column; gap: 10px">
        <h2 style="margin: 0; font-size: 23px; font-weight: 800">{{ $t['faq'] ?? 'Questions fréquentes' }}</h2>
        <div style="border-radius: 14px; border: 1px solid #e6e6e6; overflow: hidden">@foreach ($faq as $l_q)<div data-disclosure style="border-bottom: 1px solid #e6e6e6">
          <h3 style="margin: 0"><button type="button" aria-expanded="false" aria-controls="afaq-{{ $loop->index }}" data-disclosure-toggle style="width: 100%; min-height: 52px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 14px; border: 0; background: #FFFFFF; color: #2d2d2d; text-align: left; font-size: 15px; font-weight: 700">{{ $l_q['q'] }}<span aria-hidden="true" data-disclosure-sign style="width: 26px; height: 26px; border-radius: 50%; background: #E2E9E9; color: #083433; display: grid; place-items: center; flex-shrink: 0">+</span></button></h3>
          <div id="afaq-{{ $loop->index }}" data-disclosure-panel hidden style="padding: 0 16px 14px; color: #3d3d3d; line-height: 1.65">{!! \App\Support\Site\SiteHtml::inline($l_q['a']) !!}</div>
        </div>@endforeach</div>
      </section>
      @endif
      <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center"><span style="font-size: 13px; color: #6e6e6e; margin-right: 4px">{{ $t['tags'] ?? '' }} :</span>@foreach (($p['tags'] ?? []) as $l_g)<span style="padding: 2px 10px; border-radius: 999px; background: #f0f0f0; font-size: 12.5px; font-weight: 700">{{ $l_g ?? '' }}</span>@endforeach</div>
    </div>
  </article>
  <aside style="flex: 1 1 300px; min-width: 0; display: flex; flex-direction: column; gap: 12px">
    <div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 16px; display: flex; flex-direction: column; gap: 8px"><b>{{ $t['related'] ?? '' }}</b>@foreach (($related ?? []) as $l_r)<a href="{{ $l_r['href'] ?? '' }}" class="row" style="min-height: 44px; padding: 8px 10px; border-radius: 10px; display: flex; flex-direction: column; color: #2d2d2d"><b style="font-size: 14px">{{ $l_r['t'] ?? '' }}</b><span style="font-size: 12.5px; color: #6e6e6e">{{ $l_r['d'] ?? '' }}</span></a>@endforeach</div>
    <div style="border-radius: 16px; background: #0B4847; color: #FFFFFF; padding: 18px; display: flex; flex-direction: column; gap: 10px"><b style="font-size: 17px">{{ $band['title'] ?? '' }}</b><span style="color: rgba(255,255,255,0.86); font-size: 14px">{{ $band['text'] ?? '' }}</span><a href="{{ $band['cta1']['href'] ?? '' }}" style="min-height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: #FFFFFF; color: #0B4847; font-weight: 700; text-decoration: none">{{ $band['cta1']['label'] ?? '' }}</a></div>
  </aside>
</div></main>
</div>
