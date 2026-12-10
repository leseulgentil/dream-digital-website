<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesEditorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function sms(string $locale = 'fr'): array
    {
        return SiteContent::fromFile('/services/sms', $locale);
    }

    private function payload(array $content, array $extra = []): array
    {
        unset($content['_meta']);

        return $extra + ['content_json' => json_encode($content), 'action' => 'publish'];
    }

    public function test_index_lists_site_pages_with_their_state(): void
    {
        $this->actingAs($this->admin())->get(route('admin.site-pages.index'))
            ->assertOk()
            ->assertSee('/services/sms')
            ->assertSee('Menu principal')
            ->assertSee('Maquette');
    }

    public function test_edit_shows_the_mockup_content(): void
    {
        $this->actingAs($this->admin())->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/services/sms']))
            ->assertOk()
            ->assertSee('SMS professionnels, OTP et campagnes')
            ->assertSee('Contenu de la maquette');
    }

    public function test_publishing_changes_the_public_page_and_records_a_revision(): void
    {
        $content = $this->sms();
        $content['hero']['title'] = 'SMS modifiés depuis l’admin';
        $content['faq'][] = $content['faq'][0];

        $this->actingAs($this->admin())->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($content, [
            'seo_title' => 'SMS A2P en Afrique — Dream Digital',
            'description' => 'Envoyez des SMS à votre marque.',
            'keywords' => 'sms, otp',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $page = Page::where('section', 'site')->where('slug', '/services/sms')->where('locale', 'fr')->firstOrFail();
        $this->assertTrue($page->is_published);
        $this->assertSame(['sms', 'otp'], $page->content_blocks['_meta']['keywords']);
        $this->assertSame($this->sms()['_meta']['template'] ?? null, $page->content_blocks['_meta']['template'] ?? null);
        $this->assertDatabaseHas('page_revisions', ['page_id' => $page->id, 'action' => 'created']);

        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertSee('SMS modifiés depuis l’admin')->assertSee('SMS A2P en Afrique — Dream Digital', false);
    }

    public function test_draft_is_not_shown_and_reset_restores_the_mockup(): void
    {
        $admin = $this->admin();
        $content = $this->sms();
        $content['hero']['title'] = 'Brouillon secret';

        $this->actingAs($admin)->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($content, ['action' => 'draft']))
            ->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertDontSee('Brouillon secret');

        $content['hero']['title'] = 'Version publiée';
        $this->actingAs($admin)->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($content));
        $this->actingAs($admin)->delete(route('admin.site-pages.reset', ['locale' => 'fr', 'path' => '/services/sms']))->assertRedirect();

        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertDontSee('Version publiée')->assertSee('SMS professionnels, OTP et campagnes');
        $this->assertDatabaseHas('page_revisions', ['action' => 'reset']);
    }

    public function test_english_version_is_independent(): void
    {
        $content = $this->sms('en') ?? $this->sms();
        $content['hero']['title'] = 'Business SMS edited in admin';

        $this->actingAs($this->admin())->put(route('admin.site-pages.update', ['locale' => 'en', 'path' => '/services/sms']), $this->payload($content))
            ->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/en/services/sms')->assertOk()->assertSee('Business SMS edited in admin');
        $this->get('/fr/services/sms')->assertOk()->assertDontSee('Business SMS edited in admin');
    }

    public function test_invalid_content_is_refused(): void
    {
        $admin = $this->admin();
        $url = route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']);

        $bad = $this->sms();
        $bad['hero'] = 'plus un groupe';
        $this->actingAs($admin)->put($url, $this->payload($bad))->assertSessionHasErrors('content');

        $bad = $this->sms();
        $bad['hero']['cta1'][1] = 'javascript:alert(1)';
        $this->put($url, $this->payload($bad))->assertSessionHasErrors('content');

        $bad = $this->sms();
        $bad['champ_invente'] = 'x';
        $this->put($url, $this->payload($bad))->assertSessionHasErrors('content');

        $this->put($url, ['content_json' => '[1,2]', 'action' => 'publish'])->assertSessionHasErrors('content');
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/page-inexistante']), $this->payload($this->sms()))->assertNotFound();

        $this->assertSame(0, Page::where('section', 'site')->count());
    }

    public function test_menu_can_be_edited(): void
    {
        $menu = json_decode(file_get_contents(resource_path('site/menu.json')), true);
        $menu[0]['label'] = 'Nos offres';

        $this->actingAs($this->admin())->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/_menu']))->assertOk();
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/_menu']), ['content_json' => json_encode(['menu' => $menu]), 'action' => 'publish'])
            ->assertSessionHasNoErrors();

        SiteMenu::flush();
        auth()->logout();
        $this->get('/fr')->assertOk()->assertSee('Nos offres');
        $this->get(route('admin.site-pages.edit', ['locale' => 'en', 'path' => '/_menu']))->assertRedirect();
    }

    public function test_restore_revision_as_draft(): void
    {
        $admin = $this->admin();
        $content = $this->sms();
        $content['hero']['title'] = 'Première version';
        $this->actingAs($admin)->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($content));
        $first = \App\Models\PageRevision::query()->latest('id')->firstOrFail();

        $content['hero']['title'] = 'Deuxième version';
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($content));

        $this->post(route('admin.site-pages.restore', ['locale' => 'fr', 'revision' => $first, 'path' => '/services/sms']))->assertRedirect();
        $page = Page::where('section', 'site')->where('slug', '/services/sms')->firstOrFail();
        $this->assertSame('Première version', $page->content_blocks['hero']['title']);
        $this->assertFalse($page->is_published);
    }

    public function test_viewer_cannot_edit(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $this->actingAs($viewer)->get(route('admin.site-pages.index'))->assertOk();
        $this->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/services/sms']))->assertForbidden();
    }

    public function test_blog_and_legal_editors_link_to_the_new_urls(): void
    {
        $this->actingAs($this->admin());
        $blog = Page::create(['slug' => 'mon-article', 'section' => 'blog', 'locale' => 'en', 'title' => 'Article', 'content_blocks' => [], 'is_published' => true, 'published_at' => now()]);
        $legal = Page::create(['slug' => 'rgpd', 'section' => 'legal', 'locale' => 'fr', 'title' => 'Confidentialité', 'content_blocks' => [], 'is_published' => true, 'published_at' => now()]);

        $this->get(route('admin.pages.edit', $blog))->assertOk()->assertSee('/en/resources/blog/mon-article', false);
        $this->get(route('admin.pages.edit', $legal))->assertOk()->assertSee('/fr/legal/confidentialite', false);
    }

    public function test_home_page_can_be_edited(): void
    {
        $home = SiteContent::fromFile('/', 'fr');
        $this->assertNotNull($home, 'resources/site/content/fr/index.json attendu');
        $home['slides'][0]['title'] = 'Accueil modifié depuis l’admin';

        $this->actingAs($this->admin())->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/']))->assertOk();
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/']), $this->payload($home))->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/fr')->assertOk()->assertSee('Accueil modifié depuis l’admin');
    }
}
