{{--
  Fiche du lien survolé dans le méga-menu (desktop) ou choisi dans le menu mobile.
  Remplie par site.js à partir de l'attribut data-mega-item / data-mobile-item.
--}}
@php
  $fd = $fd ?? ['title' => '', 'desc' => '', 'eyebrow' => '', 'icon' => '', 'office' => '', 'badges' => [], 'benefits' => [], 'more' => '#', 'cta' => '', 'ctaHref' => '#'];
  $desktop = ($variant ?? 'desktop') === 'desktop';
@endphp
<div data-preview style="{{ $desktop ? 'height: 100%; ' : '' }}border-radius: 14px; overflow: hidden; background: #FFFFFF; border: 1px solid #e6e6e6; display: flex; flex-direction: column">
  <div style="background: #0B4847; color: #FFFFFF; padding: 16px 18px; display: flex; gap: 14px; align-items: center">
    @if ($desktop)
      <span data-preview-icon-wrap @if ($fd['office']) hidden @endif style="width: 46px; height: 46px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.45); background: rgba(255,255,255,0.1); display: grid; place-items: center; flex-shrink: 0"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path data-preview-icon d="{{ $fd['icon'] }}"></path></svg></span>
      <span data-preview-office @if (! $fd['office']) hidden @endif style="width: 46px; height: 46px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.45); background: rgba(255,255,255,0.1); display: grid; place-items: center; flex-shrink: 0; overflow: hidden"><img data-preview-flag src="{{ $fd['office'] ? asset('img/flags/' . strtolower($fd['office']) . '.svg') : '' }}" alt="" width="30" height="22" class="site-flag" style="width: 30px; height: 22px"></span>
    @endif
    <span style="display: flex; flex-direction: column; gap: 5px; min-width: 0">
      <span data-preview-eyebrow style="font-size: 11px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; opacity: .82">{{ $fd['eyebrow'] }}</span>
      <b data-preview-title style="font-size: {{ $desktop ? '18px' : '21px' }}; line-height: 1.2">{{ $fd['title'] }}</b>
      <span data-preview-badges style="display: flex; flex-wrap: wrap; gap: 6px">@foreach ($fd['badges'] as $b)<span class="site-pill-dark">{{ $b }}</span>@endforeach</span>
    </span>
  </div>
  <div style="padding: 14px 18px; display: flex; flex-direction: column; gap: 10px; flex: 1">
    <p data-preview-desc style="margin: 0; font-size: 13.5px; color: #6e6e6e">{{ $fd['desc'] }}</p>
    <ul data-preview-benefits style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 7px">@foreach ($fd['benefits'] as $b)<li class="site-benefit">{{ $b }}</li>@endforeach</ul>
  </div>
  <div style="padding: 12px 18px; border-top: 1px solid #e6e6e6; display: flex; flex-direction: {{ $desktop ? 'column' : 'column-reverse' }}; gap: 6px">
    <a data-preview-cta href="{{ $fd['ctaHref'] }}" @if (! $fd['cta']) hidden @endif style="min-height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 10px; {{ $desktop ? 'background: #0B4847; color: #FFFFFF' : 'border: 1px solid #d0d0d0; color: #2d2d2d' }}; font-size: 13.5px; font-weight: 700; text-decoration: none; white-space: nowrap">{{ $fd['cta'] }}</a>
    <a data-preview-more href="{{ $fd['more'] }}" style="min-height: {{ $desktop ? '36px' : '48px' }}; display: flex; align-items: center; justify-content: center; gap: 6px; {{ $desktop ? 'color: #083433' : 'border-radius: 10px; background: #0B4847; color: #FFFFFF' }}; font-size: 13px; font-weight: 700; text-decoration: none">{{ $tx['more'] }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
  </div>
</div>
