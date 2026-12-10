{{--
  En-tête du site : barre de marque, méga-menu MENU2 (desktop) et menu mobile progressif.
  Maquette : components/SiteHeader.dc.html. Les panneaux sont rendus côté serveur
  et pilotés par resources/js/site.js (survol, clic, clavier, Échap).
--}}
@php
  use App\Support\Site\SiteMenu;
  use App\Support\Site\SiteRoutes;

  $isEn = $locale === 'en';
  $tx = $isEn
    ? ['home' => 'Dream Digital — home', 'tag' => 'Telecoms', 'nav' => 'Main navigation', 'search' => 'Search', 'langAria' => 'Language: English. Switch to French', 'langTitle' => 'Version française', 'langCode' => 'EN',
       'client' => 'Customer area', 'expert' => 'Talk to an expert', 'openMenu' => 'Open the menu', 'closeMenu' => 'Close the menu', 'sub' => 'Submenu', 'back' => 'Back', 'menu' => 'Menu', 'all' => 'All:', 'more' => 'See the page']
    : ['home' => 'Dream Digital — accueil', 'tag' => 'Télécoms', 'nav' => 'Navigation principale', 'search' => 'Rechercher', 'langAria' => 'Langue : français. Passer en anglais', 'langTitle' => 'English version', 'langCode' => 'FR',
       'client' => 'Espace client', 'expert' => 'Parler à un expert', 'openMenu' => 'Ouvrir le menu', 'closeMenu' => 'Fermer le menu', 'sub' => 'Sous-menu', 'back' => 'Retour', 'menu' => 'Menu', 'all' => 'Tout :', 'more' => 'Voir la page'];
  $entries = SiteMenu::forHeader($locale, $current ?? '');
  $homeHref = SiteRoutes::url('/', $locale);
  $searchHref = SiteRoutes::url('/recherche', $locale);
  $expertHref = SiteRoutes::url('/contact/commercial', $locale);
  $altHref = $altHref ?? SiteRoutes::url('/', $isEn ? 'fr' : 'en');
  $frHref = $isEn ? $altHref : '#';
  $enHref = $isEn ? '#' : $altHref;
  $clientUrl = config('dream-digital.site.customer_area_url');
  $esimMark = \App\Support\Site\SiteView::esimMark();
  $itemData = function (array $entry, array $cat, array $x) {
    return [
      'title' => $x['t'], 'desc' => $x['d'], 'eyebrow' => $entry['label'] . ' › ' . $cat['label'],
      'icon' => $x['icon'], 'office' => $x['isOffice'] ? $x['code'] : '', 'badges' => $x['badges'], 'benefits' => $x['benefits'],
      'more' => $x['href'], 'cta' => $entry['cta'], 'ctaHref' => $entry['ctaHref'],
    ];
  };
@endphp
<div class="dd site-header" data-site-header style="position: sticky; top: 0; z-index: 50; color: #2d2d2d; font: 500 15px/1.5 'Montserrat', system-ui, sans-serif">
<header style="position: relative; z-index: 50; background: #0B4847; color: #FFFFFF">
  <div style="max-width: 1440px; margin: 0 auto; height: 64px; padding: 0 clamp(16px, 2cqi, 28px); display: flex; align-items: center; gap: 12px">
    <a href="{{ $homeHref }}" aria-label="{{ $tx['home'] }}" style="display: flex; align-items: center; gap: 10px; color: #FFFFFF; flex-shrink: 0; text-decoration: none">
      <span style="width: 36px; height: 36px; border-radius: 10px; background: #FFFFFF; color: #0B4847; display: grid; place-items: center; font-weight: 800; font-size: 15px; letter-spacing: -0.02em">DD</span>
      <span style="display: flex; flex-direction: column; line-height: 1.1"><span style="font-weight: 700; font-size: 16px">Dream Digital</span><span style="font-size: 10.5px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; opacity: .78">{{ $tx['tag'] }}</span></span>
    </a>
    <nav class="dk" aria-label="{{ $tx['nav'] }}" style="display: flex; align-items: center; gap: 0; flex: 1; min-width: 0; height: 64px">
      @foreach ($entries as $n)
        @if (! $n['hasDD'])
          <a href="{{ $n['href'] }}" class="site-nav-link{{ $n['current'] ? ' is-current' : '' }}" data-nav-link @if ($n['current']) aria-current="page" @endif><svg class="nvi" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $n['icon'] }}"></path></svg>{{ $n['label'] }}</a>
        @else
          <button type="button" class="site-nav-link{{ $n['current'] ? ' is-current' : '' }}" aria-haspopup="true" aria-expanded="false" aria-controls="mega-{{ $n['id'] }}" data-mega-trigger="{{ $n['id'] }}"><svg class="nvi" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $n['icon'] }}"></path></svg>{{ $n['label'] }}<svg class="site-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg></button>
        @endif
      @endforeach
    </nav>
    <div class="dk" style="display: flex; align-items: center; gap: 8px; flex-shrink: 0">
      <a href="{{ $searchHref }}" aria-label="{{ $tx['search'] }}" class="site-hbtn"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg></a>
      <a href="{{ $altHref }}" hreflang="{{ $isEn ? 'fr' : 'en' }}" aria-label="{{ $tx['langAria'] }}" title="{{ $tx['langTitle'] }}" class="site-hbtn" style="font-weight: 700; gap: 5px"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M3 12h18M12 3c3.5 3.5 3.5 14.5 0 18M12 3c-3.5 3.5-3.5 14.5 0 18"></path></svg>{{ $tx['langCode'] }}</a>
      @if ($clientUrl)
        <a href="{{ $clientUrl }}" aria-label="{{ $tx['client'] }}" title="{{ $tx['client'] }}" class="site-hbtn" style="width: 40px; padding: 0; justify-content: center" rel="noopener"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg></a>
      @endif
      <a href="{{ $expertHref }}" style="height: 40px; padding: 0 16px; display: flex; align-items: center; border-radius: 10px; background: #FFFFFF; color: #0B4847; font-size: 14px; font-weight: 700; white-space: nowrap; text-decoration: none; gap: 7px"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M3 14v-2a9 9 0 0 1 18 0v2M3 14h3v6H4a1 1 0 0 1-1-1zM21 14h-3v6h2a1 1 0 0 0 1-1z"></path></svg>{{ $tx['expert'] }}</a>
    </div>
    <div class="mb" style="margin-left: auto; align-items: center; gap: 8px">
      <a href="{{ $searchHref }}" aria-label="{{ $tx['search'] }}" class="site-hbtn" style="width: 44px; height: 44px; padding: 0; justify-content: center"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg></a>
      <button type="button" aria-label="{{ $tx['openMenu'] }}" aria-expanded="false" aria-controls="site-mobile-menu" data-mobile-open class="site-hbtn" style="width: 44px; height: 44px; padding: 0; justify-content: center"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg></button>
    </div>
  </div>

  {{-- MÉGA-MENU : un panneau par entrée (colonnes + fiche du lien survolé) --}}
  @foreach ($entries as $n)
    @continue (! $n['hasDD'])
    @php
      $first = $n['cats'][0]['items'][0];
      $fd = $itemData($n, $n['cats'][0], $first);
    @endphp
    <div class="dk fade site-mega" id="mega-{{ $n['id'] }}" data-mega-panel="{{ $n['id'] }}" role="region" aria-label="{{ $tx['sub'] }} {{ $n['label'] }}" hidden style="position: absolute; left: 0; right: 0; top: 64px; z-index: 60; padding: 12px clamp(16px, 2cqi, 28px) 20px; color: #2d2d2d">
      <div style="max-width: 1384px; margin: 0 auto; display: flex">
      <div style="border-radius: 18px; overflow: hidden; background: #FFFFFF; border: 1px solid #e6e6e6; box-shadow: 0 30px 80px rgba(20,20,20,0.22); width: min({{ (int) $n['w'] }}px, 100%); {{ $n['off'] < 0 ? 'margin-left: auto' : 'margin-left: ' . (int) $n['off'] . 'px' }}">
        <div style="display: grid; grid-template-columns: repeat({{ count($n['cols']) }}, minmax(0, 1fr)) 340px">
          @foreach ($n['cols'] as $sections)
            <div style="padding: 16px 12px; border-right: 1px solid #e6e6e6; display: flex; flex-direction: column; gap: 2px">
              @foreach ($sections as $k => $col)
                @if ($k > 0)<div style="height: 1px; background: #e6e6e6; margin: 10px 10px 12px"></div>@endif
                <div style="font-size: 11.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #767676; padding: 4px 10px 8px">{{ $col['label'] }}</div>
                @foreach ($col['items'] as $x)
                  <a href="{{ $x['href'] }}" class="site-mega-item{{ $x === $first ? ' is-on' : '' }}" data-mega-item='@json($itemData($n, $col, $x))'>
                    @if ($x['plain'])<span style="width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; flex-shrink: 0; {{ $x['tileSt'] }}"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $x['icon'] }}"></path></svg></span>@endif
                    @if ($x['isDialo'])<span style="width: 32px; height: 32px; border-radius: 9px; background: #1E3A8A; color: #FFFFFF; display: grid; place-items: center; font-weight: 800; flex-shrink: 0">D</span>@endif
                    @if ($x['isEsim'])<img src="{{ $esimMark }}" alt="" width="32" height="32" style="width: 32px; height: 32px; border-radius: 9px; border: 1px solid #e6e6e6; flex-shrink: 0">@endif
                    @if ($x['isOffice'])<span style="width: 34px; height: 34px; border-radius: 10px; background: #E2E9E9; color: #083433; display: grid; place-items: center; font-size: 12px; font-weight: 800; flex-shrink: 0">{{ $x['code'] }}</span>@endif
                    <span style="display: flex; flex-direction: column; min-width: 0"><b style="font-size: 14px">{{ $x['t'] }}</b><span style="font-size: 12.5px; color: #6e6e6e; line-height: 1.35">{{ $x['d'] }}</span></span>
                  </a>
                @endforeach
              @endforeach
            </div>
          @endforeach
          <div style="padding: 16px; background: #f4f4f4">
            @include('site.partials.mega-preview', ['fd' => $fd, 'tx' => $tx, 'variant' => 'desktop'])
          </div>
        </div>
        @if ($n['foot'])
          <div style="padding: 12px 20px; border-top: 1px solid #e6e6e6; background: #fafafa; display: flex; align-items: center; gap: 14px; font-size: 13px; color: #6e6e6e"><span style="flex: 1">{{ $n['foot'] }}</span><a href="{{ $n['footHref'] }}" style="font-weight: 700; color: #083433; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; white-space: nowrap">{{ $n['footLabel'] }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
        @endif
      </div>
      </div>
    </div>
  @endforeach
</header>
<button type="button" class="dk site-mega-backdrop" aria-label="{{ $tx['closeMenu'] }}" data-mega-close hidden style="position: fixed; inset: 64px 0 0 0; z-index: 40; border: 0; background: rgba(15,23,42,0.45)"></button>

{{-- MENU MOBILE : navigation progressive (niveaux 0, 1 et fiche) --}}
<div class="mb fade site-mobile" id="site-mobile-menu" data-mobile-menu role="dialog" aria-modal="true" aria-label="{{ $tx['menu'] }}" hidden style="position: fixed; inset: 0; overflow-y: auto; z-index: 80; background: #f4f4f4; flex-direction: column">
  <div style="height: 64px; padding: 0 14px; display: flex; align-items: center; justify-content: space-between; background: #0B4847; color: #FFFFFF; flex-shrink: 0">
    <button type="button" data-mobile-back hidden style="height: 44px; padding: 0 8px; border: 0; background: transparent; color: #FFFFFF; display: flex; align-items: center; gap: 6px; font-weight: 700"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg>{{ $tx['back'] }}</button>
    <span data-mobile-title style="font-weight: 700">{{ $tx['menu'] }}</span>
    <button type="button" aria-label="{{ $tx['closeMenu'] }}" data-mobile-close class="site-hbtn" style="width: 44px; height: 44px; padding: 0; justify-content: center"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
  </div>
  <div style="padding: 14px; display: flex; flex-direction: column; gap: 10px">
    <div data-mobile-level="0" style="display: flex; flex-direction: column; gap: 10px">
      <div style="border-radius: 14px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">
        @foreach ($entries as $x)
          @if (! $x['hasDD'])
            <a href="{{ $x['href'] }}" class="site-m-row"><span class="site-m-ico"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#0B4847" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $x['icon'] }}"></path></svg></span><b style="flex: 1">{{ $x['label'] }}</b></a>
          @else
            <button type="button" class="site-m-row" data-mobile-open-entry="{{ $x['id'] }}"><span class="site-m-ico"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#0B4847" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $x['icon'] }}"></path></svg></span><b style="flex: 1">{{ $x['label'] }}</b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#767676" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg></button>
          @endif
        @endforeach
      </div>
      <a href="{{ $expertHref }}" style="min-height: 50px; display: flex; align-items: center; justify-content: center; gap: 8px; border-radius: 10px; background: #0B4847; color: #FFFFFF; font-weight: 700; text-decoration: none"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M3 14v-2a9 9 0 0 1 18 0v2M3 14h3v6H4a1 1 0 0 1-1-1zM21 14h-3v6h2a1 1 0 0 0 1-1z"></path></svg>{{ $tx['expert'] }}</a>
      @if ($clientUrl)
        <a href="{{ $clientUrl }}" rel="noopener" style="min-height: 46px; display: flex; align-items: center; justify-content: center; gap: 8px; border-radius: 10px; border: 1px solid #d0d0d0; background: #FFFFFF; color: #2d2d2d; font-weight: 700; text-decoration: none">{{ $tx['client'] }}</a>
      @endif
      <div style="display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #d0d0d0; border-radius: 10px; overflow: hidden; background: #FFFFFF"><a href="{{ $frHref }}" lang="fr" style="min-height: 44px; display: grid; place-items: center; font-weight: 700; text-decoration: none; {{ $isEn ? 'background: #FFFFFF; color: #6e6e6e' : 'background: #0B4847; color: #FFFFFF' }}" @if (! $isEn) aria-current="true" @endif>Français</a><a href="{{ $enHref }}" lang="en" style="min-height: 44px; display: grid; place-items: center; border-left: 1px solid #d0d0d0; font-weight: 700; text-decoration: none; {{ $isEn ? 'background: #0B4847; color: #FFFFFF' : 'background: #FFFFFF; color: #6e6e6e' }}" @if ($isEn) aria-current="true" @endif>English</a></div>
    </div>
    @foreach ($entries as $n)
      @continue (! $n['hasDD'])
      <div data-mobile-level="1" data-entry="{{ $n['id'] }}" data-title="{{ $n['label'] }}" hidden style="display: flex; flex-direction: column; gap: 10px">
        <a href="{{ $n['href'] }}" style="min-height: 48px; display: flex; align-items: center; justify-content: space-between; padding: 0 14px; border-radius: 12px; background: #0B4847; color: #FFFFFF; font-weight: 700; text-decoration: none"><span>{{ $tx['all'] }} {{ $n['label'] }}</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
        @foreach ($n['cats'] as $col)
          <div style="border-radius: 14px; background: #FFFFFF; border: 1px solid #e6e6e6; overflow: hidden">
            <div style="min-height: 38px; padding: 0 14px; display: flex; align-items: center; background: #EEF3F3; color: #083433; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase">{{ $col['label'] }}</div>
            @foreach ($col['items'] as $x)
              <button type="button" class="site-m-item" data-mobile-item='@json($itemData($n, $col, $x))'>
                @if ($x['plain'])<span style="width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; flex-shrink: 0; {{ $x['tileSt'] }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $x['icon'] }}"></path></svg></span>@endif
                @if ($x['isDialo'])<span style="width: 30px; height: 30px; border-radius: 9px; background: #1E3A8A; color: #FFFFFF; display: grid; place-items: center; font-weight: 800; flex-shrink: 0">D</span>@endif
                @if ($x['isEsim'])<img src="{{ $esimMark }}" alt="" width="30" height="30" style="width: 30px; height: 30px; border-radius: 9px; border: 1px solid #e6e6e6; flex-shrink: 0">@endif
                @if ($x['isOffice'])<span style="width: 30px; height: 30px; border-radius: 9px; background: #E2E9E9; color: #083433; display: grid; place-items: center; font-size: 11px; font-weight: 800; flex-shrink: 0">{{ $x['code'] }}</span>@endif
                <span style="flex: 1; display: flex; flex-direction: column"><b style="font-size: 14.5px">{{ $x['t'] }}</b><span style="font-size: 12.5px; color: #6e6e6e">{{ $x['d'] }}</span></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#767676" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg>
              </button>
            @endforeach
          </div>
        @endforeach
      </div>
    @endforeach
    <div data-mobile-level="3" hidden>
      @include('site.partials.mega-preview', ['fd' => null, 'tx' => $tx, 'variant' => 'mobile'])
    </div>
  </div>
</div>
</div>
