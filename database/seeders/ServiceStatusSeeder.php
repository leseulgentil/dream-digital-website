<?php

namespace Database\Seeders;

use App\Models\ServiceStatus;
use Illuminate\Database\Seeder;

/**
 * Liste des services affichés sur la page « Statut des services » du
 * nouveau design. Les services sont créés masqués (is_public = false) :
 * l'équipe les rend visibles depuis l'admin une fois l'état vérifié, pour
 * ne jamais afficher « Opérationnel » sans contrôle réel.
 */
class ServiceStatusSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['sms-api', 'API SMS', 'SMS API', 'Envoi et accusés de réception', 'Sending and delivery reports'],
            ['smpp', 'SMPP', 'SMPP', 'Binds opérateurs', 'Operator binds'],
            ['voice-sip', 'Voix et SIP', 'Voice and SIP', 'Terminaison et trunks', 'Termination and trunks'],
            ['whatsapp', 'WhatsApp Business', 'WhatsApp Business', 'API et webhooks', 'API and webhooks'],
            ['dialo', 'Dialo', 'Dialo', 'Centre de contact', 'Contact centre'],
            ['esim-zone', 'eSIM Zone', 'eSIM Zone', 'Application et API', 'App and API'],
            ['website', 'Site et espace client', 'Website and customer area', 'dream-digital.info', 'dream-digital.info'],
        ];

        foreach ($services as $order => [$key, $nameFr, $nameEn, $descFr, $descEn]) {
            ServiceStatus::query()->firstOrCreate(['key' => $key], [
                'name_fr' => $nameFr,
                'name_en' => $nameEn,
                'description_fr' => $descFr,
                'description_en' => $descEn,
                'status' => ServiceStatus::OPERATIONAL,
                'sort_order' => ($order + 1) * 10,
                'is_public' => false,
            ]);
        }
    }
}
