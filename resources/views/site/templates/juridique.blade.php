{{-- Généré depuis la maquette TplJuridique.dc.html puis adapté. --}}
<div class="dd" style="color: #2d2d2d; font: 500 15px/1.55 'Montserrat', system-ui, sans-serif">
<main id="contenu" style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: clamp(14px, 1.8cqi, 24px) clamp(12px, 2cqi, 28px) clamp(28px, 3cqi, 44px); display: flex; flex-direction: column; gap: clamp(14px, 1.6cqi, 20px)">
<nav aria-label="{{ $t['crumbs'] ?? '' }}" style="font-size: 13px; color: #6e6e6e; display: flex; flex-wrap: wrap; gap: 6px; align-items: center">
  @foreach (($crumbs ?? []) as $l_c)@if (!empty($l_c['link']))<a href="{{ $l_c['href'] ?? '' }}" style="color: #6e6e6e">{{ $l_c['label'] ?? '' }}</a><span aria-hidden="true">›</span>@endif @if (!empty($l_c['last']))<b aria-current="page" style="color: #2d2d2d">{{ $l_c['label'] ?? '' }}</b>@endif @endforeach
</nav>

<div role="note" class="noprint" style="display: flex; gap: 10px; align-items: center; padding: 12px 16px; border-radius: 12px; background: #fef3e2; color: #6b4508; font-size: 14px; font-weight: 600"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M12 3l10 18H2zM12 10v5M12 18v.5"></path></svg><span>{{ $t['legalWarn'] ?? '' }}</span></div>
<div style="display: flex; flex-wrap: wrap; gap: clamp(14px, 1.6cqi, 20px); align-items: flex-start">
  <nav aria-label="{{ $t['toc'] ?? '' }}" class="noprint" style="flex: 1 1 260px; min-width: 0; border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: 12px; display: flex; flex-direction: column; gap: 2px">
    <span style="font-size: 11.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #767676; padding: 4px 10px 6px">{{ $t['toc'] ?? '' }}</span>
    @foreach (($secs ?? []) as $l_s)<a href="#{{ $l_s['id'] ?? '' }}" style="min-height: 38px; padding: 4px 10px; display: flex; align-items: center; gap: 8px; border-radius: 9px; font-size: 13.5px; color: #2d2d2d"><span style="font-weight: 800; color: #0B4847; min-width: 18px">{{ $l_s['n'] ?? '' }}</span>{{ $l_s['title'] ?? '' }}</a>@endforeach
    <div style="height: 1px; background: #e6e6e6; margin: 8px 6px"></div>
    @foreach (($others ?? []) as $l_o)<a href="{{ $l_o['href'] ?? '' }}" aria-current="{{ !empty($l_o['cur']) ? 'true' : 'false' }}" style="min-height: 34px; padding: 2px 10px; display: flex; align-items: center; border-radius: 9px; font-size: 13px; {{ $l_o['st'] ?? '' }}">{{ $l_o['t'] ?? '' }}</a>@endforeach
  </nav>
  <article style="flex: 999 1 640px; min-width: 0; border-radius: 16px; background: #FFFFFF; border: 1px solid #e6e6e6; padding: clamp(22px, 3cqi, 44px); display: flex; flex-direction: column; gap: 18px">
    <header style="display: flex; flex-direction: column; gap: 10px; padding-bottom: 16px; border-bottom: 1px solid #e6e6e6">
      <span style="font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #0B4847">{{ $p['eyebrow'] ?? '' }}</span>
      <h1 style="margin: 0; font-size: clamp(28px, 3cqi, 40px); font-weight: 800; line-height: 1.1">{{ $p['title'] ?? '' }}</h1>
      <p style="margin: 0; color: #555555; font-size: 16.5px">{{ $p['lead'] ?? '' }}</p>
      <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between"><span style="font-size: 13.5px; color: #6e6e6e">{{ $t['updated'] ?? '' }} <b style="color: #2d2d2d">{{ $p['updated'] ?? '' }}</b> · {{ $p['version'] ?? '' }}</span><button type="button" class="noprint" data-print style="min-height: 46px; padding: 0 18px; display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; border: 1px solid #d0d0d0; background: #FFFFFF; color: #2d2d2d; font-weight: 700; text-decoration: none; white-space: nowrap; min-height: 44px"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z"></path></svg>{{ $t['print'] ?? '' }}</button></div>
    </header>
    @foreach (($secs ?? []) as $l_s)<section id="{{ $l_s['id'] ?? '' }}" style="display: flex; flex-direction: column; gap: 10px; scroll-margin-top: 80px">
      <h2 style="margin: 0; font-size: 21px; font-weight: 800">{{ $l_s['n'] ?? '' }}. {{ $l_s['title'] ?? '' }}</h2>
      @if (!empty($l_s['html']))<div class="site-prose">{!! \App\Support\Site\SiteHtml::inline($l_s['html']) !!}</div>@endif
      @foreach (($l_s['paras'] ?? []) as $l_x)<p style="margin: 0; color: #3d3d3d; line-height: 1.7">{!! \App\Support\Site\SiteHtml::inline($l_x) !!}</p>@endforeach
      @if (!empty($l_s['hasBul']))<ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 6px; color: #3d3d3d; line-height: 1.6">@foreach (($l_s['bul'] ?? []) as $l_b)<li>{{ $l_b ?? '' }}</li>@endforeach</ul>@endif
      @if (!empty($l_s['hasTable']))<div style="border: 1px solid #e6e6e6; border-radius: 12px; overflow-x: auto"><table class="tbl"><thead><tr>@foreach (($l_s['th'] ?? []) as $l_h)<th scope="col">{{ $l_h ?? '' }}</th>@endforeach</tr></thead><tbody>@foreach (($l_s['rows'] ?? []) as $l_r)<tr>@foreach (($l_r ?? []) as $l_cell)<td>{{ $l_cell ?? '' }}</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
    </section>@endforeach
    @if (!empty($hasForm))<section id="formulaire" class="noprint" style="border: 1px solid #e6e6e6; border-radius: 14px; padding: clamp(18px, 2.4cqi, 26px); display: flex; flex-direction: column; gap: 16px; background: #fafafa; scroll-margin-top: 80px">
      <h2 style="margin: 0; font-size: 21px; font-weight: 800">{{ $p['formTitle'] ?? '' }}</h2><p style="margin: 0; color: #555555">{{ $p['formLead'] ?? '' }}</p>
      @include('site.partials.form', ['action' => $action, 'fields' => $fields, 'submit' => $submit, 'confText' => $confText, 'privacyHref' => $privacyHref, 't' => $t, 'formStyle' => 'display: flex; flex-direction: column; gap: 16px; position: relative'])
    </section>@endif
  </article>
</div></main>
</div>
