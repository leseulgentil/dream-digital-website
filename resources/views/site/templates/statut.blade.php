{{-- Généré depuis la maquette TplStatut.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<header style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(20px, 2.6cqi, 32px); display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between">
  <div style="flex: 1 1 480px; min-width: 0; display: flex; flex-direction: column; gap: 8px"><span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847">{{ $p['eyebrow'] ?? '' }}</span><h1 style="margin: 0; font-size: clamp(28px, 3cqi, 40px); font-weight: 800; line-height: 1.1">{{ $p['title'] ?? '' }}</h1><p style="margin: 0; color: #555555">{{ $p['lead'] ?? '' }}</p></div>
  <div role="status" style="display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 12px; font-weight: 700; {{ $overallSt ?? 'background: #e6f5f0; color: #075c46' }}"><span style="width: 12px; height: 12px; border-radius: 50%; {{ $overallDot ?? 'background: #0b8b6b' }}"></span>{{ $p['overall'] ?? '' }}</div>
</header>
@if (!empty($demoText))<div role="note" style="display: flex; gap: 10px; align-items: center; padding: 10px 14px; border-radius: 12px; background: #fef3e2; color: #6b4508; font-size: 14px; font-weight: 600"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M12 3l10 18H2zM12 10v5M12 18v.5"></path></svg><span>{{ $demoText ?? '' }}</span></div>@endif
<section style="display: flex; flex-direction: column; gap: 12px"><h2 style="margin: 0; font-size: clamp(22px, 2.3cqi, 30px); font-weight: 800; line-height: 1.15; letter-spacing: -0.015em; padding: 0 4px">{{ $t['svcStatus'] ?? '' }}</h2>
  <div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">@foreach (($svcs ?? []) as $l_s)<div style="min-height: 60px; padding: 10px 18px; display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; border-bottom: 1px solid #e6e6e6">
    <span style="flex: 1 1 240px; min-width: 0"><b style="display: block">{{ $l_s['name'] ?? '' }}</b><span style="font-size: 13px; color: #6e6e6e">{{ $l_s['desc'] ?? '' }}</span></span>
    <span aria-hidden="true" style="display: flex; gap: 2px">@foreach (($l_s['bars'] ?? []) as $l_b)<span style="width: 6px; height: 26px; border-radius: 2px; {{ $l_b ?? '' }}"></span>@endforeach</span>
    <span style="min-width: 150px; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14px; {{ $l_s['st'] ?? '' }}"><span style="width: 10px; height: 10px; border-radius: 50%; {{ $l_s['dot'] ?? '' }}"></span>{{ $l_s['label'] ?? '' }}</span>
  </div>@endforeach</div>
</section>
<section style="display: flex; flex-direction: column; gap: 12px"><h2 style="margin: 0; font-size: clamp(22px, 2.3cqi, 30px); font-weight: 800; line-height: 1.15; letter-spacing: -0.015em; padding: 0 4px">{{ $t['incidents'] ?? '' }}</h2>
  @foreach (($incs ?? []) as $l_i)<article style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 18px; display: flex; flex-direction: column; gap: 6px">
    <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center"><span style="font-size: 13px; color: #6e6e6e">{{ $l_i['date'] ?? '' }}</span><span style="padding: 1px 9px; border-radius: 999px; font-size: 12px; font-weight: 700; {{ $l_i['st'] ?? '' }}">{{ $l_i['status'] ?? '' }}</span></div>
    <b style="font-size: 16.5px">{{ $l_i['title'] ?? '' }}</b><p style="margin: 0; color: #555555">{{ $l_i['text'] ?? '' }}</p>
  </article>@endforeach
</section></main>
</div>
