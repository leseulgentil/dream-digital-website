<?php

/*
|--------------------------------------------------------------------------
| Dream Digital — Site metadata (global)
|--------------------------------------------------------------------------
|
| Métadonnées globales du site corporate Dream Digital. Source : copy
| validé PO 2026-05-08 (draft 2 page d'attente, réutilisé pour Sprint 1.5
| hero + sections).
|
| Utilisation côté Blade :
|   {{ config('dream-digital.site.tagline.fr') }}
|   {{ config('dream-digital.site.contact.email_sales') }}
|
|--------------------------------------------------------------------------
| NULL VALUE CONVENTION (per paulrberg review MED-5, 2026-05-11)
|--------------------------------------------------------------------------
|
| Certaines clés ci-dessous sont volontairement à `null` (ex.
| `contact.email_support`, `contact.phone`, `contact.whatsapp`, `social.*`,
| `company.legal_name`, `company.address.*`, `meta.og_image`). Elles attendent un input PO.
| En production, la table `company_profiles` geree par `/admin/company-profile`
| surcharge ces valeurs pour les locales FR/EN.
|
| RÈGLE BLADE — TOUJOURS utiliser le null-coalescing (`??`) ou un `@if`
| en garde lors du rendu, pour éviter du markup cassé silencieux.
|
| Exemples :
|   ✅ {{ config('dream-digital.site.contact.email_support') ?? '' }}
|   ✅ @if($url = config('dream-digital.site.social.linkedin'))
|        <a href="{{ $url }}">LinkedIn</a>
|      @endif
|   ❌ <a href="tel:{{ config('dream-digital.site.contact.phone') }}">
|        // produit <a href="tel:"> qui casse le protocole tel:
|
| À retirer cette convention quand toutes les clés `null` auront été
| renseignées et qu'il n'en restera plus dans le fichier.
|
*/

return [
    'tagline' => [
        // Slogan officiel (logo) : identique en français et en anglais.
        'fr' => 'We digitize your business',
        'en' => 'We digitize your business',
    ],

    'sub_headline' => [
        'fr' => 'Dream Digital est l\'opérateur télécom CPaaS et ITSP qui connecte les entreprises modernes à plus de 200 pays. Voix, messagerie, data mobile, SIP trunking — sous une seule plateforme, avec une exigence carrier-grade.',
        'en' => 'Dream Digital is the CPaaS and ITSP telecom operator that connects modern enterprises to 200+ countries. Voice, messaging, mobile data, SIP trunking — on a single platform, with carrier-grade requirements.',
    ],

    'pitch' => [
        'title' => [
            'fr' => 'Une infrastructure télécom globale, des équipes proches de vous',
            'en' => 'Global telecom infrastructure, teams close to you',
        ],
        'paragraphs' => [
            [
                'fr' => 'Depuis nos bureaux opérationnels à Kinshasa, Abidjan et Brazzaville, Dream Digital opère une plateforme de communications unifiées qui sert clients et partenaires sur tous les continents. 60% de notre clientèle et 80% de notre écosystème de partenaires se trouvent en dehors de l\'Afrique — preuve qu\'une expertise ancrée localement peut servir une ambition globale.',
                'en' => 'From our operational offices in Kinshasa, Abidjan and Brazzaville, Dream Digital runs a unified communications platform serving clients and partners across every continent. 60% of our customer base and 80% of our partner ecosystem operate outside Africa — proof that locally-rooted expertise can power a global ambition.',
            ],
            [
                'fr' => 'Notre approche : la fiabilité et la latence d\'un opérateur historique, l\'agilité d\'un acteur tech moderne, et des prix calibrés pour les marchés émergents comme pour les économies matures. Nous travaillons aux côtés de fintechs, opérateurs mobiles, BPO, intégrateurs et éditeurs SaaS qui ont besoin de canaux de communication réellement scalables.',
                'en' => 'Our approach: the reliability and latency of a legacy carrier, the agility of a modern tech vendor, and pricing calibrated for both emerging markets and mature economies. We work alongside fintechs, MNOs, BPOs, integrators and SaaS vendors that need genuinely scalable communication channels.',
            ],
        ],
    ],

    'transition_cta' => [
        'title' => [
            'fr' => 'Notre site complet arrive bientôt',
            'en' => 'Our full site is coming soon',
        ],
        'text' => [
            'fr' => 'Vous lisez actuellement une version courte de notre présentation. Notre nouveau site corporate, avec catalogue produit détaillé, tarifs en ligne, documentation API, portail self-service et préview eSIM, sera mis en ligne dans les prochaines semaines. D\'ici là, nous restons disponibles pour discuter de votre projet de communication. Que vous ayez besoin d\'un proof-of-concept, d\'une étude tarifaire pour une route précise, ou simplement d\'échanger sur vos enjeux télécom — n\'hésitez pas.',
            'en' => 'You are currently reading a short version of our presentation. Our new corporate website, with a detailed product catalogue, live pricing, API documentation, self-service portal and eSIM preview, will go live in the coming weeks. Until then, we remain available to discuss your communications project. Whether you need a proof-of-concept, pricing analysis for a specific route, or simply want to talk through your telecom challenges — get in touch.',
        ],
        'cta_primary' => [
            'fr' => 'Échanger avec notre équipe',
            'en' => 'Talk to our team',
        ],
        'cta_secondary' => [
            'fr' => 'Recevoir une étude tarifaire personnalisée',
            'en' => 'Get a custom quote',
        ],
    ],

    'contact' => [
        'email_sales'   => 'sales@dream-digital.info',
        'email_support' => null,  // a fournir dans /admin/company-profile avant ouverture publique
        'email_security' => 'security@dream-digital.info',
        'email_privacy' => null,
        'phone'         => '+243 903 047 481',  // appels ; surchargeable dans /admin/company-profile
        'whatsapp'      => '+243 903 900 947',  // surchargeable dans /admin/company-profile
        'support_hours' => null,
    ],

    'social' => [
        'linkedin' => null,  // URL a fournir dans /admin/company-profile
        'twitter'  => null,
        'github'   => null,
    ],

    'company' => [
        'name'       => 'Dream Digital',
        'legal_name' => 'DREAM DIGITAL SARLU',
        // Extrait RCCM du 07/06/2018 et attestation d'identification nationale du 11/06/2018.
        'legal_form' => 'SARLU',
        'share_capital' => '810 000 CDF',
        'registration_number' => 'CD/KNG/RCCM/18-B-00794',
        'tax_id' => '01-83-N33616M',
        'address' => [
            'line' => '10-12, Avenue Mutombo Katshi, Gombe',
            'city' => 'Kinshasa',
            'country' => 'RDC',
        ],
        'geo' => [
            'latitude' => null,
            'longitude' => null,
        ],
        'entities' => [],
        'offices'    => [
            'Kinshasa (RDC)',
            'Congo',
            'Côte d’Ivoire',
            'Kenya',
        ],
    ],

    'meta' => [
        'title_default'       => 'Dream Digital — CPaaS / ITSP carrier-grade',
        'description_default' => [
            'fr' => 'We digitize your business. L\'opérateur télécom qui connecte les entreprises modernes à 200+ pays.',
            'en' => 'We digitize your business. The telecom operator connecting modern enterprises to 200+ countries.',
        ],
        'og_image'            => '/img/og/dream-digital-default.png',  // surchargeable dans /admin/company-profile
    ],
];
