# Back-end du nouveau design (proposition C)

Ce document liste ce que le back-end expose aux vues du nouveau design.
Chaque section correspond à une PR brouillon thématique.

## 1. Médiathèque et images remplaçables

### Images du site public

Toute image affichée par une vue publique peut devenir remplaçable depuis
**Admin > Images du site**, sans migration ni configuration :

```blade
@php($hero = \App\Support\SiteImages::class)
<img src="{{ $hero::url('home.hero', '/img/site/home-hero.webp', 'Accueil · visuel principal') }}"
     alt="{{ $hero::alt('home.hero', app()->getLocale(), 'Réseau télécom en Afrique') }}">
```

- 1er argument : clé stable `rubrique.element` (minuscules, chiffres, `.`, `-`, `_`).
  La partie avant le premier point sert de groupe dans l'admin.
- 2e argument : image d'origine (fichier du dépôt), utilisée tant que personne ne la remplace.
- 3e argument : libellé affiché dans l'admin.
- La clé est enregistrée au premier affichage : elle apparaît alors dans l'admin.
- `SiteImages::alt()` renvoie le texte alternatif FR/EN saisi dans l'admin, sinon celui de la médiathèque, sinon la valeur par défaut.

### Pages CMS

- `content_blocks.hero_image_path` / `hero_image_alt` : image du bandeau.
- `meta_image_path` : image de partage / couverture d'article.
- `content_blocks.sections[].image_path` / `image_alt` : image de section (chemin de la médiathèque uniquement).
- Les images insérées dans le texte riche (`body_html`) passent par la médiathèque.

### Admin

| Route | Rôle |
| --- | --- |
| `GET admin.media.index` | Médiathèque (filtre dossier, recherche, téléversement, remplacement) |
| `GET admin.media.library` | JSON paginé pour le sélecteur (`q`, `folder`, `per_page`) |
| `POST admin.media.store` | Téléversement (JSON si `Accept: application/json`) |
| `POST admin.media.replace` | Remplace le fichier en gardant l'id ; met à jour pages, images du site et profils |
| `GET admin.site-images.index` / `PUT update` / `POST reset` | Emplacements d'images du site |

Composant Blade pour tout formulaire admin :

```blade
<x-admin.image-picker name="meta_image_path" :value="$page->meta_image_path" label="Image" folder="blog"
  alt-name="image_alt" :alt-value="$alt" />
```

Formats acceptés : JPG, PNG, WebP, GIF, AVIF, 8 Mo maximum (SVG refusé : risque de script).

## 2. Fournisseurs IA et génération d'articles

**Admin > Fournisseurs IA** (permission `ai_providers.manage`, propriétaire et administrateurs).

- Table `ai_providers` : nom, type (`openai`, `anthropic`, `gemini`, `mistral`, `openai_compatible`), adresse, **clé chiffrée** (cast `encrypted`, APP_KEY), modèles texte et image, bouton « Tester » (liste des modèles, aucun coût).
- Table `ai_usage_settings` : un fournisseur (et un modèle optionnel) par usage : `article_generation`, `image_generation`, `seo_keywords`, `translation`.
- Sans réglage, l'ancienne configuration `.env` (`DD_ARTICLE_GENERATOR_PROVIDER=openai` + `OPENAI_API_KEY`) reste utilisée ; sans rien, génération locale.
- `App\Services\Ai\Gateway\AiGateway::client($usage)` renvoie un `AiClient` (`json()` sortie structurée, `image()`, `ping()`).

Génération d'articles (`POST admin.pages.generate-article`) : titre, description, sections, FAQ, texte alternatif et **`image_prompt`**. L'IA ne propose plus d'URL d'image (fini les liens Unsplash inventés).
Image (`POST admin.pages.generate-image`, `prompt`, `alt`, `format` = `landscape|square|portrait`) : générée par le fournisseur d'images, rangée dans la médiathèque (dossier « IA »), renvoyée au format du sélecteur d'image. Dans l'éditeur, le bouton « Remplacer la page et générer l'image » enchaîne les deux.

## 3. SEO global, redirections et pages légales (PR feat/back-seo)

- **Admin > SEO et redirections** (`admin.seo.index`, permission `seo.manage` : propriétaire, admin, éditeur) :
  audit des pages publiées (description manquante ou trop longue, titre long, mots-clés absents, image sans texte alternatif, noindex)
  et réglages globaux stockés dans `site_settings` via `App\Support\SiteSettings` :
  `seo.title_suffix`, `seo.default_description_fr|en`, `seo.default_og_image`, `seo.google_site_verification`,
  `seo.bing_site_verification`, `seo.robots_extra`, `seo.sitemap_extra`, `seo.sitemap_exclude`.
- **Redirections** (`admin.seo.redirects`) : 301, 302 ou 410, compteur de visites, import et export CSV (`,` ou `;`).
  Refus : accueil, `/admin`, doublon, boucle sur soi-même ou A↔B, cible ni `/…` ni `https://…`.
  Le middleware global `ApplyRedirects` les applique en GET/HEAD hors `/admin` et conserve la query string.
- **sitemap.xml** : ajoute les pages CMS publiées (produit, marketing, légal, sauf noindex ; les pages `help` n’ont pas de route publique),
  les chemins `config('dream-digital.sitemap.paths')` (pour les nouvelles vues du front) et `seo.sitemap_extra` ;
  retire les sources de redirection et `seo.sitemap_exclude`. **robots.txt** : `Disallow: /admin` + lignes validées de `seo.robots_extra`.
- **Pages légales du design** (slugs du design) : `conditions-generales-de-vente`, `politique-utilisation-acceptable`,
  `consentement-messagerie`, `securite`, `cookies`, `suppression-des-donnees`, dans `config/dream-digital/legal-design-pages.php`.
  Décision de Gentil (10/12/2026) : textes de base complets, rédigés avec les données réelles de la société, **publiés** tout de suite
  et adaptés ensuite dans l'admin. `seed_once` : le seeder les crée publiées une seule fois et n'écrase jamais les modifications de l'admin. Les pages historiques gardent leur slug en base (`mentions`, `cgu`, `rgpd`) ;
  `config('dream-digital.legal.public_slugs')` donne leur chemin public (`mentions-legales`, `conditions-utilisation`, `confidentialite`).
  Forme lue par le front : section `legal`, `content_blocks` = `eyebrow`, `lead`, `last_updated`, `sections[{heading, body (HTML)}]`.
- Pour le front : `SiteSettings::get('seo.title_suffix')`, `SiteSettings::get('seo.default_og_image')` et les codes de vérification
  sont à injecter dans le `<head>` du nouveau layout.

## 4. Double authentification et journal d'activité (PR feat/back-security)

- **Double authentification (TOTP, RFC 6238, sans dépendance)** : `App\Support\Totp` (HMAC-SHA1, 30 s, 6 chiffres, ±1 pas, rejeu refusé via `users.two_factor_last_step`).
  Secret et 8 codes de secours chiffrés en base (`encrypted`, `encrypted:array`).
  - Écran **Admin > Sécurité du compte** (`admin.security.two-factor.show`), ouvert à tout utilisateur : activation (mot de passe exigé, refusée si la 2FA est déjà active), clé à saisir + lien `otpauth://`,
    confirmation par code, codes de secours affichés une seule fois, régénération et désactivation (mot de passe **et** code TOTP ou code de secours exigés ; la désactivation invalide le jeton « Se souvenir de moi »).
  - Connexion : si la 2FA est active, `login` redirige vers `two-factor.challenge` (code ou code de secours, 10 min, 10 essais/min par IP et 5 codes faux par compte sur 15 min, après quoi la demande est oubliée).
    Anti-rejeu atomique : `two_factor_last_step` est mis à jour par un UPDATE conditionnel (`User::claimTwoFactorStep`).
  - Utilisateurs : `admin.users.reset-two-factor` pour un collègue qui a perdu son téléphone (invalide aussi son jeton « Se souvenir de moi »).
  - Pas de QR code : il faudrait une bibliothèque (ex. `qrcode` côté navigateur). La saisie de la clé fonctionne avec toutes les applications.
- **Journal d'activité** (`activity_logs`, écran `admin.activity-log.index`, permission `activity_log.view` : propriétaire, admin) :
  connexions, échecs, déconnexions, événements de sécurité, et créations/modifications/suppressions faites par un utilisateur connecté
  (trait `App\Models\Concerns\LogsActivity` sur Page, Redirect, MediaAsset, SiteImage, AiProvider, SiteSetting, User, RoleProfile,
  NavigationItem, CompanyProfile, ServiceStatus, ServiceIncident, ServicePrice). Seuls les **noms** des champs modifiés sont gardés.
  Conservation : `DD_ACTIVITY_LOG_RETENTION_DAYS` (365 j), purge quotidienne planifiée (`model:prune` sur `ActivityLog`, `routes/console.php`).
  Échec de connexion : l'identifiant saisi n'est gardé que s'il est un e-mail valide.

## 5. Boîte de réception des demandes (PR feat/back-inbox)

- **Admin > Boîte de réception** (`admin.inbox.index`) : formulaires (`contact_leads`) et suppressions des données (`data_deletion_requests`) dans une seule liste
  (`App\Services\Inbox\Inbox`, requête UNION). Filtres : type, état (à traiter / traitées / toutes), responsable (moi / personne), recherche.
  Chacun ne voit que ce que ses permissions autorisent (`contact_leads.view`, `data_deletion.manage`).
- Attribution d'un responsable depuis la liste (`admin.inbox.assign`, liste affichée seulement si l'on peut gérer ce type ; responsable actif et autorisé à voir ce type) ; nouvelle colonne `data_deletion_requests.assigned_to`, aussi sur la fiche suppression.
- Export CSV filtré (`admin.inbox.export`, `;`, BOM Excel, formules neutralisées).
- **Alertes e-mail** à chaque nouvelle demande (événement `created` des modèles, envoi après la réponse) : destinataires et interrupteur dans l'écran
  (`inbox.alert_emails`, `inbox.alert_enabled`), défaut `DD_INBOX_ALERT_EMAILS`. Le mail ne contient aucune saisie du visiteur (ni message, ni nom, ni entreprise), seulement le type de demande et un lien vers la fiche. Pas d'alerte pour le spam.
  Il faut un `MAIL_MAILER` réel en production (aujourd'hui `log`).
- Pour le front (tableau de bord admin) : `app(Inbox::class)->counts($user)` (défaut : utilisateur connecté) donne, limités à ce que l'utilisateur peut voir (0 sinon), `new_leads`, `open_leads`, `unassigned`, `open_deletions`, `overdue_deletions`.

## 6. Chat Dialo à la place de l'assistant IA local (PR feat/back-dialo)

- **Admin > Chat du site** (`admin.site-chat.edit`, permission `site_chat.manage` : propriétaire et admin, car le réglage injecte un script sur tout le site) :
  choix Dialo / aucun, adresse du script (`https://` obligatoire), clé du site (`data-site`), hôtes CSP par directive (`https://` ou `wss://`, sans chemin).
  Stocké dans `site_settings` (`chat.provider`, `chat.dialo.script_url`, `chat.dialo.site_key`, `chat.dialo.csp.*`) ; ces valeurs priment sur le `.env`.
- `App\Support\SiteChat` lit l'admin puis le `.env` ; `SecurityHeaders` ajoute les hôtes CSP seulement quand le chat est actif.
- **Assistant IA local (RAG) retiré** : contrôleurs, modèles, services (retriever, embeddings, import web eSIM Zone), widget JS/CSS, écrans « Assistant IA » et « Base IA »,
  commandes `dd:ai-embed-knowledge` et `dd:sync-ai-web-sources`, seeders et variables `.env` associées.
  **Les tables `ai_chat_*` et `ai_knowledge_*` sont conservées** (aucune donnée supprimée). Les permissions `ai_chat.*` et `ai_knowledge.*` sont retirées des profils.

## 7. Pages du nouveau site éditables dans l'admin (PR feat/back-site-pages, sur feat/front-design-c)

- **Admin > Pages du site** (`admin.site-pages.index`, lecture `pages.view`, édition `pages.manage`) : toutes les pages de `SiteRoutes::PAGES` (+ accueil `/`),
  avec leur état en FR et en EN : maquette, brouillon, publiée, « français affiché » (pas encore de traduction).
- **Éditeur** (`admin.site-pages.edit`, `?path=/services/sms`) : arbre généré depuis le JSON de la page (`resources/site/content/{langue}/…json`) :
  textes, liens, images (bouton Médiathèque), listes (ajouter, retirer, réordonner). Enregistré dans `pages` (section `site`, slug = chemin canonique, langue),
  que `SiteContent` lit en priorité. Brouillon ou publication, historique avec restauration, bouton « Revenir au contenu de la maquette » (la fiche est vidée, l'historique gardé).
  Le brouillon d'une page déjà publiée est rangé dans `content_blocks._draft` (ignoré par `SiteContent`) : la version en ligne reste affichée ; « Publier » l'applique et le supprime (idem pour une restauration).
  Les pages légales soumises à validation (`SiteContent::isGatedLegal`) n'y figurent pas : elles se gèrent dans Admin > Pages (section legal).
- Contrôles (`App\Services\Site\SiteContentEditor::sanitize`) : même forme que la maquette (types, pas de champ inventé ni manquant), 400 Ko max, liens `javascript:`/`data:` refusés,
  couleurs (`color`, `c`, `accent`, indice 4 des cartes) au format `#rrggbb` (et `SiteView::color` retombe sur la couleur d'accent à l'affichage).
  Le gabarit (`_meta.template`) reste celui de la maquette ; la fiche SEO remplit `_meta` (seo_title, description, keywords, image, noindex).
- **Menu principal** : page `/_menu` (français), `content_blocks.menu` = forme de `resources/site/menu.json`, lue par `SiteMenu` ; demande aussi `navigation.manage`.
- **Accueil** : éditable dès que le fil front aura déplacé ses textes dans `resources/site/content/{fr,en}/index.json` (en cours).

## 8. Corrections après la mise en ligne (fix/post-launch-corrections, 11/12/2026)

- **Largeur du site** : Admin > Apparence du site (`admin.site-appearance.*`, permission `navigation.manage`), réglage `site.layout_width` (`boxed` par défaut, ou `full`).
  Le layout pose `body.site--boxed` / `body.site--full` ; les gabarits utilisent `max-width: var(--dd-max, 1440px)` (et `--dd-max-inner` pour le méga-menu).
- **Logos** : marque officielle `public/img/brand/logo-dd-icon.svg` dans l'en-tête, le pied de page, l'accueil et l'admin (plus de pastille « DD »). Slogan `config('dream-digital.site.tagline')` = « We digitize your business ».
- **WhatsApp** : `public/img/brand/whatsapp.svg` (logo officiel, Simple Icons CC0) ; l'icône `wa` de `icons.json` est le même tracé, rendu plein et vert par `site.css` (`path[d^="M17.472 14.382"]`).
- **Langue** : sélecteur à drapeaux (`site/partials/lang-switch.blade.php`, drapeaux `public/img/flags`, flag-icons MIT). Le choix est gardé un an dans le cookie non chiffré `dd_locale`.
  `GeoDetectController` (« / ») : cookie, puis `Accept-Language`, puis pays IP donné par le proxy/CDN (`CF-IPCountry`, `CloudFront-Viewer-Country`, `X-Country-Code`, `GEOIP_COUNTRY_CODE`), sinon français.
  Sans Cloudflare ni module GeoIP devant le site, l'étape IP ne s'applique pas.
- **Identité et contacts** : RCCM CD/KNG/RCCM/18-B-00794, Id. nat. 01-83-N33616M, SARLU au capital de 810 000 CDF, siège 10-12, Avenue Mutombo Katshi, Gombe, Kinshasa,
  appels +243 903 047 481, WhatsApp +243 903 900 947. Valeurs par défaut dans `config/dream-digital/site.php` ; la fiche RDC de « Coordonnées par pays » les remplace si elle est remplie
  (un champ vide n'efface plus la valeur). Migration `2026_12_11_000001` : remplit seulement les champs vides de la fiche RDC, ajoute le Kenya, et remplace les anciens textes
  « à valider » des pages publiées (sections `legal` et `site`) sans toucher un texte réécrit dans l'admin.
- **Bureaux** : drapeaux partout (méga-menu, page Contact, pied de page) ; l'adresse, la ville, le téléphone et la carte ne s'affichent que pour un bureau dont l'adresse est remplie dans l'admin (aujourd'hui la RDC).
