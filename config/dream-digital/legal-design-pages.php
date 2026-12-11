<?php

/*
|--------------------------------------------------------------------------
| Dream Digital -- Pages légales du nouveau design (textes de base)
|--------------------------------------------------------------------------
|
| Six pages demandées par le design et par Meta (WhatsApp Business,
| applications Facebook). Textes de base rédigés à partir des données réelles
| de la société (siège à Kinshasa, bureaux d'Abidjan et de Brazzaville,
| hébergement OVH, adresses e-mail officielles). Décision de Gentil du
| 10/12/2026 : publiées tout de suite, adaptées ensuite dans l'admin.
|
| « seed_once » : le seeder les crée publiées une seule fois et ne les
| écrase jamais ensuite (les modifications faites dans l'admin sont gardées).
|
| Chargé par config/dream-digital/legal.php.
|
*/

$section = static fn (string $headingFr, string $headingEn, string $bodyFr, string $bodyEn): array => [
    'heading' => ['fr' => $headingFr, 'en' => $headingEn],
    'body' => ['fr' => $bodyFr, 'en' => $bodyEn],
];

$updated = '2026-12-10';

return [

    'conditions-generales-de-vente' => [
        'slug' => 'conditions-generales-de-vente',
        'seed_once' => true,
        'title' => ['fr' => 'Conditions générales de vente', 'en' => 'Terms of sale'],
        'eyebrow' => ['fr' => 'Information légale', 'en' => 'Legal information'],
        'lead' => [
            'fr' => 'Les présentes conditions générales de vente (CGV) s’appliquent aux services de communication fournis par Dream Digital à ses clients professionnels : SMS A2P, voix, numéros DID, SIP trunking, WhatsApp Business, plateforme Dialo et eSIM Zone.',
            'en' => 'These terms of sale apply to the communication services provided by Dream Digital to its business customers: A2P SMS, voice, DID numbers, SIP trunking, WhatsApp Business, the Dialo platform and eSIM Zone.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('1. Parties et champ d’application', '1. Parties and scope',
                "Les services sont fournis par DREAM DIGITAL SARLU (ci-après « Dream Digital »), RCCM CD/KNG/RCCM/18-B-00794, Id. nat. 01-83-N33616M, dont le siège est au 10-12, Avenue Mutombo Katshi, Gombe, Kinshasa, République démocratique du Congo, avec des équipes au Congo, en Côte d’Ivoire et au Kenya.\n\nLes présentes CGV s’appliquent à toute commande passée par un client professionnel (entreprise, administration, association, revendeur). Les services ne sont pas destinés aux consommateurs. Les conditions particulières, le bon de commande ou le contrat signé avec le client priment sur les présentes CGV en cas de contradiction.",
                "Services are provided by DREAM DIGITAL SARLU (\"Dream Digital\"), company reg. (RCCM) CD/KNG/RCCM/18-B-00794, Nat. ID 01-83-N33616M, headquartered at 10-12, Avenue Mutombo Katshi, Gombe, Kinshasa, Democratic Republic of the Congo, with teams in Congo, Côte d’Ivoire and Kenya.\n\nThese terms apply to any order placed by a business customer (company, public body, association, reseller). The services are not intended for consumers. Special terms, the order form or the contract signed with the customer prevail over these terms in case of conflict."),
            $section('2. Commande et ouverture du compte', '2. Ordering and account opening',
                "Toute commande passe par l’équipe commerciale (sales@dream-digital.info) ou par un bon de commande signé. Avant l’activation, Dream Digital vérifie l’identité du client et la conformité de son usage (connaissance client, identifiants d’expéditeur SMS, modèles WhatsApp, documents exigés par les opérateurs et les régulateurs).\n\nDream Digital peut refuser ou suspendre une ouverture de compte en cas de documents incomplets, d’usage contraire à la politique d’utilisation acceptable ou de refus d’un opérateur partenaire.",
                "Orders are placed through the sales team (sales@dream-digital.info) or by a signed order form. Before activation, Dream Digital verifies the customer’s identity and the compliance of its use case (know-your-customer checks, SMS sender IDs, WhatsApp templates, documents required by carriers and regulators).\n\nDream Digital may refuse or suspend an account opening if documents are incomplete, if the use case breaches the acceptable use policy, or if a partner carrier refuses it."),
            $section('3. Prix et facturation', '3. Prices and invoicing',
                "Les prix sont ceux de la proposition commerciale ou de la grille tarifaire en vigueur à la date de la commande, hors taxes. Les tarifs publiés sur le site sont indicatifs.\n\nSelon le service, la facturation se fait à l’usage (par message, par minute, par numéro) sur la base des relevés de la plateforme Dream Digital, sous forme d’abonnement, ou par crédit prépayé. Les prix des destinations internationales peuvent évoluer avec les tarifs des opérateurs ; Dream Digital en informe le client au moins 7 jours avant leur application, sauf hausse imposée par un opérateur avec un délai plus court.",
                "Prices are those of the commercial proposal or of the price list in force on the order date, excluding taxes. Prices published on the website are indicative.\n\nDepending on the service, invoicing is usage-based (per message, per minute, per number) using Dream Digital platform records, subscription-based, or by prepaid credit. International destination prices may change with carrier rates; Dream Digital notifies the customer at least 7 days before they apply, unless a carrier imposes a shorter notice."),
            $section('4. Paiement', '4. Payment',
                "Les factures sont payables à 30 jours à compter de leur date d’émission, sauf conditions particulières. Le crédit prépayé est consommé au fil de l’usage et n’est pas remboursable, sauf résiliation imputable à Dream Digital.\n\nEn cas de retard de paiement, Dream Digital peut, après une relance restée sans effet pendant 8 jours, suspendre les services jusqu’au paiement complet, sans préjudice des intérêts de retard prévus par la loi applicable.",
                "Invoices are payable within 30 days of their issue date, unless otherwise agreed. Prepaid credit is consumed as the services are used and is not refundable, except in case of termination attributable to Dream Digital.\n\nIn case of late payment, Dream Digital may, after a reminder left unanswered for 8 days, suspend the services until full payment, without prejudice to late-payment interest under applicable law."),
            $section('5. Qualité de service', '5. Service quality',
                "Dream Digital met en œuvre les moyens raisonnables pour assurer la disponibilité et la qualité des services, notamment par la redondance de ses routes et la supervision de son réseau. Les engagements chiffrés de disponibilité (SLA) figurent, le cas échéant, dans le contrat du client.\n\nL’acheminement final des messages et des appels dépend aussi des opérateurs tiers et des terminaux des destinataires. Dream Digital ne garantit pas la remise d’un message à un destinataire donné, mais fournit les accusés de réception transmis par les opérateurs. L’état des services est publié sur la page Statut du site.",
                "Dream Digital uses reasonable means to ensure the availability and quality of the services, in particular through route redundancy and network monitoring. Quantified availability commitments (SLA), where applicable, are set out in the customer’s contract.\n\nFinal delivery of messages and calls also depends on third-party carriers and recipients’ devices. Dream Digital does not guarantee delivery to a given recipient, but provides the delivery receipts returned by carriers. Service status is published on the website’s Status page."),
            $section('6. Obligations du client', '6. Customer obligations',
                "Le client utilise les services conformément à la politique d’utilisation acceptable et à la politique de consentement à la messagerie. Il est seul responsable du contenu qu’il envoie, des listes de destinataires qu’il utilise et de la preuve du consentement de ces destinataires.\n\nIl protège ses identifiants et ses clés API, et signale sans délai toute utilisation non autorisée à security@dream-digital.info. Le trafic généré avec ses identifiants lui est facturé.",
                "The customer uses the services in accordance with the acceptable use policy and the messaging consent policy. The customer alone is responsible for the content it sends, the recipient lists it uses and proof of those recipients’ consent.\n\nThe customer protects its credentials and API keys and reports any unauthorised use without delay to security@dream-digital.info. Traffic generated with its credentials is invoiced to the customer."),
            $section('7. Suspension et résiliation', '7. Suspension and termination',
                "Dream Digital peut suspendre tout ou partie des services, sans préavis, en cas de fraude suspectée, de trafic artificiel, de spam, de demande d’une autorité ou d’un opérateur, ou de risque pour la sécurité du réseau. Le client en est informé dans les meilleurs délais.\n\nChaque partie peut résilier le contrat en cas de manquement grave de l’autre partie non corrigé 30 jours après une mise en demeure. Les contrats à durée indéterminée peuvent être résiliés par écrit avec un préavis de 30 jours. Les sommes dues pour les services consommés restent exigibles.",
                "Dream Digital may suspend all or part of the services without notice in case of suspected fraud, artificial traffic, spam, a request from an authority or a carrier, or a risk to network security. The customer is informed as soon as possible.\n\nEither party may terminate the contract for a material breach by the other party not remedied 30 days after formal notice. Open-ended contracts may be terminated in writing with 30 days’ notice. Amounts due for services already used remain payable."),
            $section('8. Responsabilité', '8. Liability',
                "La responsabilité de Dream Digital est limitée aux dommages directs prouvés, et plafonnée au montant payé par le client pour le service concerné au cours des 3 mois précédant le fait générateur. Dream Digital n’est pas responsable des dommages indirects (perte de chiffre d’affaires, de clientèle ou de données), ni des défaillances des opérateurs tiers, des réseaux publics ou des cas de force majeure (catastrophe naturelle, coupure électrique générale, décision d’une autorité, conflit).",
                "Dream Digital’s liability is limited to proven direct damages and capped at the amount paid by the customer for the service concerned during the 3 months preceding the event. Dream Digital is not liable for indirect damages (loss of revenue, customers or data), for failures of third-party carriers or public networks, or for force majeure (natural disaster, general power outage, decision of an authority, conflict)."),
            $section('9. Données personnelles et confidentialité', '9. Personal data and confidentiality',
                "Pour les données de ses destinataires, le client agit en tant que responsable du traitement et Dream Digital en tant que sous-traitant, dans les conditions décrites dans la politique de confidentialité. Chaque partie garde confidentielles les informations non publiques reçues de l’autre partie pendant la durée du contrat et 3 ans après.",
                "For its recipients’ data, the customer acts as controller and Dream Digital as processor, under the conditions described in the privacy policy. Each party keeps confidential the non-public information received from the other party during the contract and for 3 years after it ends."),
            $section('10. Droit applicable et litiges', '10. Governing law and disputes',
                "Les présentes CGV sont régies par le droit de la République démocratique du Congo, sous réserve des règles impératives du pays du client et des actes uniformes de l’OHADA. Les parties cherchent d’abord une solution amiable. À défaut, le litige est porté devant les juridictions compétentes de Kinshasa.\n\nContact : sales@dream-digital.info.",
                "These terms are governed by the laws of the Democratic Republic of the Congo, subject to mandatory rules of the customer’s country and to OHADA uniform acts. The parties first seek an amicable settlement. Failing that, the dispute is brought before the competent courts of Kinshasa.\n\nContact: sales@dream-digital.info."),
        ],
    ],

    'politique-utilisation-acceptable' => [
        'slug' => 'politique-utilisation-acceptable',
        'seed_once' => true,
        'title' => ['fr' => 'Politique d’utilisation acceptable', 'en' => 'Acceptable use policy'],
        'eyebrow' => ['fr' => 'Information légale', 'en' => 'Legal information'],
        'lead' => [
            'fr' => 'Cette politique fixe ce que nos clients peuvent et ne peuvent pas faire avec les services Dream Digital. Elle protège les destinataires, nos opérateurs partenaires et la réputation des numéros et des expéditeurs de tous nos clients.',
            'en' => 'This policy sets out what our customers may and may not do with Dream Digital services. It protects recipients, our partner carriers and the reputation of the numbers and sender IDs of all our customers.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('Usages interdits', 'Prohibited uses',
                "Il est interdit d’utiliser les services pour :\n- envoyer des messages non sollicités (spam) ou à des personnes qui n’ont pas donné leur accord ;\n- l’hameçonnage, l’usurpation d’identité d’une marque, d’une banque ou d’une administration, ou l’usurpation de numéro d’appelant ;\n- la fraude, notamment la génération artificielle de trafic (SMS pumping, fraude aux revenus partagés, wangiri) ;\n- diffuser des contenus illégaux, haineux, violents, pornographiques ou portant atteinte aux droits d’autrui ;\n- promouvoir des jeux d’argent, des produits ou services réglementés sans les autorisations requises dans le pays de destination ;\n- contourner les filtres des opérateurs, faire tourner des expéditeurs ou des numéros pour échapper aux blocages ;\n- revendre les services sans accord écrit de Dream Digital.",
                "The services may not be used to:\n- send unsolicited messages (spam) or messages to people who have not given their consent;\n- carry out phishing, impersonate a brand, bank or public authority, or spoof caller IDs;\n- commit fraud, including artificially generated traffic (SMS pumping, revenue share fraud, wangiri);\n- distribute illegal, hateful, violent or pornographic content, or content infringing third-party rights;\n- promote gambling or regulated products or services without the authorisations required in the destination country;\n- bypass carrier filters, or rotate sender IDs or numbers to evade blocking;\n- resell the services without Dream Digital’s written consent."),
            $section('Règles d’envoi', 'Sending rules',
                "- Identifier clairement l’expéditeur dans chaque message.\n- Envoyer les messages commerciaux aux heures raisonnables du pays du destinataire.\n- Offrir un moyen simple de se désinscrire (par exemple « STOP ») et le respecter immédiatement.\n- Utiliser des identifiants d’expéditeur et des modèles WhatsApp enregistrés et approuvés.\n- Respecter les règles propres à chaque pays et à chaque opérateur, ainsi que les règles de Meta pour WhatsApp Business.",
                "- Clearly identify the sender in every message.\n- Send commercial messages at reasonable hours in the recipient’s country.\n- Provide a simple way to opt out (for example \"STOP\") and honour it immediately.\n- Use registered and approved sender IDs and WhatsApp templates.\n- Comply with the rules of each country and carrier, and with Meta’s policies for WhatsApp Business."),
            $section('Sécurité du compte', 'Account security',
                "Le client protège ses clés API et ses accès, limite les adresses IP autorisées lorsque c’est possible et signale toute compromission à security@dream-digital.info. Il ne tente pas de tester, scanner ou contourner la sécurité de la plateforme sans accord écrit préalable.",
                "The customer protects its API keys and access credentials, restricts allowed IP addresses where possible and reports any compromise to security@dream-digital.info. It does not attempt to test, scan or bypass platform security without prior written consent."),
            $section('Contrôles et mesures', 'Monitoring and enforcement',
                "Dream Digital surveille le trafic de façon automatisée pour détecter la fraude et les abus, sans lire le contenu des messages au-delà de ce qui est nécessaire à ce contrôle. En cas de manquement, Dream Digital peut bloquer un message, un expéditeur ou une destination, suspendre le compte, facturer les coûts subis (pénalités d’opérateurs, trafic frauduleux) et résilier le contrat. Les infractions graves peuvent être signalées aux autorités.",
                "Dream Digital monitors traffic automatically to detect fraud and abuse, without reading message content beyond what is necessary for this purpose. In case of breach, Dream Digital may block a message, sender ID or destination, suspend the account, charge the costs incurred (carrier penalties, fraudulent traffic) and terminate the contract. Serious offences may be reported to the authorities."),
            $section('Signaler un abus', 'Reporting abuse',
                "Vous avez reçu un message indésirable envoyé par l’un de nos clients ? Écrivez à security@dream-digital.info en indiquant le numéro de l’expéditeur, la date et le contenu du message. Nous traitons chaque signalement.",
                "Have you received an unwanted message sent by one of our customers? Write to security@dream-digital.info with the sender, the date and the content of the message. We handle every report."),
        ],
    ],

    'consentement-messagerie' => [
        'slug' => 'consentement-messagerie',
        'seed_once' => true,
        'title' => ['fr' => 'Politique de consentement à la messagerie', 'en' => 'Messaging consent policy'],
        'eyebrow' => ['fr' => 'SMS et WhatsApp', 'en' => 'SMS and WhatsApp'],
        'lead' => [
            'fr' => 'Avant d’envoyer un SMS, un message WhatsApp ou un appel automatisé avec Dream Digital, nos clients doivent avoir obtenu l’accord de chaque destinataire. Cette page explique ce que nous exigeons et comment un destinataire peut se désinscrire.',
            'en' => 'Before sending an SMS, a WhatsApp message or an automated call with Dream Digital, our customers must have obtained each recipient’s consent. This page explains what we require and how a recipient can opt out.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('Un accord préalable et clair', 'Prior and clear consent',
                "Le destinataire doit avoir accepté de recevoir des messages de l’entreprise qui les envoie, pour le canal concerné (SMS, WhatsApp, voix) et pour le type de messages concerné (transactionnels ou marketing). L’accord est donné par une action positive : case cochée, envoi d’un mot-clé, clic sur un bouton WhatsApp, demande écrite. Une case pré-cochée ou un numéro acheté ou récupéré sur internet ne valent pas accord.",
                "The recipient must have agreed to receive messages from the business sending them, for the channel concerned (SMS, WhatsApp, voice) and the type of messages concerned (transactional or marketing). Consent is given through a positive action: ticking a box, texting a keyword, tapping a WhatsApp button, a written request. A pre-ticked box or a number bought or scraped from the internet is not consent."),
            $section('Ce que le destinataire doit savoir', 'What the recipient must be told',
                "Au moment où il donne son accord, le destinataire est informé du nom de l’entreprise, du type et de la fréquence des messages, de la façon de se désinscrire et du lien vers la politique de confidentialité de l’entreprise.",
                "When giving consent, the recipient is told the business name, the type and frequency of messages, how to opt out and where to find the business’s privacy policy."),
            $section('Messages transactionnels et marketing', 'Transactional and marketing messages',
                "Les messages transactionnels (codes de vérification, confirmations, alertes de compte) répondent à une action du destinataire et ne doivent pas contenir de publicité. Les messages marketing exigent un accord spécifique, distinct de l’acceptation des conditions d’un service.",
                "Transactional messages (verification codes, confirmations, account alerts) respond to an action by the recipient and must not contain advertising. Marketing messages require specific consent, separate from accepting a service’s terms."),
            $section('WhatsApp Business', 'WhatsApp Business',
                "Pour WhatsApp, nos clients respectent en plus les règles de Meta (WhatsApp Business Messaging Policy et WhatsApp Commerce Policy) : accord explicite pour être contacté sur WhatsApp, modèles de messages approuvés en dehors de la fenêtre de 24 heures suivant le dernier message du client, et arrêt immédiat des envois à toute personne qui le demande ou qui bloque l’entreprise.",
                "For WhatsApp, our customers also follow Meta’s rules (WhatsApp Business Messaging Policy and WhatsApp Commerce Policy): explicit consent to be contacted on WhatsApp, approved message templates outside the 24-hour window following the customer’s last message, and immediate stop of messages to anyone who asks or blocks the business."),
            $section('Se désinscrire', 'Opting out',
                "Chaque message marketing indique comment se désinscrire. Répondre « STOP » (ou « ARRET ») à un SMS, ou demander l’arrêt dans une conversation WhatsApp, suffit. La désinscription est appliquée immédiatement et confirmée par un dernier message sans contenu commercial.\n\nSi des messages continuent malgré votre demande, écrivez à security@dream-digital.info avec le numéro de l’expéditeur : nous intervenons auprès de notre client.",
                "Every marketing message explains how to opt out. Replying \"STOP\" to an SMS, or asking to stop in a WhatsApp conversation, is enough. The opt-out is applied immediately and confirmed by one final message with no commercial content.\n\nIf messages continue despite your request, write to security@dream-digital.info with the sender’s number: we will take it up with our customer."),
            $section('Preuve et conservation', 'Proof and retention',
                "Le client conserve la preuve de chaque accord (date, canal, texte présenté, identifiant du destinataire) pendant toute la durée des envois et au moins 12 mois après, et la fournit à Dream Digital, à un opérateur ou à Meta sur demande. Sans preuve, Dream Digital peut suspendre les envois concernés.",
                "The customer keeps proof of each consent (date, channel, wording shown, recipient identifier) for as long as it sends messages and for at least 12 months afterwards, and provides it to Dream Digital, a carrier or Meta on request. Without proof, Dream Digital may suspend the messages concerned."),
        ],
    ],

    'securite' => [
        'slug' => 'securite',
        'seed_once' => true,
        'title' => ['fr' => 'Sécurité', 'en' => 'Security'],
        'eyebrow' => ['fr' => 'Confiance', 'en' => 'Trust'],
        'lead' => [
            'fr' => 'Opérateur de communications, Dream Digital transporte chaque jour des codes de vérification, des alertes et des conversations. Voici comment nous protégeons la plateforme, les données de nos clients et celles de leurs destinataires.',
            'en' => 'As a communications operator, Dream Digital carries verification codes, alerts and conversations every day. Here is how we protect the platform, our customers’ data and their recipients’ data.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('Infrastructure et chiffrement', 'Infrastructure and encryption',
                "Le site et les outils d’administration sont hébergés chez OVHcloud en France. Les échanges avec le site, l’espace client et les API passent par des connexions chiffrées (HTTPS/TLS). Les secrets sensibles, comme les clés d’API de nos fournisseurs, sont chiffrés en base de données. La base de données fait l’objet de sauvegardes.",
                "The website and administration tools are hosted by OVHcloud in France. Traffic to the website, the customer area and the APIs uses encrypted connections (HTTPS/TLS). Sensitive secrets, such as our providers’ API keys, are encrypted in the database. The database is backed up."),
            $section('Contrôle des accès', 'Access control',
                "Les accès internes suivent le principe du moindre privilège : chaque rôle n’a que les permissions nécessaires. L’administration est protégée par mot de passe, avec une double authentification disponible pour chaque compte, et chaque connexion, échec de connexion et modification importante est inscrit dans un journal d’activité conservé 12 mois.",
                "Internal access follows the principle of least privilege: each role only has the permissions it needs. Administration is protected by password, with two-factor authentication available for every account, and every login, failed login and significant change is recorded in an activity log kept for 12 months."),
            $section('Protection contre la fraude', 'Fraud protection',
                "Le trafic est surveillé en continu pour repérer la fraude télécom (SMS pumping, fraude aux revenus partagés, pics anormaux vers certaines destinations). Des limites de débit, des listes de destinations autorisées et des blocages automatiques protègent nos clients contre la consommation frauduleuse de leur crédit.",
                "Traffic is monitored continuously to detect telecom fraud (SMS pumping, revenue share fraud, abnormal spikes to certain destinations). Rate limits, allowed destination lists and automatic blocking protect our customers from fraudulent use of their credit."),
            $section('Données des destinataires', 'Recipients’ data',
                "Les numéros et contenus des messages sont utilisés uniquement pour acheminer les communications, produire les accusés de réception et la facturation, et lutter contre la fraude. Ils ne sont jamais vendus ni utilisés à des fins publicitaires. Les durées de conservation sont détaillées dans la politique de confidentialité.",
                "Numbers and message contents are only used to route communications, produce delivery receipts and invoicing, and fight fraud. They are never sold or used for advertising. Retention periods are detailed in the privacy policy."),
            $section('Disponibilité', 'Availability',
                "Nous travaillons avec plusieurs opérateurs afin de pouvoir basculer le trafic en cas d’incident. L’état des services et l’historique des incidents sont publiés en temps réel sur la page Statut du site.",
                "We work with several carriers so traffic can be switched over during an incident. Service status and incident history are published in real time on the website’s Status page."),
            $section('Signaler une vulnérabilité', 'Reporting a vulnerability',
                "Vous pensez avoir trouvé une faille ? Écrivez à security@dream-digital.info avec une description et les étapes pour la reproduire. Nous accusons réception sous 3 jours ouvrés et vous tenons informé de la correction. Merci de ne pas accéder aux données d’autrui, de ne pas perturber les services et de nous laisser le temps de corriger avant toute publication. Notre fichier security.txt est disponible à l’adresse /.well-known/security.txt.",
                "Think you have found a vulnerability? Write to security@dream-digital.info with a description and steps to reproduce it. We acknowledge receipt within 3 business days and keep you informed of the fix. Please do not access other people’s data, do not disrupt the services, and give us time to fix the issue before any disclosure. Our security.txt file is available at /.well-known/security.txt."),
        ],
    ],

    'cookies' => [
        'slug' => 'cookies',
        'seed_once' => true,
        'title' => ['fr' => 'Politique de cookies', 'en' => 'Cookie policy'],
        'eyebrow' => ['fr' => 'Vie privée', 'en' => 'Privacy'],
        'lead' => [
            'fr' => 'Le site dream-digital.info utilise un nombre limité de cookies et de stockages locaux, principalement nécessaires à son fonctionnement. Aucun cookie publicitaire n’est déposé.',
            'en' => 'The dream-digital.info website uses a limited number of cookies and local storage items, mostly required for it to work. No advertising cookies are set.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('Qu’est-ce qu’un cookie ?', 'What is a cookie?',
                "Un cookie est un petit fichier enregistré par votre navigateur lorsque vous visitez un site. Le stockage local (localStorage) fonctionne de la même façon, mais reste sur votre appareil et n’est pas envoyé au serveur.",
                "A cookie is a small file saved by your browser when you visit a website. Local storage (localStorage) works in a similar way but stays on your device and is not sent to the server."),
            $section('Cookies strictement nécessaires', 'Strictly necessary cookies',
                "Ils permettent au site de fonctionner et ne demandent pas votre accord :\n- session du site (laravel_session) : garde votre session pendant la navigation et l’envoi des formulaires, supprimé à la fermeture de la session ;\n- protection des formulaires (XSRF-TOKEN) : empêche l’envoi de formulaires depuis un autre site, même durée ;\n- pays préféré (dd_country_pref) : retient le pays choisi pour afficher la bonne offre, 12 mois au maximum.",
                "They make the website work and do not require your consent:\n- site session (laravel_session): keeps your session while browsing and sending forms, deleted when the session ends;\n- form protection (XSRF-TOKEN): prevents forms from being submitted from another website, same duration;\n- preferred country (dd_country_pref): remembers the country you chose so we show the right offer, up to 12 months."),
            $section('Préférences enregistrées sur votre appareil', 'Preferences stored on your device',
                "- thème clair ou sombre (dd-theme) ;\n- information indiquant que vous avez vu le bandeau cookies (dd-cookie-acknowledged).\nCes données restent dans votre navigateur et ne nous sont pas transmises.",
                "- light or dark theme (dd-theme);\n- a flag showing you have seen the cookie banner (dd-cookie-acknowledged).\nThis data stays in your browser and is not sent to us."),
            $section('Chat du site', 'Website chat',
                "Le chat affiché sur le site est fourni par Dialo, la plateforme de relation client de Dream Digital. Lorsqu’il est actif, il peut enregistrer dans votre navigateur un identifiant de conversation afin de retrouver vos échanges d’une page à l’autre. Les messages que vous écrivez dans le chat sont traités selon la politique de confidentialité.",
                "The chat shown on the website is provided by Dialo, Dream Digital’s customer engagement platform. When active, it may store a conversation identifier in your browser so your exchanges follow you from page to page. Messages you write in the chat are processed under the privacy policy."),
            $section('Mesure d’audience et publicité', 'Analytics and advertising',
                "Le site n’utilise aujourd’hui ni outil de mesure d’audience tiers ni cookie publicitaire. Si nous en ajoutons un, cette page sera mise à jour et votre accord sera demandé avant tout dépôt.",
                "The website currently uses no third-party analytics tool and no advertising cookies. If we add one, this page will be updated and your consent will be requested before anything is stored."),
            $section('Gérer les cookies', 'Managing cookies',
                "Vous pouvez supprimer ou bloquer les cookies dans les réglages de votre navigateur. Bloquer les cookies nécessaires peut empêcher l’envoi des formulaires. Pour toute question : privacy@dream-digital.info.",
                "You can delete or block cookies in your browser settings. Blocking necessary cookies may prevent forms from being sent. Any questions: privacy@dream-digital.info."),
        ],
    ],

    'suppression-des-donnees' => [
        'slug' => 'suppression-des-donnees',
        'seed_once' => true,
        'title' => ['fr' => 'Suppression de vos données', 'en' => 'Deleting your data'],
        'eyebrow' => ['fr' => 'Vos droits', 'en' => 'Your rights'],
        'lead' => [
            'fr' => 'Vous pouvez demander à tout moment la suppression des données personnelles que Dream Digital détient sur vous, y compris celles reçues par nos applications et services connectés à Facebook, Instagram ou WhatsApp.',
            'en' => 'You can ask at any time for the personal data Dream Digital holds about you to be deleted, including data received through our applications and services connected to Facebook, Instagram or WhatsApp.',
        ],
        'last_updated' => $updated,
        'sections' => [
            $section('Comment faire la demande', 'How to make a request',
                "Le plus simple : remplissez le formulaire de cette page. Vous pouvez aussi écrire à privacy@dream-digital.info avec l’objet « Suppression de mes données », en indiquant votre nom, l’adresse e-mail ou le numéro de téléphone concerné et, si vous le souhaitez, le service concerné (site, chat, SMS, WhatsApp, application Facebook).\n\nVous recevez un numéro de référence pour suivre votre demande.",
                "The simplest way: fill in the form on this page. You can also write to privacy@dream-digital.info with the subject \"Delete my data\", giving your name, the email address or phone number concerned and, if you wish, the service concerned (website, chat, SMS, WhatsApp, Facebook app).\n\nYou receive a reference number to follow your request."),
            $section('Ce qui est supprimé', 'What is deleted',
                "Nous supprimons ou rendons anonymes les données qui vous concernent : demandes envoyées depuis le site, conversations du chat, données reçues de Facebook, Instagram ou WhatsApp par nos applications (identifiant, nom, photo de profil, messages), et votre numéro dans nos listes de contact.\n\nSi vous avez reçu des messages envoyés par l’un de nos clients, nous transmettons votre demande à ce client, qui est responsable de ses listes, et nous bloquons les envois vers votre numéro de notre côté si vous le demandez.",
                "We delete or anonymise the data concerning you: requests sent from the website, chat conversations, data received from Facebook, Instagram or WhatsApp by our applications (identifier, name, profile picture, messages), and your number in our contact lists.\n\nIf you received messages sent by one of our customers, we forward your request to that customer, who is responsible for its lists, and we block messages to your number on our side if you ask us to."),
            $section('Ce que nous devons garder', 'What we must keep',
                "Certaines données doivent être conservées pour une durée limitée afin de respecter nos obligations légales d’opérateur et de comptabilité : factures, relevés techniques de trafic exigés par la réglementation des télécommunications, preuves en cas de fraude ou de litige. Elles sont alors isolées et supprimées à la fin de la durée légale.",
                "Some data must be kept for a limited period to meet our legal obligations as an operator and for accounting: invoices, technical traffic records required by telecommunications regulations, evidence in case of fraud or dispute. That data is then isolated and deleted at the end of the legal period."),
            $section('Délai et confirmation', 'Timeframe and confirmation',
                "Nous traitons votre demande dans un délai de 30 jours au maximum. Nous pouvons vous demander de confirmer votre identité pour éviter qu’un tiers ne supprime vos données à votre place. Vous recevez une confirmation lorsque la suppression est faite, ou une explication si une partie des données doit être conservée.",
                "We handle your request within 30 days at most. We may ask you to confirm your identity so that no one else can delete your data in your place. You receive a confirmation when the deletion is complete, or an explanation if part of the data must be kept."),
            $section('Applications Facebook et WhatsApp', 'Facebook and WhatsApp apps',
                "Vous pouvez aussi retirer l’accès de nos applications depuis votre compte Facebook (Paramètres et confidentialité, Paramètres, Applications et sites web), puis nous envoyer votre demande comme indiqué ci-dessus pour que les données déjà reçues soient effacées.",
                "You can also remove our applications’ access from your Facebook account (Settings & privacy, Settings, Apps and websites), then send us your request as explained above so that data already received is erased."),
            $section('Réclamation', 'Complaint',
                "Si vous n’êtes pas satisfait de notre réponse, vous pouvez saisir l’autorité de protection des données de votre pays, par exemple l’ARTCI en Côte d’Ivoire.",
                "If you are not satisfied with our answer, you can contact the data protection authority of your country, for example ARTCI in Côte d’Ivoire."),
        ],
    ],

];
