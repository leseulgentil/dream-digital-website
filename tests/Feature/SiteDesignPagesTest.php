<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\ServiceIncident;
use App\Models\ServiceStatus;
use App\Support\Site\SiteMenu;
use App\Support\Site\SiteRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Site public du nouveau design (Proposition C · style Dialo) :
 * toutes les pages du plan du site répondent en FR et en EN, les liens
 * du menu mènent à de vraies pages et les anciennes URL sont redirigées.
 */
class SiteDesignPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_pages_render_new_design(): void
    {
        $this->get('/fr')->assertOk()
            ->assertSee('data-carousel', false)
            ->assertSee('Connectez vos clients, partout dans le monde.')
            ->assertSee('data-site-header', false)
            ->assertSee('hreflang="en"', false);

        $this->get('/en')->assertOk()->assertSee('data-site-header', false);
    }

    public function test_every_page_of_the_sitemap_renders_in_both_languages(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);
        // Pages légales sans texte publié en base : masquées (404). La liste dépend du seeder.
        $hidden = array_values(array_diff(
            array_filter(SiteRoutes::PAGES, fn ($p) => str_starts_with($p, '/legal/')),
            \App\Support\Site\SiteContent::visibleLegalPaths('fr'),
        ));

        foreach (SiteRoutes::PAGES as $canonical) {
            foreach (SiteRoutes::LOCALES as $locale) {
                $url = parse_url(SiteRoutes::url($canonical, $locale), PHP_URL_PATH);
                $response = $this->get($url);
                if (in_array($canonical, $hidden, true)) {
                    $this->assertSame(404, $response->getStatusCode(), "$url : page légale non publiée visible");

                    continue;
                }
                $this->assertSame(200, $response->getStatusCode(), "$url ($canonical) ne répond pas 200");
                $response->assertSee('id="contenu"', false);
            }
        }
    }

    public function test_every_menu_and_footer_link_leads_to_a_real_page(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        foreach (['/fr', '/en', '/fr/services/sms'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            preg_match_all('#href="(https?://[^"/]+)?(/(?:fr|en)(?:/[^"\#?]*)?)#', $html, $m);
            foreach (array_unique($m[2]) as $path) {
                $status = $this->get($path)->getStatusCode();
                $this->assertContains($status, [200], "Lien cassé sur $page : $path ($status)");
            }
        }
    }

    public function test_unknown_page_returns_designed_404(): void
    {
        $this->get('/fr/page-inexistante')->assertNotFound()->assertSee('Cette page n’existe pas');
    }

    public function test_legacy_urls_are_permanently_redirected(): void
    {
        $this->get('/fr/pricing')->assertRedirect(url('/fr/tarifs'))->assertStatus(301);
        $this->get('/fr/products/sms-a2p')->assertRedirect(url('/fr/services/sms'))->assertStatus(301);
        $this->get('/en/products/voice')->assertRedirect(url('/en/services/voice'))->assertStatus(301);
        $this->get('/fr/legal/rgpd')->assertRedirect(url('/fr/legal/confidentialite'))->assertStatus(301);
        $this->get('/products/dialo')->assertRedirect(url('/fr/plateformes/dialo'))->assertStatus(301);
        $this->get('/blog/mon-article')->assertRedirect(url('/fr/ressources/blog/mon-article'))->assertStatus(301);
        // /en/pricing est la nouvelle page Tarifs en anglais.
        $this->get('/en/pricing')->assertOk();
    }

    public function test_untranslated_english_page_declares_french_content(): void
    {
        $this->get('/en/carriers')->assertOk()->assertSee('<html lang="fr">', false);
        $this->get('/en/services/sms')->assertOk()->assertSee('<html lang="en">', false);
    }

    public function test_forms_post_to_existing_backend_routes(): void
    {
        $this->get('/fr/contact/commercial')->assertOk()
            ->assertSee('action="'.route('front.forms.store', ['locale' => 'fr', 'form' => 'commercial']).'"', false)
            ->assertSee('name="full_name"', false);
        $this->get('/fr/legal/suppression-des-donnees')->assertOk()
            ->assertSee('action="'.route('front.data-deletion.store', ['locale' => 'fr']).'"', false);
    }

    public function test_admin_page_overrides_design_content(): void
    {
        Page::query()->create([
            'section' => 'site', 'slug' => '/a-propos', 'locale' => 'fr', 'title' => 'À propos',
            'is_published' => true, 'published_at' => now(),
            'content_blocks' => ['_meta' => ['template' => 'TplCorporate'], 'hero' => ['title' => 'Titre saisi dans l’admin']],
        ]);

        $this->get('/fr/a-propos')->assertOk()->assertSee('Titre saisi dans l’admin');
    }

    public function test_blog_lists_and_shows_admin_articles(): void
    {
        Page::query()->create([
            'section' => 'blog', 'slug' => 'otp-bonnes-pratiques', 'locale' => 'fr', 'title' => 'OTP : bonnes pratiques',
            'is_published' => true, 'published_at' => now(), 'meta_description' => 'Cinq conseils.',
            'content_blocks' => ['lead' => 'Cinq conseils.', 'sections' => [['heading' => 'Expéditeur', 'body' => 'Choisissez un nom clair.']]],
        ]);

        $this->get('/fr/ressources/blog')->assertOk()->assertSee('OTP : bonnes pratiques')
            ->assertSee('/fr/ressources/blog/otp-bonnes-pratiques', false);
        $this->get('/fr/ressources/blog/otp-bonnes-pratiques')->assertOk()
            ->assertSee('Choisissez un nom clair.')->assertSee('BlogPosting', false);
        $this->get('/fr/ressources/blog/inconnu')->assertNotFound();
    }

    public function test_status_page_uses_admin_service_status(): void
    {
        $service = ServiceStatus::query()->create([
            'key' => 'api-sms', 'name_fr' => 'API SMS (admin)', 'name_en' => 'SMS API', 'status' => ServiceStatus::DEGRADED,
            'is_public' => true, 'sort_order' => 1,
        ]);
        ServiceIncident::query()->create([
            'service_status_id' => $service->id, 'title_fr' => 'Lenteurs vers un opérateur', 'body_fr' => 'Analyse en cours.',
            'severity' => 'minor', 'status' => 'investigating', 'started_at' => now()->subHour(), 'is_published' => true,
        ]);

        $this->get('/fr/developpeurs/statut')->assertOk()
            ->assertSee('API SMS (admin)')->assertSee('Lenteurs vers un opérateur')
            ->assertDontSee('Données de démonstration');
    }

    public function test_header_menu_is_built_from_menu2(): void
    {
        $entries = SiteMenu::forHeader('fr', 'svc');
        $this->assertNotEmpty($entries);
        $this->get('/fr/services')->assertOk()->assertSee('data-mega-trigger', false)->assertSee('data-mobile-menu', false);
    }

    public function test_legal_pages_use_published_admin_text(): void
    {
        Page::query()->create([
            'section' => 'legal', 'slug' => 'rgpd', 'locale' => 'fr', 'title' => 'Politique de confidentialité',
            'is_published' => true, 'published_at' => now(),
            'content_blocks' => ['eyebrow' => 'Légal', 'lead' => 'Vos données.', 'sections' => [['heading' => 'Responsable', 'body' => '<p>Texte <strong>validé</strong> par le juriste.</p>']]],
        ]);

        $this->get('/fr/legal/confidentialite')->assertOk()
            ->assertSee('<strong>validé</strong>', false)
            ->assertSee('1. Responsable');
    }

    public function test_faq_panels_have_plain_html_attributes(): void
    {
        $this->get('/fr/services/sms')->assertOk()
            ->assertSee('aria-controls="faq-0"', false)
            ->assertSee('id="faq-0"', false)
            ->assertDontSee('id=\\"faq-', false);
    }

    public function test_article_credit_link_only_for_http_urls(): void
    {
        $blocks = fn (string $url) => ['lead' => 'Lead.', 'hero_image_path' => 'https://images.example.test/a.jpg', 'image_credit' => 'Photo X',
            'image_source_url' => $url, 'sections' => [['heading' => 'H', 'body' => 'B']]];
        Page::query()->create(['section' => 'blog', 'slug' => 'credit-js', 'locale' => 'fr', 'title' => 'Crédit JS',
            'is_published' => true, 'published_at' => now(), 'content_blocks' => $blocks('javascript:alert(1)')]);
        Page::query()->create(['section' => 'blog', 'slug' => 'credit-ok', 'locale' => 'fr', 'title' => 'Crédit OK',
            'is_published' => true, 'published_at' => now(), 'content_blocks' => $blocks('https://unsplash.com/photos/x')]);

        $this->get('/fr/ressources/blog/credit-js')->assertOk()->assertSee('Photo X')->assertDontSee('javascript:alert', false);
        $this->get('/fr/ressources/blog/credit-ok')->assertOk()->assertSee('href="https://unsplash.com/photos/x"', false);
    }

    public function test_plain_text_legal_body_is_split_into_paragraphs(): void
    {
        Page::query()->create([
            'section' => 'legal', 'slug' => 'mentions', 'locale' => 'fr', 'title' => 'Mentions légales',
            'is_published' => true, 'published_at' => now(),
            'content_blocks' => ['sections' => [['heading' => 'Éditeur', 'body' => "Premier <paragraphe>.\nLigne 2.\n\nSecond paragraphe."]]],
        ]);

        $this->get('/fr/legal/mentions-legales')->assertOk()
            ->assertSee('<p>Premier &lt;paragraphe&gt;.<br', false)
            ->assertSee('Ligne 2.</p>', false)
            ->assertSee('<p>Second paragraphe.</p>', false);
    }

    public function test_english_page_with_french_segments_redirects_to_canonical_form(): void
    {
        $this->get('/en/plateformes/dialo')->assertStatus(301)->assertRedirect('/en/platforms/dialo');
        $this->get('/en/legal/suppression-des-donnees')->assertStatus(301)->assertRedirect('/en/legal/data-deletion');
        $this->get('/en/platforms/dialo')->assertOk();
    }

    public function test_demo_resource_articles_are_noindex(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);

        foreach (['/fr/ressources/guides/article', '/fr/ressources/etudes-de-cas/article', '/fr/ressources/aide/article', '/en/resources/help/article'] as $url) {
            $this->get($url)->assertOk()->assertSee('<meta name="robots" content="noindex, follow"', false);
        }
        $this->get('/fr/ressources/guides')->assertOk()->assertSee('<meta name="robots" content="index, follow"', false);
    }
}
