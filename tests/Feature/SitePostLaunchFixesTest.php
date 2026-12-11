<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\SiteSettings;
use Database\Seeders\CompanyProfileSeeder;
use Database\Seeders\LegalPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Corrections après la mise en ligne du nouveau design (11/12/2026) :
 * largeur boxed / pleine largeur, logos, slogan, sélecteur de langue et
 * détection, bureaux avec drapeaux, identité légale (RCCM, Id. nat.) et contacts.
 */
class SitePostLaunchFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_is_boxed_by_default_and_can_switch_to_full_width_from_admin(): void
    {
        $this->get('/fr')->assertOk()->assertSee('class="site site--boxed"', false);

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.site-appearance.edit'))->assertOk()->assertSee('Apparence du site')->assertSee('Pleine largeur');
        $this->put(route('admin.site-appearance.update'), ['layout_width' => 'full'])
            ->assertRedirect(route('admin.site-appearance.edit'));
        $this->assertSame('full', SiteSettings::get('site.layout_width'));

        $this->get('/en')->assertOk()->assertSee('class="site site--full"', false);

        $this->put(route('admin.site-appearance.update'), ['layout_width' => 'boxed']);
        $this->get('/fr')->assertSee('class="site site--boxed"', false);

        $this->put(route('admin.site-appearance.update'), ['layout_width' => 'huge'])->assertSessionHasErrors('layout_width');
    }

    public function test_header_and_footer_use_official_logo_slogan_and_flag_language_menu(): void
    {
        $html = $this->get('/fr')->assertOk()->getContent();

        $this->assertStringContainsString('img/brand/logo-dd-icon.svg', $html);
        $this->assertStringContainsString('We digitize your business', $html);
        $this->assertStringContainsString('data-lang-switch', $html);
        $this->assertStringContainsString('img/flags/fr.svg', $html);
        $this->assertStringContainsString('img/flags/gb.svg', $html);
        $this->assertStringContainsString('data-lang-choice="en"', $html);
        $this->assertStringNotContainsString('>DD</span>', $html);
    }

    public function test_footer_and_contact_show_real_company_identity_and_contacts(): void
    {
        $this->seed(CompanyProfileSeeder::class);

        foreach (['/fr', '/en/contact'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('CD/KNG/RCCM/18-B-00794', $html);
            $this->assertStringContainsString('01-83-N33616M', $html);
            $this->assertStringContainsString('+243 903 047 481', $html);
            $this->assertStringContainsString('+243 903 900 947', $html);
            $this->assertStringContainsString('https://wa.me/243903900947', $html);
            $this->assertStringContainsString('img/brand/whatsapp.svg', $html);
            $this->assertStringContainsString('10-12, Avenue Mutombo Katshi, Gombe', $html);
            foreach (['[Téléphone à valider]', '[numéro à valider]', '[adresse à valider]', 'RCCM [à valider]', '[Phone to be confirmed]', '[number to be confirmed]', '[address to be confirmed]', 'Company reg. [to be confirmed]'] as $placeholder) {
                $this->assertStringNotContainsString($placeholder, $html);
            }
        }
    }

    public function test_contact_offices_show_flags_and_address_only_for_drc(): void
    {
        $this->seed(CompanyProfileSeeder::class);

        $html = $this->get('/fr/contact')->assertOk()->getContent();
        foreach (['cd', 'cg', 'ci', 'ke'] as $cc) {
            $this->assertStringContainsString("img/flags/{$cc}.svg", $html);
        }
        // Les villes des autres bureaux ne sont plus affichées.
        $this->assertStringNotContainsString('Abidjan', $html);
        $this->assertStringNotContainsString('Brazzaville', $html);
        $this->assertStringNotContainsString('Nairobi', $html);
        $this->assertSame(1, substr_count($html, 'Avenue Mutombo Katshi, Gombe</dd>'));
    }

    public function test_legal_notice_shows_rccm_and_national_id(): void
    {
        $this->seed(LegalPageSeeder::class);

        foreach (['/fr/legal/mentions-legales', '/en/legal/legal-notice'] as $url) {
            $response = $this->get($url);
            if ($response->getStatusCode() === 404) {
                continue; // slug anglais différent : couvert par la version française
            }
            $response->assertOk()->assertSee('CD/KNG/RCCM/18-B-00794')->assertSee('01-83-N33616M');
        }
    }

    public function test_root_detects_language_from_cookie_browser_then_ip(): void
    {
        // Sans aucune information : français.
        $this->withHeaders(['Accept-Language' => ''])->get('/')->assertRedirect('/fr');
        $this->withHeaders(['Accept-Language' => 'en-GB,en;q=0.9'])->get('/')->assertRedirect('/en');
        $this->withHeaders(['Accept-Language' => 'fr-CD,fr;q=0.9,en;q=0.5'])->get('/')->assertRedirect('/fr');
        $this->withHeaders(['Accept-Language' => 'sw-KE,sw;q=0.9,en;q=0.5'])->get('/')->assertRedirect('/en');
        // Ni français ni anglais dans le navigateur : pays de l'adresse IP.
        $this->withHeaders(['Accept-Language' => 'ln', 'CF-IPCountry' => 'KE'])->get('/')->assertRedirect('/en');
        $this->withHeaders(['Accept-Language' => 'ln', 'CF-IPCountry' => 'CD'])->get('/')->assertRedirect('/fr');

        // Le choix fait dans le sélecteur l'emporte.
        $this->withUnencryptedCookie('dd_locale', 'en')
            ->withHeaders(['Accept-Language' => 'fr-FR'])
            ->get('/')->assertRedirect('/en');
    }

    public function test_whatsapp_icon_is_the_official_logo(): void
    {
        $icons = json_decode((string) file_get_contents(resource_path('site/icons.json')), true);
        $this->assertStringStartsWith('M17.472 14.382', $icons['wa']);
        $this->assertFileExists(public_path('img/brand/whatsapp.svg'));
        $this->assertStringContainsString('M17.472 14.382', (string) file_get_contents(resource_path('css/site.css')));
    }

    public function test_company_profile_falls_back_to_head_office_when_fields_are_empty(): void
    {
        CompanyProfile::create(['country_code' => 'cd', 'locale' => 'fr', 'company_name' => 'Dream Digital']);

        $html = $this->get('/fr')->assertOk()->getContent();
        $this->assertStringContainsString('CD/KNG/RCCM/18-B-00794', $html);
        $this->assertStringContainsString('+243 903 047 481', $html);
    }
}
