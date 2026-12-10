<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CountrySeeder::class);
    }

    private function blogPage(array $blocks = []): Page
    {
        return Page::create([
            'slug' => 'otp-rdc',
            'section' => 'blog',
            'locale' => 'fr',
            'title' => 'Sécuriser les OTP par SMS en RDC',
            'meta_description' => 'Guide OTP',
            'content_blocks' => ['lead' => 'Lead', 'sections' => [], ...$blocks],
            'is_published' => true,
            'editorial_status' => Page::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function test_admin_saves_seo_keywords_canonical_and_noindex(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.pages.store'), [
            'slug' => 'sms-otp',
            'section' => 'blog',
            'locale' => 'fr',
            'title' => 'OTP par SMS',
            'meta_description' => 'desc',
            'lead' => 'Lead',
            'editorial_status' => 'draft',
            'seo_keywords' => 'otp sms rdc, api sms, otp sms rdc',
            'canonical_url' => 'https://dream-digital.info/fr/blog/sms-otp',
            'noindex' => '1',
            'generate_translation' => '0',
        ])->assertRedirect(route('admin.pages.index'));

        $blocks = Page::firstWhere('slug', 'sms-otp')->content_blocks;

        $this->assertSame(['otp sms rdc', 'api sms'], $blocks['seo_focus_keywords']);
        $this->assertSame('https://dream-digital.info/fr/blog/sms-otp', $blocks['canonical_url']);
        $this->assertTrue($blocks['noindex']);
    }

    public function test_blog_article_outputs_keywords_canonical_and_robots(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);
        $this->blogPage([
            'seo_focus_keywords' => ['otp sms rdc', 'api sms'],
            'canonical_url' => 'https://dream-digital.info/fr/blog/otp',
            'noindex' => true,
        ]);

        $this->get('/fr/ressources/blog/otp-rdc')
            ->assertOk()
            ->assertSee('<meta name="keywords" content="otp sms rdc, api sms">', false)
            ->assertSee('<link rel="canonical" href="https://dream-digital.info/fr/blog/otp">', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_sitemap_excludes_noindex_articles(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);
        $this->blogPage(['noindex' => true]);
        Page::create([
            'slug' => 'api-sms',
            'section' => 'blog',
            'locale' => 'fr',
            'title' => 'API SMS',
            'content_blocks' => ['sections' => []],
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/fr/ressources/blog/api-sms', false)
            ->assertDontSee('/fr/ressources/blog/otp-rdc', false);
    }

    public function test_keyword_suggestion_works_locally_without_external_call(): void
    {
        Http::fake();
        config(['services.openai.article_provider' => 'local']);
        $this->actingAs(User::factory()->create());

        $response = $this->postJson(route('admin.pages.suggest-keywords'), [
            'title' => 'API SMS pour les OTP en RDC',
            'text' => 'Notre API SMS envoie des OTP en RDC. Les OTP par API SMS sont livrés vite.',
            'locale' => 'fr',
            'existing' => ['rdc'],
        ])->assertOk()->assertJsonPath('provider', 'local');

        $keywords = $response->json('keywords');
        $this->assertContains('api sms', $keywords);
        $this->assertContains('otp', $keywords);
        $this->assertNotContains('rdc', $keywords);
        $this->assertNotContains('les', $keywords);
        Http::assertNothingSent();
    }

    public function test_keyword_suggestion_uses_openai_when_configured(): void
    {
        config([
            'services.openai.article_provider' => 'openai',
            'services.openai.api_key' => 'test-key',
            'services.openai.base_url' => 'https://api.openai.test/v1',
        ]);
        Http::fake(['api.openai.test/*' => Http::response(['output_text' => json_encode(['keywords' => ['sms otp rdc', 'passerelle sms']])])]);
        $this->actingAs(User::factory()->create());

        $this->postJson(route('admin.pages.suggest-keywords'), ['title' => 'OTP SMS', 'locale' => 'fr'])
            ->assertOk()
            ->assertJsonPath('provider', 'openai')
            ->assertJsonPath('keywords', ['sms otp rdc', 'passerelle sms']);
    }

    public function test_viewer_cannot_request_keyword_suggestions(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]));

        $this->postJson(route('admin.pages.suggest-keywords'), ['title' => 'OTP'])->assertForbidden();
    }
}
