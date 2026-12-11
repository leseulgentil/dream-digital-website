{{-- Généré depuis la maquette TplFormulaire.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<div style="display: flex; flex-wrap: wrap; gap: clamp(14px, 1.6cqi, 20px); align-items: flex-start">
  <section aria-labelledby="titre" style="flex: 999 1 620px; min-width: 0; border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">
    <div style="background: #0B4847; color: #FFFFFF; padding: clamp(20px, 2.6cqi, 30px); display: flex; gap: 14px; align-items: center">
      <span style="width: 48px; height: 48px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.45); background: rgba(255,255,255,0.1); display: grid; place-items: center; flex-shrink: 0"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $icon ?? '' }}"></path></svg></span>
      <span style="display: flex; flex-direction: column; gap: 4px; min-width: 0"><span style="font-size: 12px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; opacity: .85">{{ $p['eyebrow'] ?? '' }}</span><h1 id="titre" style="margin: 0; font-size: clamp(24px, 2.6cqi, 34px); font-weight: 800; line-height: 1.15">{{ $p['title'] ?? '' }}</h1></span>
    </div>
    @include('site.partials.form', ['action' => $action, 'fields' => $fields, 'submit' => $submit, 'confText' => $confText, 'privacyHref' => $privacyHref, 't' => $t, 'lead' => $p['lead'] ?? '', 'formStyle' => 'padding: clamp(18px, 2.4cqi, 28px); display: flex; flex-direction: column; gap: 18px; position: relative'])
  </section>
  <aside style="flex: 1 1 320px; min-width: 0; display: flex; flex-direction: column; gap: 12px">
    <div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 18px; display: flex; flex-direction: column; gap: 12px"><b style="font-size: 16px">{{ $p['nextTitle'] ?? '' }}</b>
      <ol style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 12px">@foreach (($next ?? []) as $l_x)<li style="display: flex; gap: 10px"><span style="width: 26px; height: 26px; border-radius: 50%; background: #E2E9E9; color: #083433; display: grid; place-items: center; font-weight: 800; font-size: 13px; flex-shrink: 0">{{ $l_x['n'] ?? '' }}</span><span style="font-size: 14.5px"><b>{{ $l_x['t'] ?? '' }}</b><br><span style="color: #6e6e6e">{{ $l_x['d'] ?? '' }}</span></span></li>@endforeach</ol>
    </div>
    <div style="border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 8px">@foreach (($alts ?? []) as $l_a)<a href="{{ $l_a['href'] ?? '' }}" class="row" style="min-height: 56px; padding: 8px 10px; border-radius: 10px; display: flex; gap: 12px; align-items: center; color: #2d2d2d"><span style="width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; {{ $l_a['tileSt'] ?? '' }}"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="{{ $l_a['icon'] ?? '' }}"></path></svg></span><span style="flex: 1; min-width: 0"><b style="font-size: 14px">{{ $l_a['t'] ?? '' }}</b><br><span style="font-size: 12.5px; color: #6e6e6e">{{ $l_a['d'] ?? '' }}</span></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>@endforeach</div>
  </aside>
</div></main>
</div>
