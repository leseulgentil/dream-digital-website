{{--
  Layout du site public (nouveau design « Proposition C · style Dialo »).
  Variables attendues : $locale, $current (entrée du menu active), $seo (titre,
  description, image, canonique, noindex), $altHref (même page dans l'autre langue).
--}}
@php
  use App\Support\Site\SiteRoutes;
  use App\Support\SiteSettings;

  $locale = $locale ?? 'fr';
  $isEn = $locale === 'en';
  $seo = $seo ?? [];
  $siteName = config('dream-digital.site.company.name', 'Dream Digital');
  // Réglages de Admin > SEO (prioritaires sur la config).
  $titleSuffix = (string) SiteSettings::get('seo.title_suffix', '');
  $title = $seo['title'] ?? $siteName;
  if ($titleSuffix !== '' && $title !== $siteName && ! str_ends_with($title, $titleSuffix)) {
    $title .= $titleSuffix;
  }
  $description = ($seo['description'] ?? null)
    ?: (SiteSettings::get('seo.default_description_'.$locale) ?: data_get(config('dream-digital.site.meta.description_default'), $locale, ''));
  $canonical = $seo['canonical'] ?? request()->url();
  $defaultImage = (string) SiteSettings::get('seo.default_og_image', '');
  $image = $seo['image'] ?? ($defaultImage !== '' ? url($defaultImage) : (config('dream-digital.site.meta.og_image') ?: asset('img/brand/logo-dd-icon.png')));
  $googleVerification = (string) SiteSettings::get('seo.google_site_verification', '');
  $bingVerification = (string) SiteSettings::get('seo.bing_site_verification', '');
  $siteIndexable = filter_var(config('dream-digital.launch.public_indexable', false), FILTER_VALIDATE_BOOLEAN);
  $robots = ! $siteIndexable ? 'noindex, nofollow' : (empty($seo['noindex']) ? 'index, follow' : 'noindex, follow');
  $altHref = $altHref ?? SiteRoutes::url('/', $isEn ? 'fr' : 'en');
  $frUrl = $isEn ? $altHref : $canonical;
  $enUrl = $isEn ? $canonical : $altHref;
  $contentLang = $contentLang ?? $locale;
  // Admin > Apparence du site : « boxed » (centré, par défaut) ou « full » (pleine largeur).
  $layoutMode = SiteSettings::get('site.layout_width', 'boxed') === 'full' ? 'full' : 'boxed';
@endphp
<!DOCTYPE html>
<html lang="{{ $contentLang }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }}</title>
  <meta name="description" content="{{ $description }}">
  <meta name="robots" content="{{ $robots }}">
  @if ($googleVerification !== '')<meta name="google-site-verification" content="{{ $googleVerification }}">@endif
  @if ($bingVerification !== '')<meta name="msvalidate.01" content="{{ $bingVerification }}">@endif
  @if (! empty($seo['keywords']))<meta name="keywords" content="{{ $seo['keywords'] }}">@endif
  <link rel="canonical" href="{{ $canonical }}">
  @if (empty($seo['noAlternates']))
    <link rel="alternate" hreflang="fr" href="{{ $frUrl }}">
    <link rel="alternate" hreflang="en" href="{{ $enUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $frUrl }}">
  @endif
  <meta property="og:type" content="{{ $seo['ogType'] ?? 'website' }}">
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:title" content="{{ $title }}">
  <meta property="og:description" content="{{ $description }}">
  <meta property="og:url" content="{{ $canonical }}">
  <meta property="og:image" content="{{ $image }}">
  <meta property="og:locale" content="{{ $isEn ? 'en_US' : 'fr_FR' }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $title }}">
  <meta name="twitter:description" content="{{ $description }}">
  <meta name="twitter:image" content="{{ $image }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#0B4847">
  <link rel="icon" type="image/svg+xml" href="{{ asset('img/brand/logo-dd-icon.svg') }}">
  <link rel="alternate icon" type="image/png" href="{{ asset('img/brand/logo-dd-icon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap">
  @vite(['resources/css/site.css', 'resources/js/site.js'])
  @if (! empty($jsonLd))
    @foreach ((array) $jsonLd as $ld)
      <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach
  @endif
</head>
<body class="site site--{{ $layoutMode }}" data-locale="{{ $locale }}" data-flag-base="{{ asset('img/flags') }}/">
  <a class="site-skip" href="#contenu">{{ $isEn ? 'Skip to content' : 'Aller au contenu' }}</a>
  @include('site.partials.header', ['locale' => $locale, 'current' => $current ?? '', 'altHref' => $altHref])

  <div id="contenu-wrap" style="min-height: 60vh">
    @yield('content')
  </div>

  @include('site.partials.footer', ['locale' => $locale, 'altHref' => $altHref])
  @include('site.partials.cookie-banner', ['locale' => $locale])

  @if (\App\Support\SiteChat::dialoEnabled())
    {{-- Chat du site Dialo (module « Chat du site », installation par script) --}}
    <script async src="{{ \App\Support\SiteChat::dialoScriptUrl() }}" data-site="{{ \App\Support\SiteChat::dialoSiteKey() }}"></script>
  @endif
</body>
</html>
