<?php

namespace Database\Seeders;

use App\Models\CompanyProfile;
use Illuminate\Database\Seeder;

class CompanyProfileSeeder extends Seeder
{
    public function run(): void
    {
        $entities = [
            'cd' => ['city' => 'Kinshasa', 'country_fr' => 'RDC', 'country_en' => 'DRC', 'lat' => '-4.3250', 'lng' => '15.3222'],
            'ci' => ['city' => 'Abidjan', 'country_fr' => 'Cote d Ivoire', 'country_en' => 'Ivory Coast', 'lat' => '5.3599', 'lng' => '-4.0083'],
            'cg' => ['city' => 'Brazzaville', 'country_fr' => 'Congo', 'country_en' => 'Congo', 'lat' => '-4.2634', 'lng' => '15.2429'],
            'ke' => ['city' => 'Nairobi', 'country_fr' => 'Kenya', 'country_en' => 'Kenya', 'lat' => '-1.2864', 'lng' => '36.8172'],
        ];

        // Siège en RDC : extrait RCCM du 07/06/2018 et identification nationale du 11/06/2018.
        $headOffice = [
            'legal_name' => 'DREAM DIGITAL SARLU',
            'public_phone' => '+243 903 047 481',
            'whatsapp_number' => '+243 903 900 947',
            'address_line' => '10-12, Avenue Mutombo Katshi, Gombe',
            'registration_number' => 'CD/KNG/RCCM/18-B-00794',
            'tax_id' => '01-83-N33616M',
        ];

        foreach ($entities as $countryCode => $entity) {
            foreach (CompanyProfile::LOCALES as $locale) {
                CompanyProfile::firstOrCreate(
                    ['country_code' => $countryCode, 'locale' => $locale],
                    ($countryCode === 'cd' ? $headOffice : []) + [
                        'company_name' => 'Dream Digital',
                        'legal_name' => 'DREAM DIGITAL',
                        'public_phone' => null,
                        'whatsapp_number' => null,
                        'address_line' => null,
                        'city' => $entity['city'],
                        'country_label' => $locale === 'fr' ? $entity['country_fr'] : $entity['country_en'],
                        'registration_number' => null,
                        'tax_id' => null,
                        'support_hours' => null,
                        'latitude' => $entity['lat'],
                        'longitude' => $entity['lng'],
                        'email_sales' => 'sales@dream-digital.info',
                        'email_support' => 'support@dream-digital.info',
                        'email_security' => 'security@dream-digital.info',
                        'email_privacy' => 'privacy@dream-digital.info',
                        'social_linkedin' => null,
                        'social_twitter' => null,
                        'social_github' => null,
                        'og_image_path' => '/img/brand/logo-dd-horizontal.png',
                        'legal_validated' => filter_var(env('DD_LEGAL_VALIDATED', true), FILTER_VALIDATE_BOOLEAN),
                        'admin_password_rotated' => filter_var(env('DD_ADMIN_PASSWORD_ROTATED', true), FILTER_VALIDATE_BOOLEAN),
                        'public_basic_auth_disabled' => filter_var(env('DD_PUBLIC_BASIC_AUTH_DISABLED', false), FILTER_VALIDATE_BOOLEAN),
                        'backups_configured' => filter_var(env('DD_BACKUPS_CONFIGURED', false), FILTER_VALIDATE_BOOLEAN),
                        'env_backed_up' => filter_var(env('DD_ENV_BACKED_UP', false), FILTER_VALIDATE_BOOLEAN),
                        'deployment_runbook_reviewed' => filter_var(env('DD_DEPLOYMENT_RUNBOOK_REVIEWED', false), FILTER_VALIDATE_BOOLEAN),
                    ],
                );
            }
        }
    }
}
