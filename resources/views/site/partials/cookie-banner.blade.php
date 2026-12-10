{{-- Bandeau cookies : le site n'utilise que des cookies techniques ; le choix est mémorisé dans le navigateur. --}}
@php $isEn = ($locale ?? 'fr') === 'en'; @endphp
<div class="site-cookie noprint" data-cookie-banner role="region" aria-label="{{ $isEn ? 'Cookies' : 'Cookies' }}" hidden>
  <p>
    {{ $isEn ? 'We use technical cookies to run the site (session, language, security). No advertising cookie is set without your consent.' : 'Nous utilisons des cookies techniques pour faire fonctionner le site (session, langue, sécurité). Aucun cookie publicitaire n’est déposé sans votre accord.' }}
    @if (in_array('/legal/cookies', \App\Support\Site\SiteContent::visibleLegalPaths($locale ?? 'fr'), true))
      <a href="{{ \App\Support\Site\SiteRoutes::url('/legal/cookies', $locale ?? 'fr') }}">{{ $isEn ? 'Cookie policy' : 'Politique cookies' }}</a>
    @endif
  </p>
  <button type="button" class="is-ghost" data-cookie-choice="refused">{{ $isEn ? 'Refuse' : 'Refuser' }}</button>
  <button type="button" class="is-primary" data-cookie-choice="accepted">{{ $isEn ? 'Accept' : 'Accepter' }}</button>
</div>
