{{--
  Pied de page du site. Maquette : components/SiteFooter.dc.html.
  Raison sociale, adresse, téléphone et RCCM viennent de la fiche « Coordonnées »
  de l'admin (config dream-digital.site, alimentée par CompanyProfileService).
--}}
@php
  use App\Support\Site\SiteRoutes;

  $isEn = $locale === 'en';
  $u = fn (string $h) => SiteRoutes::url($h, $locale);
  $site = config('dream-digital.site', []);
  $company = data_get($site, 'company.legal_name') ?: data_get($site, 'company.name') ?: 'Dream Digital SARL';
  $addr = trim(implode(', ', array_filter([data_get($site, 'company.address.line'), data_get($site, 'company.address.city'), data_get($site, 'company.address.country')])));
  $phone = data_get($site, 'contact.phone');
  $whatsapp = data_get($site, 'contact.whatsapp');
  $waHref = $whatsapp ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $whatsapp) : null;
  $email = data_get($site, 'contact.email_sales') ?: 'contact@dream-digital.info';
  $reg = array_filter([data_get($site, 'company.registration_number') ? 'RCCM ' . data_get($site, 'company.registration_number') : null, data_get($site, 'company.tax_id') ? ($isEn ? 'Nat. ID ' : 'Id. nat. ') . data_get($site, 'company.tax_id') : null]);
  $offices = [['cd', 'RDC', 'DR Congo'], ['cg', 'Congo', 'Congo'], ['ci', 'Côte d’Ivoire', 'Côte d’Ivoire'], ['ke', 'Kenya', 'Kenya']];
  $tx = $isEn
    ? ['pitch' => 'Telecommunications and digital services operator. Cloud-hosted platforms, teams in DR Congo, Congo, Côte d’Ivoire and Kenya.', 'addr' => '[Head office address to be confirmed]', 'phone' => '[Phone number to be confirmed]', 'rccm' => 'Company reg. [to be confirmed] · Nat. ID [to be confirmed]', 'legalNav' => 'Legal information', 'cloud' => 'Cloud-hosted platforms']
    : ['pitch' => 'Opérateur de télécommunications et de services digitaux. Plateformes hébergées dans le cloud, équipes en RDC, au Congo, en Côte d’Ivoire et au Kenya.', 'addr' => '[Adresse du siège à valider]', 'phone' => '[Téléphone à valider]', 'rccm' => 'RCCM [à valider] · Id. nat. [à valider]', 'legalNav' => 'Informations légales', 'cloud' => 'Plateformes hébergées dans le cloud'];
  $cols = [
    ['Services', 'Services', [['SMS', 'SMS', '/services/sms'], ['Voix', 'Voice', '/services/voix'], ['Numéros DID', 'DID numbers', '/services/numeros-did'], ['SIP Trunking', 'SIP Trunking', '/services/sip-trunking'], ['WhatsApp Business', 'WhatsApp Business', '/services/whatsapp-business'], ['USSD', 'USSD', '/services/ussd']]],
    ['Opérateurs', 'Carriers', [['SMS Wholesale', 'SMS Wholesale', '/operateurs/sms-wholesale'], ['Voice Wholesale', 'Voice Wholesale', '/operateurs/voice-wholesale'], ['Interconnexion', 'Interconnection', '/operateurs/interconnexion'], ['Corridors', 'Corridors', '/operateurs/corridors'], ['Agrégateurs', 'Aggregators', '/operateurs/agregateurs']]],
    ['Entreprises', 'Business', [['Messagerie', 'Messaging', '/entreprises/messagerie'], ['Téléphonie', 'Telephony', '/entreprises/telephonie'], ['Dialo', 'Dialo', '/plateformes/dialo'], ['eSIM Zone', 'eSIM Zone', '/plateformes/esim-zone'], ['Tarifs', 'Pricing', '/tarifs']]],
    ['Développeurs', 'Developers', [['API et documentation', 'API and documentation', '/developpeurs/api'], ['Quickstart', 'Quickstart', '/developpeurs/quickstart'], ['SMPP et SIP', 'SMPP and SIP', '/developpeurs/smpp-sip'], ['API eSIM', 'eSIM API', '/developpeurs/api-esim'], ['Statut des services', 'Service status', '/developpeurs/statut']]],
    ['Ressources', 'Resources', [['Blog', 'Blog', '/ressources/blog'], ['Guides', 'Guides', '/ressources/guides'], ['Études de cas', 'Case studies', '/ressources/etudes-de-cas'], ['Centre d’aide', 'Help centre', '/ressources/aide'], ['Couverture', 'Coverage', '/couverture']]],
    ['Société', 'Company', [['À propos', 'About us', '/a-propos'], ['Infrastructure', 'Infrastructure', '/a-propos/infrastructure'], ['Partenariats', 'Partnerships', '/a-propos/partenariats'], ['Carrières', 'Careers', '/a-propos/carrieres'], ['Contact', 'Contact', '/contact']]],
  ];
  $legal = [['Confidentialité', 'Privacy policy', '/legal/confidentialite'], ['Conditions d’utilisation', 'Terms of service', '/legal/conditions-utilisation'], ['Suppression des données', 'Data deletion', '/legal/suppression-des-donnees'], ['Consentement messagerie', 'Messaging consent', '/legal/consentement-messagerie'], ['Utilisation acceptable', 'Acceptable use', '/legal/politique-utilisation-acceptable'], ['Mentions légales', 'Legal notice', '/legal/mentions-legales'], ['Cookies', 'Cookies', '/legal/cookies'], ['Sécurité', 'Security', '/legal/securite'], ['Conditions générales de vente', 'Terms of sale', '/legal/conditions-generales-de-vente']];
  $legalOk = \App\Support\Site\SiteContent::visibleLegalPaths($locale ?? 'fr');
  $legal = array_values(array_filter($legal, fn ($l) => in_array($l[2], $legalOk, true)));
  $altHref = $altHref ?? SiteRoutes::url('/', $isEn ? 'fr' : 'en');
@endphp
<footer class="dd" style="background: #2d2d2d; color: #FFFFFF; font: 500 15px/1.5 'Montserrat', system-ui, sans-serif">
  <div style="max-width: var(--dd-max, 1440px); margin: 0 auto; padding: 48px clamp(16px, 2.4cqi, 40px) 28px; display: flex; flex-direction: column; gap: 32px">
    <div style="display: flex; flex-wrap: wrap; gap: 32px">
      <div style="flex: 1 1 260px; display: flex; flex-direction: column; gap: 12px">
        <a href="{{ $u('/') }}" style="display: flex; align-items: center; gap: 10px; color: #FFFFFF; text-decoration: none"><span class="site-logo-mark"><img src="{{ asset('img/brand/logo-dd-icon.svg') }}" alt="" width="26" height="28"></span><span style="display: flex; flex-direction: column; line-height: 1.2"><span style="font-weight: 700; font-size: 17px">Dream Digital</span><span lang="en" style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.78)">{{ config('dream-digital.site.tagline.' . $locale) ?: 'We digitize your business' }}</span></span></a>
        <p style="margin: 0; color: rgba(255,255,255,0.78); font-size: 14px">{{ $tx['pitch'] }}</p>
        <address style="font-style: normal; display: flex; flex-direction: column; gap: 4px; font-size: 14px; color: rgba(255,255,255,0.86)">
          <b style="color: #FFFFFF">{{ $company }}</b>
          <span>{{ $addr ?: $tx['addr'] }}</span>
          @if ($phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" style="color: #FFFFFF">{{ $isEn ? 'Calls' : 'Appels' }} · {{ $phone }}</a>@else<span>{{ $tx['phone'] }}</span>@endif
          @if ($whatsapp)<a href="{{ $waHref }}" class="site-wa" target="_blank" rel="noopener" style="color: #FFFFFF"><img src="{{ asset('img/brand/whatsapp.svg') }}" alt="" width="18" height="18">WhatsApp · {{ $whatsapp }}</a>@endif
          <a href="mailto:{{ $email }}" style="color: #FFFFFF; text-decoration: underline">{{ $email }}</a>
          <span>{{ $reg ? implode(' · ', $reg) : $tx['rccm'] }}</span>
        </address>
        <ul aria-label="{{ $isEn ? 'Our offices' : 'Nos bureaux' }}" style="margin: 0; padding: 0; list-style: none; display: flex; flex-wrap: wrap; gap: 8px 14px; font-size: 13px; color: rgba(255,255,255,0.86)">
          @foreach ($offices as [$cc, $fr, $en])<li style="display: inline-flex; align-items: center; gap: 6px"><img class="site-flag" src="{{ asset('img/flags/' . $cc . '.svg') }}" alt="" width="20" height="15" style="width: 20px; height: 15px">{{ $isEn ? $en : $fr }}</li>@endforeach
        </ul>
      </div>
      <div class="dk" style="flex: 3 1 640px; display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 20px">
        @foreach ($cols as $f)
          <div style="display: flex; flex-direction: column; gap: 8px; min-width: 0"><div style="font-size: 11.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: rgba(255,255,255,0.66)">{{ $isEn ? $f[1] : $f[0] }}</div>@foreach ($f[2] as $l)<a href="{{ $u($l[2]) }}" style="color: #FFFFFF; font-size: 14px">{{ $isEn ? $l[1] : $l[0] }}</a>@endforeach</div>
        @endforeach
      </div>
      <div class="mb" style="flex: 1 1 100%; flex-direction: column">
        @foreach ($cols as $i => $f)
          <div style="border-top: 1px solid rgba(255,255,255,0.14)" data-disclosure><button type="button" aria-expanded="false" aria-controls="foot-col-{{ $i }}" data-disclosure-toggle style="width: 100%; min-height: 52px; display: flex; justify-content: space-between; align-items: center; border: 0; background: transparent; color: #FFFFFF; font-weight: 700; padding: 0">{{ $isEn ? $f[1] : $f[0] }}<span aria-hidden="true" data-disclosure-sign style="font-size: 20px">+</span></button><div id="foot-col-{{ $i }}" data-disclosure-panel hidden class="site-flexcol" style="flex-direction: column; gap: 4px; padding-bottom: 14px">@foreach ($f[2] as $l)<a href="{{ $u($l[2]) }}" style="min-height: 40px; display: flex; align-items: center; color: rgba(255,255,255,0.86)">{{ $isEn ? $l[1] : $l[0] }}</a>@endforeach</div></div>
        @endforeach
      </div>
    </div>
    <nav aria-label="{{ $tx['legalNav'] }}" style="display: flex; flex-wrap: wrap; gap: 6px 18px; padding-top: 18px; border-top: 1px solid rgba(255,255,255,0.14); font-size: 13.5px">
      @foreach ($legal as $l)<a href="{{ $u($l[2]) }}" style="min-height: 32px; display: inline-flex; align-items: center; color: rgba(255,255,255,0.86)">{{ $isEn ? $l[1] : $l[0] }}</a>@endforeach
      <button type="button" data-cookie-settings style="min-height: 32px; border: 0; background: transparent; padding: 0; color: rgba(255,255,255,0.86); font-size: 13.5px; text-decoration: underline">{{ $isEn ? 'Cookie settings' : 'Gérer les cookies' }}</button>
    </nav>
    <div style="display: flex; flex-wrap: wrap; gap: 10px 24px; justify-content: space-between; font-size: 13px; color: rgba(255,255,255,0.72)">
      <span>© {{ date('Y') }} {{ $company }} · {{ $tx['cloud'] }}</span>
      <span style="display: flex; gap: 14px"><a href="{{ $isEn ? $altHref : '#' }}" lang="fr" data-lang-choice="fr" class="site-wa" style="color: #FFFFFF"><img class="site-flag" src="{{ asset('img/flags/fr.svg') }}" alt="" width="20" height="15" style="width: 20px; height: 15px">Français</a><a href="{{ $isEn ? '#' : $altHref }}" lang="en" data-lang-choice="en" class="site-wa" style="color: #FFFFFF"><img class="site-flag" src="{{ asset('img/flags/gb.svg') }}" alt="" width="20" height="15" style="width: 20px; height: 15px">English</a></span>
    </div>
  </div>
</footer>
