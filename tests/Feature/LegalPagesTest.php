<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\LegalPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('legalCombinations')]
    public function test_published_legal_pages_render_in_both_locales(string $url, string $expectedTitle): void
    {
        $this->seed(LegalPageSeeder::class);

        $this->get($url)
            ->assertOk()
            ->assertSee($expectedTitle)
            ->assertSeeText('Dream Digital');
    }

    public static function legalCombinations(): array
    {
        return [
            'fr mentions' => ['/fr/legal/mentions-legales', 'Mentions legales'],
            'fr cgu' => ['/fr/legal/conditions-utilisation', 'Conditions generales'],
            'fr rgpd' => ['/fr/legal/confidentialite', 'Politique de confidentialite'],
            'en mentions' => ['/en/legal/legal-notice', 'Legal notice'],
            'en rgpd' => ['/en/legal/privacy', 'Privacy policy'],
        ];
    }

    public function test_legal_pages_under_review_are_hidden(): void
    {
        $this->seed(LegalPageSeeder::class);
        // Une page dépubliée dans l'admin disparaît du site, sans retour au texte de la config.
        Page::where('section', 'legal')->where('slug', 'cookies')->where('locale', 'fr')
            ->update(['title' => 'COOKIES-EN-REVUE', 'is_published' => false]);

        $this->get('/fr/legal/cookies')->assertNotFound()->assertDontSee('COOKIES-EN-REVUE');
        $this->get('/fr/a-propos')->assertOk()->assertDontSee('/fr/legal/cookies', false);
    }

    public function test_data_deletion_form_page_is_always_visible(): void
    {
        $this->get('/fr/legal/suppression-des-donnees')->assertOk()->assertSee('data-deletion', false);
    }

    public function test_historical_legal_urls_redirect_permanently(): void
    {
        $this->get('/fr/legal/mentions')->assertStatus(301)->assertRedirect('/fr/legal/mentions-legales');
        $this->get('/fr/legal/cgu')->assertStatus(301)->assertRedirect('/fr/legal/conditions-utilisation');
        $this->get('/en/legal/rgpd')->assertStatus(301)->assertRedirect('/en/legal/privacy');
    }

    public function test_unknown_legal_slug_returns_404(): void
    {
        $this->get('/fr/legal/inconnu')->assertNotFound();
    }

    public function test_unknown_legal_locale_returns_404(): void
    {
        $this->get('/de/legal/mentions-legales')->assertNotFound();
    }

    public function test_footer_contains_published_legal_links(): void
    {
        $this->seed(LegalPageSeeder::class);

        $this->get('/fr/a-propos')
            ->assertOk()
            ->assertSee('/fr/legal/mentions-legales', false)
            ->assertSee('/fr/legal/conditions-utilisation', false)
            ->assertSee('/fr/legal/confidentialite', false);
    }

    public function test_legal_seeder_populates_pages_table(): void
    {
        $this->seed(LegalPageSeeder::class);

        $this->assertSame(18, Page::where('section', 'legal')->count());
        $this->assertSame(9, Page::where('section', 'legal')->where('locale', 'fr')->count());
        $this->assertSame(9, Page::where('section', 'legal')->where('locale', 'en')->count());
        // Les 9 pages sont publiees (6 nouvelles = textes de base du 10/12/2026).
        $this->assertSame(18, Page::where('section', 'legal')->where('is_published', true)->count());

        $mentionsFr = Page::where('section', 'legal')->where('slug', 'mentions')->where('locale', 'fr')->first();
        $this->assertNotNull($mentionsFr);
        $this->assertSame('Mentions legales', $mentionsFr->title);
        $this->assertIsArray($mentionsFr->content_blocks);
        $this->assertArrayHasKey('sections', $mentionsFr->content_blocks);
        $this->assertNotEmpty($mentionsFr->content_blocks['sections']);
    }

    public function test_legal_controller_prefers_db_over_config(): void
    {
        Page::create([
            'slug' => 'mentions',
            'section' => 'legal',
            'country_id' => null,
            'locale' => 'fr',
            'title' => 'DB-DRIVEN-MENTIONS',
            'content_blocks' => [
                'eyebrow' => 'DB-EYEBROW',
                'lead' => 'DB-LEAD',
                'last_updated' => '2099-01-01',
                'sections' => [
                    ['heading' => 'DB-HEADING', 'body' => 'DB-BODY paragraph 1.'],
                ],
            ],
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get('/fr/legal/mentions-legales')
            ->assertOk()
            ->assertSee('DB-DRIVEN-MENTIONS')
            ->assertSee('DB-EYEBROW')
            ->assertSee('DB-HEADING')
            ->assertSee('DB-BODY paragraph 1.')
            ->assertDontSee('Informations sur l’éditeur du site.'); // texte de la maquette absent quand la base sert
    }

    public function test_legal_page_is_hidden_when_nothing_is_published(): void
    {
        $this->assertSame(0, Page::where('section', 'legal')->count());

        $this->get('/fr/legal/mentions-legales')
            ->assertNotFound()
            ->assertDontSee('Informations sur l’éditeur du site.');
    }

    public function test_unpublished_db_page_is_not_shown(): void
    {
        Page::create([
            'slug' => 'cgu',
            'section' => 'legal',
            'country_id' => null,
            'locale' => 'fr',
            'title' => 'CGU-DRAFT-NOT-PUBLISHED',
            'content_blocks' => ['sections' => []],
            'is_published' => false,
        ]);

        $this->get('/fr/legal/conditions-utilisation')
            ->assertNotFound()
            ->assertDontSee('CGU-DRAFT-NOT-PUBLISHED');
    }

    public function test_design_legal_pages_are_published_and_never_overwritten(): void
    {
        $this->seed(LegalPageSeeder::class);
        $this->get('/fr/legal/conditions-generales-de-vente')->assertOk()->assertSee('Conditions générales de vente');
        $this->get('/en/legal/cookies')->assertOk()->assertSee('Cookie policy');
        $this->get('/fr/legal/securite')->assertOk()->assertSee('security@dream-digital.info');
        $this->get('/fr/legal/mentions-legales')->assertOk()->assertSee('/fr/legal/consentement-messagerie', false);

        // Le seeder n'ecrase pas un texte modifie dans l'admin.
        Page::where('slug', 'securite')->where('locale', 'fr')->update(['title' => 'Securite (edite)']);
        $this->seed(LegalPageSeeder::class);
        $this->assertSame('Securite (edite)', Page::where('slug', 'securite')->where('locale', 'fr')->value('title'));
    }

    public function test_seeder_never_rewrites_or_republishes_existing_core_legal_pages(): void
    {
        $this->seed(LegalPageSeeder::class);

        Page::where('slug', 'mentions')->where('locale', 'fr')->update(['title' => 'Mentions (edite)', 'is_published' => false]);
        $this->seed(LegalPageSeeder::class);

        $page = Page::where('slug', 'mentions')->where('locale', 'fr')->first();
        $this->assertSame('Mentions (edite)', $page->title);
        $this->assertFalse((bool) $page->is_published);
        $this->get('/fr/legal/mentions-legales')->assertNotFound();
    }
}
