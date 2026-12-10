<?php

return [
    // Destinataires par defaut des alertes de nouvelles demandes (separes par des virgules).
    // Modifiable dans Admin > Boite de reception (reglage "inbox.alert_emails").
    'alert_emails' => env('DD_INBOX_ALERT_EMAILS', ''),
];
