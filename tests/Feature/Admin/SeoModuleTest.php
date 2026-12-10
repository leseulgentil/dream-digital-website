<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Redirects;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SeoModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalize_strips_domain_query_and_trailing_slash(): void
    {
        $this->assertSame('/fr/ancienne-page', Redirects::normalize('https://dream-digital.info//fr/Ancienne-Page/?utm=1'));
        $this->assertSame('/', Redirects::normalize(''));
        $this->assertSame('/fr/offres', Redirects::normalize('fr/offres'));
    }

    public function test_redirect_middleware_applies_301_and_counts_hits(): void
    {
        Redirect::create(['from_path' => '/fr/ancienne-page', 'to_url' => '/fr/contact', 'status_code' => 301, 'is_active' => true]);

        $this->get('/fr/ancienne-page/?ref=abc')->assertStatus(301)->assertRedirect('/fr/contact?ref=abc');
        $this->get('/FR/Ancienne-Page')->assertStatus(301);

        $this->assertSame(2, Redirect::query()->first()->hits);
        $this->assertNotNull(Redirect::query()->first()->last_hit_at);
    }

    public function test_redirect_middleware_handles_302_410_and_inactive_rules(): void
    {
        Redirect::create(['from_path' => '/promo', 'to_url' => 'https://dialo.example/promo', 'status_code' => 302, 'is_active' => true]);
        Redirect::create(['from_path' => '/supprimee', 'to_url' => '/', 'status_code' => 410, 'is_active' => true]);
        Redirect::create(['from_path' => '/inactive', 'to_url' => '/fr', 'status_code' => 301, 'is_active' => false]);

        $this->get('/promo')->assertStatus(302)->assertRedirect('https://dialo.example/promo');
        $this->get('/supprimee')->assertStatus(410);
        $this->get('/inactive')->assertNotFound();
    }

    public function test_redirects_never_apply_to_admin_or_post(): void
    {
        Redirect::query()->insert(['from_path' => '/admin/seo', 'to_url' => '/fr', 'status_code' => 301, 'is_active' => true, 'hits' => 0, 'created_at' => now(), 'updated_at' => now()]);
        Redirects::flush();

        $this->actingAs(User::factory()->create())->get('/admin/seo')->assertOk();
    }

    public function test_admin_creates_updates_and_deletes_a_redirect(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.seo.redirects.store'), [
            'from_path' => 'https://dream-digital.info/old/',
            'to_url' => config('app.url') . '/fr/contact',
            'status_code' => 301,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $redirect = Redirect::query()->firstOrFail();
        $this->assertSame('/old', $redirect->from_path);
        $this->assertSame('/fr/contact', $redirect->to_url);

        $this->actingAs($admin)->put(route('admin.seo.redirects.update', $redirect), [
            'from_path' => '/old',
            'to_url' => '/fr/offres',
            'status_code' => 302,
        ])->assertSessionHasNoErrors();
        $this->assertSame(302, $redirect->fresh()->status_code);

        $this->actingAs($admin)->delete(route('admin.seo.redirects.destroy', $redirect))->assertRedirect();
        $this->assertSame(0, Redirect::count());
    }

    public function test_invalid_redirects_are_refused(): void
    {
        $admin = User::factory()->create();
        Redirect::create(['from_path' => '/a', 'to_url' => '/b', 'status_code' => 301, 'is_active' => true]);

        $cases = [
            ['from_path' => '/', 'to_url' => '/fr', 'status_code' => 301],          // accueil
            ['from_path' => '/admin/x', 'to_url' => '/fr', 'status_code' => 301],   // admin
            ['from_path' => '/a', 'to_url' => '/c', 'status_code' => 301],          // doublon
            ['from_path' => '/a', 'to_url' => '/c', 'status_code' => 410],          // doublon en 410
            ['from_path' => '/x', 'to_url' => '/x', 'status_code' => 301],          // boucle sur soi
            ['from_path' => '/b', 'to_url' => '/a', 'status_code' => 301],          // boucle A <-> B
            ['from_path' => '/y', 'to_url' => 'javascript:alert(1)', 'status_code' => 301],
            ['from_path' => '/z', 'to_url' => 'http://insecure.example', 'status_code' => 301],
        ];

        foreach ($cases as $payload) {
            $this->actingAs($admin)->post(route('admin.seo.redirects.store'), $payload)->assertSessionHasErrors();
        }

        $this->assertSame(1, Redirect::count());
    }

    public function test_csv_import_and_export(): void
    {
        $admin = User::factory()->create();
        $csv = "from_path;to_url;status_code\n/ancien-1;/fr/contact;301\n/ancien-2;https://dream-digital.info/fr;302\n/;/fr;301\n";
        $file = UploadedFile::fake()->createWithContent('redirects.csv', $csv);

        $this->actingAs($admin)->post(route('admin.seo.redirects.import'), ['file' => $file])->assertRedirect();

        $this->assertSame(2, Redirect::count());
        $this->assertSame(302, Redirect::where('from_path', '/ancien-2')->value('status_code'));

        $export = $this->actingAs($admin)->get(route('admin.seo.redirects.export'));
        $export->assertOk();
        $body = $export->streamedContent();
        $this->assertStringContainsString('/ancien-1', $body);
        $this->assertStringContainsString('/fr/contact', $body);
    }

    public function test_open_redirect_targets_and_sensitive_sources_are_refused(): void
    {
        $admin = User::factory()->create();

        $cases = [
            ['from_path' => '/p1', 'to_url' => '//evil.example', 'status_code' => 301],
            ['from_path' => '/p2', 'to_url' => '/\\evil.example', 'status_code' => 302],
            ['from_path' => '/login', 'to_url' => '/fr', 'status_code' => 301],
            ['from_path' => '/logout', 'to_url' => '/fr', 'status_code' => 301],
            ['from_path' => '/two-factor-challenge', 'to_url' => '/fr', 'status_code' => 301],
            ['from_path' => '/up', 'to_url' => '/fr', 'status_code' => 410],
            ['from_path' => '/sitemap.xml', 'to_url' => '/fr', 'status_code' => 301],
            ['from_path' => '/robots.txt', 'to_url' => '/fr', 'status_code' => 301],
            ['from_path' => '/livewire/update', 'to_url' => '/fr', 'status_code' => 301],
        ];

        foreach ($cases as $payload) {
            $this->actingAs($admin)->post(route('admin.seo.redirects.store'), $payload)->assertSessionHasErrors();
        }

        $this->assertSame(0, Redirect::count());
    }

    public function test_middleware_ignores_sensitive_sources_and_protocol_relative_targets(): void
    {
        $now = now();
        Redirect::query()->insert([
            ['from_path' => '/login', 'to_url' => '/fr', 'status_code' => 301, 'is_active' => true, 'hits' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['from_path' => '/robots.txt', 'to_url' => '/fr', 'status_code' => 410, 'is_active' => true, 'hits' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['from_path' => '/piege', 'to_url' => '//evil.example', 'status_code' => 301, 'is_active' => true, 'hits' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
        Redirects::flush();

        $this->get('/login')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/piege')->assertNotFound();
    }

    public function test_csv_import_handles_bom_semicolons_410_and_export_neutralises_formulas(): void
    {
        $admin = User::factory()->create();
        $csv = "\xEF\xBB\xBF/ancien-bom;/fr/contact;301\n/gone;/fr/ignore;410\n/login;/fr;301\n";
        $file = UploadedFile::fake()->createWithContent('redirects.csv', $csv);

        $this->actingAs($admin)->post(route('admin.seo.redirects.import'), ['file' => $file])->assertRedirect();

        $this->assertSame('/fr/contact', Redirect::where('from_path', '/ancien-bom')->value('to_url'));
        $this->assertSame('', Redirect::where('from_path', '/gone')->value('to_url'));
        $this->assertFalse(Redirect::where('from_path', '/login')->exists());

        Redirect::query()->insert(['from_path' => '/formule', 'to_url' => '=HYPERLINK("https://evil.example")', 'status_code' => 301, 'is_active' => false, 'hits' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $body = $this->actingAs($admin)->get(route('admin.seo.redirects.export'))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringNotContainsString(',=HYPERLINK', $body);
        $this->assertStringNotContainsString(',"=HYPERLINK', $body);
    }

    public function test_settings_are_saved_and_used_by_robots_and_sitemap(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.seo.settings.update'), [
            'seo_title_suffix' => ' | Dream Digital',
            'seo_robots_extra' => "Disallow: /tmp\nnimporte quoi",
            'seo_sitemap_extra' => "/fr/nouvelle-page\nhttps://ailleurs.example/x",
            'seo_sitemap_exclude' => '/fr/pricing',
        ])->assertSessionHasNoErrors();

        $this->assertSame('| Dream Digital', SiteSettings::get('seo.title_suffix'));

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /tmp', $robots);
        $this->assertStringNotContainsString('nimporte', $robots);

        Redirect::create(['from_path' => '/en/pricing', 'to_url' => '/en/offers', 'status_code' => 301, 'is_active' => true]);
        Page::create([
            'slug' => 'a-propos', 'section' => 'marketing', 'locale' => 'fr', 'title' => 'A propos',
            'content_blocks' => [], 'is_published' => true, 'published_at' => now(),
        ]);
        Page::create([
            'slug' => 'cachee', 'section' => 'marketing', 'locale' => 'fr', 'title' => 'Cachee',
            'content_blocks' => ['noindex' => true], 'is_published' => true, 'published_at' => now(),
        ]);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $base = rtrim(config('app.url'), '/');
        $this->assertStringContainsString($base . '/fr/nouvelle-page', $sitemap);
        $this->assertStringContainsString($base . '/fr/a-propos', $sitemap);
        $this->assertStringNotContainsString('/fr/cachee', $sitemap);
        $this->assertStringNotContainsString('ailleurs.example', $sitemap);
        $this->assertStringNotContainsString($base . '/fr/pricing<', $sitemap);
        $this->assertStringNotContainsString($base . '/en/pricing<', $sitemap);
    }

    public function test_seo_dashboard_lists_page_issues(): void
    {
        Page::create([
            'slug' => 'sans-description', 'section' => 'marketing', 'locale' => 'fr', 'title' => 'Sans description',
            'content_blocks' => [], 'is_published' => true, 'published_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())->get(route('admin.seo.index'))
            ->assertOk()
            ->assertSee('Sans description');
    }

    public function test_seo_permission_is_required(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.seo.index'))->assertOk();

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $this->actingAs($viewer)->get(route('admin.seo.redirects'))->assertForbidden();
    }

    public function test_global_seo_settings_apply_to_the_public_site(): void
    {
        SiteSettings::set([
            'seo.title_suffix' => ' | DD-SUFFIXE',
            'seo.google_site_verification' => 'g-verif-123',
            'seo.bing_site_verification' => 'b-verif-456',
        ]);

        $this->get('/fr/services/sms')->assertOk()
            ->assertSee('| DD-SUFFIXE</title>', false)
            ->assertSee('<meta name="google-site-verification" content="g-verif-123">', false)
            ->assertSee('<meta name="msvalidate.01" content="b-verif-456">', false);
    }
}
