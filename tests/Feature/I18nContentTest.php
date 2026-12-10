<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class I18nContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_page_renders_english_content(): void
    {
        $this->get('/en/services/sms')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Business SMS, OTP and campaigns', false)
            ->assertDontSee('SMS professionnels, OTP et campagnes', false);
    }

    public function test_fr_page_keeps_french_content(): void
    {
        $this->get('/fr/services/sms')
            ->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('SMS professionnels, OTP et campagnes', false);
    }

    public function test_every_english_page_is_translated(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        foreach (\App\Support\Site\SiteRoutes::PAGES as $canonical) {
            $this->assertFileExists(\App\Support\Site\SiteContent::filePath($canonical, 'en'), "Traduction manquante : $canonical");
        }

        $this->get('/en/carriers')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Carriers and aggregators');
    }

    public function test_english_home_is_translated(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Connect with your customers, anywhere in the world.')
            ->assertDontSee('Connectez vos clients, partout dans le monde.');
    }

    public function test_home_texts_can_be_overridden_from_the_admin(): void
    {
        \App\Models\Page::create([
            'slug' => '/', 'section' => 'site', 'country_id' => null, 'locale' => 'fr', 'title' => 'Accueil',
            'content_blocks' => ['slides' => [['title' => 'TITRE-ADMIN-ACCUEIL']], 'texts' => ['services.catalogue-de-services' => 'CATALOGUE-ADMIN']],
            'is_published' => true, 'published_at' => now(),
        ]);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('TITRE-ADMIN-ACCUEIL')
            ->assertSee('CATALOGUE-ADMIN')
            ->assertSee('Messagerie, voix, centre de contact et connectivité mobile'); // valeurs par défaut conservées
    }

    public function test_en_menu_is_english(): void
    {
        $this->get('/en/services')
            ->assertOk()
            ->assertSee('href="http://127.0.0.1:8888/en/carriers', false);
    }

    public function test_en_menu_translates_offices_and_brands(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('Côte d’Ivoire')
            ->assertSee('WhatsApp Business')
            ->assertDontSee('Nigeria')
            ->assertDontSee('Notifications and customer service');
    }

    public function test_home_list_item_removed_in_admin_does_not_come_back(): void
    {
        $en = \App\Support\Site\SiteContent::fromFile('/', 'en');
        $removed = $en['slides'][0]['args'][2];
        $en['slides'][0]['args'] = array_slice($en['slides'][0]['args'], 0, 2);
        unset($en['code_text']); // clé associative absente : complétée par la maquette
        \App\Models\Page::create([
            'slug' => '/', 'section' => 'site', 'country_id' => null, 'locale' => 'en', 'title' => 'Home',
            'content_blocks' => $en, 'is_published' => true, 'published_at' => now(),
        ]);

        $this->get('/en')
            ->assertOk()
            ->assertSee($en['slides'][0]['args'][1])
            ->assertDontSee($removed)
            ->assertDontSee('Des API documentées pour vos développeurs');
    }

    public function test_home_seo_honours_noindex_and_keywords(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);
        $fr = \App\Support\Site\SiteContent::fromFile('/', 'fr');
        $fr['_meta']['noindex'] = true;
        $fr['_meta']['keywords'] = ['sms', 'voix'];
        \App\Models\Page::create([
            'slug' => '/', 'section' => 'site', 'country_id' => null, 'locale' => 'fr', 'title' => 'Accueil',
            'content_blocks' => $fr, 'is_published' => true, 'published_at' => now(),
        ]);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<meta name="keywords" content="sms, voix">', false);
    }
}
