{{--
  Sélecteur de langue (en-tête desktop) : liste déroulante avec drapeaux.
  Le choix est mémorisé dans le cookie dd_locale (site.js, data-lang-choice),
  relu par GeoDetectController quand on arrive sur « / ».
--}}
@php
  $langs = [
    ['fr', 'Français', 'fr', $frHref],
    ['en', 'English', 'gb', $enHref],
  ];
  $currentFlag = $locale === 'en' ? 'gb' : 'fr';
@endphp
<div class="site-lang" data-lang-switch>
  <button type="button" class="site-hbtn" aria-haspopup="true" aria-expanded="false" aria-controls="site-lang-menu" aria-label="{{ $aria }}" data-lang-toggle style="font-weight: 700; gap: 7px">
    <img class="site-flag" src="{{ asset('img/flags/' . $currentFlag . '.svg') }}" alt="" width="22" height="16" style="width: 22px; height: 16px">{{ $code }}<svg class="site-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
  </button>
  <div class="site-lang-menu fade" id="site-lang-menu" data-lang-menu hidden>
    @foreach ($langs as [$langCode, $label, $flag, $href])
      <a href="{{ $langCode === $locale ? '#' : $href }}" hreflang="{{ $langCode }}" lang="{{ $langCode }}" data-lang-choice="{{ $langCode }}" @if ($langCode === $locale) aria-current="true" @endif><img class="site-flag" src="{{ asset('img/flags/' . $flag . '.svg') }}" alt="" width="24" height="18">{{ $label }}</a>
    @endforeach
  </div>
</div>
