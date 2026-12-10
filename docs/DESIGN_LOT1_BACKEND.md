# Lot 1 back-end pour le nouveau design (Proposition C)

Ajouts qui donnent un correspondant back-end aux fonctionnalités du nouveau design
qui n'en avaient pas. Aucun service externe n'est branché (pas d'e-mail, pas de CRM).

## Formulaires typés

`POST /{locale}/forms/{form}` avec `form` parmi `commercial`, `support`, `interconnexion`, `tarif`.

- Définition des champs, règles et options : `config/dream-digital/forms.php`.
- Champs communs rangés dans les colonnes de `contact_leads` ; champs propres au formulaire
  dans `contact_leads.details` (JSON). `consent` (case cochée) est obligatoire, `website` est le pot de miel.
- Réponse JSON (`201 {ok, message}`) si la requête attend du JSON, sinon redirection vers la page d'origine
  avec `session('status')`.
- Valeurs attendues par les maquettes à aligner pendant l'intégration : services `voice` (et non `voix`),
  pays `cd|cg|ci|ke|other`, volumes `unknown|lt_10k|10k_100k|gt_100k`, urgence `normal|high|outage`,
  protocole `smpp|sip|smpp_sip`, trafic `sms_a2p|voice|did`, profil `enterprise|operator|reseller`.

## Suppression des données

`POST /{locale}/data-deletion` : `full_name`, `email`, `phone`, `scopes[]`
(`account|whatsapp|sms|contact_requests|all`), `message`, `consent`.
Crée une demande avec une référence `DD-AAAAMMJJ-XXXXXX` et une date limite
(`DD_DATA_DELETION_DUE_DAYS`, 30 jours par défaut, à valider par le juridique).
Admin : `/admin/data-deletion` (permission `data_deletion.manage`).

## Statut des services

`GET /api/status?locale=fr|en` : état global, services visibles, incidents publiés
ouverts ou résolus depuis moins de 30 jours. Admin : `/admin/service-status`
(permission `service_status.manage`). `ServiceStatusSeeder` crée les 7 services de la maquette,
**masqués** : l'équipe les rend visibles après vérification.

## Demandes (leads)

Fiche détaillée `/admin/contact-leads/{id}` : statut (Nouveau, Qualifié, En cours, Fermé, Spam),
assignation et notes internes (permission `contact_leads.manage`).

## Permissions ajoutées

`contact_leads.manage` (propriétaire, administrateur, rédacteur), `data_deletion.manage` et
`service_status.manage` (propriétaire, administrateur). La migration
`2026_12_10_000014` les ajoute aux profils de rôles déjà enregistrés.
