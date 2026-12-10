<?php

namespace Tests\Feature;

use Database\Seeders\BlogContentSeeder;
use App\Models\Page;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LegalPageSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoIndexableTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_disallows_when_not_indexable(): void
    {
        config(['dream-digital.launch.public_indexable' => false]);

        $response = $this->get('/robots.txt');
        $response->assertOk();
        $response->assertHeader('content-type', 'text/plain; charset=UTF-8');
        $response->assertSeeText('User-agent: *');
        $response->assertSeeText('Disallow: /');
        $response->assertDontSee('Sitemap:');
    }

    public function test_robots_txt_allows_when_indexable(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/robots.txt');
        $response->assertOk();
        $response->assertSeeText('User-agent: *');
        $response->assertSeeText('Allow: /');
        $response->assertSeeText('Sitemap:');
        $response->assertSeeText('/sitemap.xml');
    }

    public function test_sitemap_returns_410_when_not_indexable(): void
    {
        config(['dream-digital.launch.public_indexable' => false]);

        $this->get('/sitemap.xml')->assertStatus(410);
    }

    public function test_sitemap_returns_xml_when_indexable(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class]);
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertHeader('content-type', 'application/xml; charset=UTF-8');
        $response->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false);
        $response->assertSee('<urlset', false);
        $response->assertSee('</urlset>', false);
    }

    public function test_sitemap_contains_locale_homes(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class]);
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertSee('/fr</loc>', false);
        $response->assertSee('/en</loc>', false);
    }

    public function test_sitemap_lists_design_pages_with_localized_paths(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertSee('/fr/services/sms</loc>', false);
        $response->assertSee('/fr/plateformes/dialo</loc>', false);
        $response->assertSee('/fr/contact</loc>', false);
        $response->assertSee('/en/platforms/dialo</loc>', false);
        // Anciennes URL (301) et page de recherche : jamais listées.
        $response->assertDontSee('/products', false);
        $response->assertDontSee('/fr/pricing</loc>', false);
        $response->assertDontSee('/fr/recherche</loc>', false);
        // Articles de démonstration en noindex.
        $response->assertDontSee('/fr/ressources/guides/article</loc>', false);
        // Pas d'URL anglaise pour une page sans contenu anglais (repli FR).
        $response->assertDontSee('/en/services/voice</loc>', false);
    }

    public function test_sitemap_contains_published_legal_pages(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, LegalPageSeeder::class]);
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/sitemap.xml')->assertOk();
        foreach (['mentions-legales', 'conditions-utilisation', 'confidentialite', 'cookies', 'securite', 'suppression-des-donnees'] as $slug) {
            $response->assertSee("/fr/legal/{$slug}</loc>", false);
        }
        $response->assertSee('/en/legal/legal-notice</loc>', false);
        $response->assertDontSee('/fr/legal/mentions</loc>', false);
    }

    public function test_sitemap_skips_unpublished_legal_help_and_noindex_pages(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, LegalPageSeeder::class]);
        config(['dream-digital.launch.public_indexable' => true]);

        Page::where('section', 'legal')->where('slug', 'cgu')->where('locale', 'fr')->update(['is_published' => false]);
        Page::create(['slug' => 'faq-interne', 'section' => 'help', 'locale' => 'fr', 'title' => 'FAQ', 'content_blocks' => [], 'is_published' => true, 'published_at' => now()]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertDontSee('/fr/legal/conditions-utilisation</loc>', false);
        $response->assertDontSee('faq-interne', false);
        $response->assertSee('/fr/legal/confidentialite</loc>', false);
    }

    public function test_sitemap_contains_blog_index_and_articles(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, BlogContentSeeder::class]);
        config(['dream-digital.launch.public_indexable' => true]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertSee('/fr/ressources/blog</loc>', false);
        $response->assertSee('/fr/ressources/blog/sms-a2p-otp-afrique-francophone</loc>', false);
        $response->assertSee('/en/resources/blog/sms-a2p-otp-afrique-francophone</loc>', false);
        $response->assertDontSee('/fr/blog/', false);
    }

    protected function tearDown(): void
    {
        // Restaure l'etat env apres chaque test pour eviter pollution.
        config(['dream-digital.launch.public_indexable' => false]);
        parent::tearDown();
    }
}
