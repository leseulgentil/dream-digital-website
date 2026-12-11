<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Données réelles de l'entreprise (extrait RCCM du 07/06/2018, identification
 * nationale du 11/06/2018, adresse et numéros donnés par Gentil le 11/12/2026) :
 *  - fiche « Coordonnées par pays » de la RDC : seulement les champs encore vides ;
 *  - bureau Kenya ajouté (pays seul, sans adresse) ;
 *  - textes publiés des pages légales et du site : remplace les mentions
 *    « à valider » et l'ancien texte d'éditeur, sans toucher à un texte déjà
 *    réécrit dans l'admin.
 */
return new class extends Migration
{
    private const PHONE = '+243 903 047 481';

    private const WHATSAPP = '+243 903 900 947';

    private const ADDRESS = '10-12, Avenue Mutombo Katshi, Gombe';

    private const RCCM = 'CD/KNG/RCCM/18-B-00794';

    private const ID_NAT = '01-83-N33616M';

    public function up(): void
    {
        $this->fillCompanyProfiles();
        $this->updatePages();
    }

    public function down(): void
    {
        // Données métier : rien à défaire.
    }

    private function fillCompanyProfiles(): void
    {
        if (! Schema::hasTable('company_profiles')) {
            return;
        }

        $fill = [
            'public_phone' => self::PHONE,
            'whatsapp_number' => self::WHATSAPP,
            'address_line' => self::ADDRESS,
            'registration_number' => self::RCCM,
            'tax_id' => self::ID_NAT,
        ];

        foreach (DB::table('company_profiles')->where('country_code', 'cd')->get() as $row) {
            $changes = [];
            foreach ($fill as $column => $value) {
                if ($row->{$column} === null || trim((string) $row->{$column}) === '') {
                    $changes[$column] = $value;
                }
            }
            if (in_array($row->legal_name, [null, '', 'DREAM DIGITAL', 'Dream Digital'], true)) {
                $changes['legal_name'] = 'DREAM DIGITAL SARLU';
            }
            if ($row->city === null || $row->city === '') {
                $changes['city'] = 'Kinshasa';
            }
            if ($changes !== []) {
                DB::table('company_profiles')->where('id', $row->id)->update($changes + ['updated_at' => now()]);
            }
        }

        $template = DB::table('company_profiles')->where('country_code', 'cd')->where('locale', 'fr')->first();
        foreach (['fr', 'en'] as $locale) {
            $exists = DB::table('company_profiles')->where('country_code', 'ke')->where('locale', $locale)->exists();
            if ($exists || ! $template) {
                continue;
            }
            DB::table('company_profiles')->insert([
                'country_code' => 'ke',
                'locale' => $locale,
                'company_name' => $template->company_name ?: 'Dream Digital',
                'legal_name' => 'DREAM DIGITAL',
                'city' => 'Nairobi',
                'country_label' => 'Kenya',
                'latitude' => '-1.2864',
                'longitude' => '36.8172',
                'email_sales' => $template->email_sales,
                'email_support' => $template->email_support,
                'email_security' => $template->email_security,
                'email_privacy' => $template->email_privacy,
                'og_image_path' => $template->og_image_path,
                'legal_validated' => $template->legal_validated,
                'admin_password_rotated' => $template->admin_password_rotated,
                'public_basic_auth_disabled' => $template->public_basic_auth_disabled,
                'backups_configured' => $template->backups_configured,
                'env_backed_up' => $template->env_backed_up,
                'deployment_runbook_reviewed' => $template->deployment_runbook_reviewed,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function updatePages(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        $replacements = $this->replacements();

        DB::table('pages')->whereIn('section', ['legal', 'site'])->orderBy('id')->each(function ($row) use ($replacements) {
            if ($row->content_blocks === null) {
                return;
            }
            $blocks = json_decode((string) $row->content_blocks, true);
            if (! is_array($blocks)) {
                return;
            }
            $updated = $this->walk($blocks, $replacements);
            if ($updated !== $blocks) {
                DB::table('pages')->where('id', $row->id)->update([
                    'content_blocks' => json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function walk(mixed $node, array $replacements): mixed
    {
        if (is_array($node)) {
            $out = [];
            foreach ($node as $key => $value) {
                $out[$key] = $this->walk($value, $replacements);
            }

            return $out;
        }

        return is_string($node) ? strtr($node, $replacements) : $node;
    }

    /** @return array<string, string> */
    private function replacements(): array
    {
        $addr = self::ADDRESS . ', Kinshasa';
        $phone = self::PHONE;
        $wa = self::WHATSAPP;
        $rccm = self::RCCM;
        $idNat = self::ID_NAT;

        return [
            // Mentions légales (texte d'éditeur publié par le seeder).
            "Dream Digital -- operateur telecom CPaaS / ITSP.\nSiege social principal : Kinshasa, Republique Democratique du Congo.\nBureaux operationnels : Abidjan (Cote d'Ivoire), Brazzaville (Republique du Congo).\nContact commercial : sales@dream-digital.info\n\nForme juridique et numero d'immatriculation a completer apres constitution juridique formelle de la societe."
                => "DREAM DIGITAL SARLU -- operateur telecom CPaaS / ITSP.\nSociete a responsabilite limitee unipersonnelle (SARLU) au capital de 810 000 CDF.\nSiege social : {$addr}, Republique Democratique du Congo.\nRCCM : {$rccm} · Id. nat. : {$idNat}\nAppels : {$phone} · WhatsApp : {$wa}\nContact commercial : sales@dream-digital.info\nEquipes au Congo, en Cote d'Ivoire et au Kenya.",
            "Dream Digital -- CPaaS / ITSP telecom operator.\nMain registered office: Kinshasa, Democratic Republic of the Congo.\nOperational offices: Abidjan (Cote d'Ivoire), Brazzaville (Republic of the Congo).\nCommercial contact: sales@dream-digital.info\n\nLegal form and company registration number to be added after formal incorporation."
                => "DREAM DIGITAL SARLU -- CPaaS / ITSP telecom operator.\nSingle-member limited liability company (SARLU) with a share capital of CDF 810,000.\nRegistered office: {$addr}, Democratic Republic of the Congo.\nCompany reg. (RCCM): {$rccm} · Nat. ID: {$idNat}\nCalls: {$phone} · WhatsApp: {$wa}\nCommercial contact: sales@dream-digital.info\nTeams in Congo, Cote d'Ivoire and Kenya.",
            // Conditions générales de vente.
            'Les services sont fournis par DREAM DIGITAL (ci-après « Dream Digital »), dont le siège est à Kinshasa, République démocratique du Congo, avec des bureaux opérationnels à Abidjan (Côte d’Ivoire) et à Brazzaville (République du Congo).'
                => "Les services sont fournis par DREAM DIGITAL SARLU (ci-après « Dream Digital »), RCCM {$rccm}, Id. nat. {$idNat}, dont le siège est au {$addr}, République démocratique du Congo, avec des équipes au Congo, en Côte d’Ivoire et au Kenya.",
            'Services are provided by DREAM DIGITAL ("Dream Digital"), headquartered in Kinshasa, Democratic Republic of the Congo, with operational offices in Abidjan (Côte d’Ivoire) and Brazzaville (Republic of the Congo).'
                => "Services are provided by DREAM DIGITAL SARLU (\"Dream Digital\"), company reg. (RCCM) {$rccm}, Nat. ID {$idNat}, headquartered at {$addr}, Democratic Republic of the Congo, with teams in Congo, Côte d’Ivoire and Kenya.",
            // Mentions « à valider » du contenu du design (pages du site copiées dans l'admin).
            'Dream Digital SARL, [adresse du siège à valider], RCCM [à valider], Id. nat. [à valider]' => "DREAM DIGITAL SARLU, {$addr} (RDC), RCCM {$rccm}, Id. nat. {$idNat}",
            'Dream Digital SARL, [head office address to be confirmed], RCCM [to be confirmed], Nat. ID [to be confirmed]' => "DREAM DIGITAL SARLU, {$addr} (DRC), RCCM {$rccm}, Nat. ID {$idNat}",
            'Dream Digital SARL, [head office address to be confirmed], company reg. [to be confirmed], nat. ID [to be confirmed]' => "DREAM DIGITAL SARLU, {$addr} (DRC), company reg. (RCCM) {$rccm}, nat. ID {$idNat}",
            'privacy@dream-digital.info · [adresse à valider]' => "privacy@dream-digital.info · {$addr} (RDC)",
            'privacy@dream-digital.info · [address to be confirmed]' => "privacy@dream-digital.info · {$addr} (DRC)",
            'abuse@dream-digital.info · [adresse à valider]' => "abuse@dream-digital.info · {$addr} (RDC)",
            'abuse@dream-digital.info · [address to be confirmed]' => "abuse@dream-digital.info · {$addr} (DRC)",
            'Envoyez votre CV à [adresse à valider].' => 'Envoyez votre CV à contact@dream-digital.info.',
            'Send your CV to [address to be confirmed].' => 'Send your CV to contact@dream-digital.info.',
            'Siège : [adresse à valider]' => "Siège : {$addr}, République démocratique du Congo",
            'Head office: [address to be confirmed]' => "Head office: {$addr}, Democratic Republic of the Congo",
            'RCCM : [à valider] · Id. nat. : [à valider] · N° impôt : [à valider]' => "RCCM : {$rccm} · Id. nat. : {$idNat}",
            'RCCM: [to be confirmed] · Nat. ID: [to be confirmed] · Tax no.: [to be confirmed]' => "RCCM: {$rccm} · Nat. ID: {$idNat}",
            'Téléphone : [à valider]' => "Appels : {$phone} · WhatsApp : {$wa}",
            'Phone: [to be confirmed]' => "Calls: {$phone} · WhatsApp: {$wa}",
            '[Téléphone à valider]' => "Appels : {$phone} · WhatsApp : {$wa}",
            '[Phone to be confirmed]' => "Calls: {$phone} · WhatsApp: {$wa}",
            'Kinshasa · [adresse à valider]' => '10-12, Av. Mutombo Katshi, Gombe, Kinshasa',
            'Kinshasa · [address to be confirmed]' => '10-12, Av. Mutombo Katshi, Gombe, Kinshasa',
            '[ville et adresse à valider]' => 'Équipe locale',
            '[city and address to be confirmed]' => 'Local team',
            'Adresses à valider avant publication.' => 'Siège à Kinshasa (RDC) ; équipes au Congo, en Côte d’Ivoire et au Kenya.',
            'Addresses to be confirmed before publication.' => 'Head office in Kinshasa (DRC); teams in Congo, Côte d’Ivoire and Kenya.',
            '[numéro à valider]' => $phone,
            '[number to be confirmed]' => $phone,
        ];
    }
};
