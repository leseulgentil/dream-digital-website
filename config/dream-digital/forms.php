<?php

/*
|--------------------------------------------------------------------------
| Formulaires publics typés (design Proposition C)
|--------------------------------------------------------------------------
|
| Chaque formulaire du nouveau design poste vers
| POST /{locale}/forms/{form}. Les champs marqués "column" sont rangés dans
| la colonne correspondante de contact_leads ; les autres vont dans le
| champ JSON "details". Les options reprennent les valeurs des maquettes.
| Aucun envoi externe (e-mail, CRM) n'est branché ici.
|
*/

$services = ['sms', 'voice', 'did', 'sip', 'whatsapp', 'ussd', 'dialo', 'esim', 'other'];
$countries = ['cd', 'cg', 'ci', 'ke', 'other'];

$base = [
    'full_name' => ['column' => 'full_name', 'rules' => ['required', 'string', 'max:160'], 'label' => ['fr' => 'Nom et prénom', 'en' => 'Full name']],
    'email' => ['column' => 'email', 'rules' => ['required', 'email:rfc', 'max:190'], 'label' => ['fr' => 'E-mail', 'en' => 'Email']],
];

$company = ['column' => 'company_name', 'rules' => ['required', 'string', 'max:190'], 'label' => ['fr' => 'Entreprise', 'en' => 'Company']];
$phone = ['column' => 'phone', 'rules' => ['nullable', 'string', 'max:80'], 'label' => ['fr' => 'Téléphone', 'en' => 'Phone']];
$country = ['rules' => ['nullable', 'string'], 'options' => $countries, 'label' => ['fr' => 'Pays', 'en' => 'Country']];
$service = ['column' => 'service_interest', 'rules' => ['nullable', 'string'], 'options' => $services, 'label' => ['fr' => 'Service', 'en' => 'Service']];
$destinations = ['rules' => ['nullable', 'string', 'max:500'], 'label' => ['fr' => 'Destinations', 'en' => 'Destinations']];

return [
    'services' => $services,
    'countries' => $countries,

    'forms' => [
        'contact' => [
            'label' => ['fr' => 'Contact', 'en' => 'Contact'],
            'fields' => [],
        ],

        'commercial' => [
            'label' => ['fr' => 'Commercial', 'en' => 'Sales'],
            'fields' => $base + [
                'company_name' => $company,
                'phone' => $phone,
                'country' => $country,
                'service_interest' => $service,
                'monthly_volume' => ['column' => 'monthly_volume', 'rules' => ['nullable', 'string'], 'options' => ['unknown', 'lt_10k', '10k_100k', 'gt_100k'], 'label' => ['fr' => 'Volume mensuel estimé', 'en' => 'Estimated monthly volume']],
                'message' => ['column' => 'message', 'rules' => ['nullable', 'string', 'max:3000'], 'label' => ['fr' => 'Votre besoin', 'en' => 'Your needs']],
            ],
        ],

        'support' => [
            'label' => ['fr' => 'Support', 'en' => 'Support'],
            'fields' => $base + [
                'account_id' => ['rules' => ['nullable', 'string', 'max:120'], 'label' => ['fr' => 'Identifiant de compte', 'en' => 'Account ID']],
                'service_interest' => $service,
                'urgency' => ['rules' => ['nullable', 'string'], 'options' => ['normal', 'high', 'outage'], 'label' => ['fr' => 'Urgence', 'en' => 'Urgency']],
                'reference' => ['rules' => ['nullable', 'string', 'max:190'], 'label' => ['fr' => 'Référence', 'en' => 'Reference']],
                'message' => ['column' => 'message', 'rules' => ['required', 'string', 'max:3000'], 'label' => ['fr' => 'Description de l’incident', 'en' => 'Incident description']],
            ],
        ],

        'interconnexion' => [
            'label' => ['fr' => 'Interconnexion', 'en' => 'Interconnection'],
            'fields' => $base + [
                'company_name' => $company,
                'phone' => $phone,
                'traffic_types' => ['rules' => ['nullable', 'array'], 'item_options' => ['sms_a2p', 'voice', 'did'], 'label' => ['fr' => 'Type de trafic', 'en' => 'Traffic type']],
                'protocol' => ['rules' => ['nullable', 'string'], 'options' => ['smpp', 'sip', 'smpp_sip'], 'label' => ['fr' => 'Protocole', 'en' => 'Protocol']],
                'destinations' => $destinations,
                'monthly_volume' => ['column' => 'monthly_volume', 'rules' => ['nullable', 'string', 'max:80'], 'label' => ['fr' => 'Volume mensuel estimé', 'en' => 'Estimated monthly volume']],
                'ip_addresses' => ['rules' => ['nullable', 'string', 'max:500'], 'label' => ['fr' => 'Adresses IP à autoriser', 'en' => 'IP addresses to allow']],
                'message' => ['column' => 'message', 'rules' => ['nullable', 'string', 'max:3000'], 'label' => ['fr' => 'Informations complémentaires', 'en' => 'Additional information']],
            ],
        ],

        'tarif' => [
            'label' => ['fr' => 'Demande de tarif', 'en' => 'Pricing request'],
            'fields' => $base + [
                'company_name' => $company,
                'phone' => $phone,
                'country' => $country,
                'service_interest' => ['column' => 'service_interest', 'rules' => ['required', 'string'], 'options' => $services, 'label' => ['fr' => 'Service', 'en' => 'Service']],
                'profile' => ['rules' => ['nullable', 'string'], 'options' => ['enterprise', 'operator', 'reseller'], 'label' => ['fr' => 'Vous êtes', 'en' => 'You are']],
                'destinations' => $destinations,
                'monthly_volume' => ['column' => 'monthly_volume', 'rules' => ['nullable', 'string', 'max:80'], 'label' => ['fr' => 'Volume mensuel estimé', 'en' => 'Estimated monthly volume']],
                'message' => ['column' => 'message', 'rules' => ['nullable', 'string', 'max:3000'], 'label' => ['fr' => 'Précisions', 'en' => 'Details']],
            ],
        ],
    ],

    'data_deletion' => [
        'scopes' => ['account', 'whatsapp', 'sms', 'contact_requests', 'all'],
        'scope_labels' => [
            'account' => ['fr' => 'Compte client', 'en' => 'Customer account'],
            'whatsapp' => ['fr' => 'Conversations WhatsApp', 'en' => 'WhatsApp conversations'],
            'sms' => ['fr' => 'Messages SMS', 'en' => 'SMS messages'],
            'contact_requests' => ['fr' => 'Demandes de contact', 'en' => 'Contact requests'],
            'all' => ['fr' => 'Toutes mes données', 'en' => 'All my data'],
        ],
        // Délai de réponse affiché dans l'admin. Valeur [à valider] par l'équipe juridique.
        'due_days' => (int) env('DD_DATA_DELETION_DUE_DAYS', 30),
    ],
];
