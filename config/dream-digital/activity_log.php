<?php

return [
    // Duree de conservation du journal d'activite (php artisan model:prune).
    'retention_days' => (int) env('DD_ACTIVITY_LOG_RETENTION_DAYS', 365),
];
