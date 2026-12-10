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
        // Page publiée : la version restaurée devient le brouillon, la version en ligne ne change pas.
        $this->assertTrue($page->is_published);
        $this->assertSame('Deuxième version', $page->content_blocks['hero']['title']);
        $this->assertSame('Première version', $page->content_blocks['_draft']['content']['hero']['title']);
        $this->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/services/sms']))->assertOk()->assertSee('Premi')->assertDontSee('Deuxi');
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

    public function test_draft_of_a_published_page_keeps_the_published_version_online(): void
    {
        $admin = $this->admin();
        $url = route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']);
        $content = $this->sms();
        $content['hero']['title'] = 'Version en ligne';
        $this->actingAs($admin)->put($url, $this->payload($content))->assertSessionHasNoErrors();
        $publishedAt = Page::where('section', 'site')->where('slug', '/services/sms')->value('published_at');

        $content['hero']['title'] = 'Brouillon en cours';
        $this->put($url, $this->payload($content, ['action' => 'draft']))->assertSessionHasNoErrors();

        $page = Page::where('section', 'site')->where('slug', '/services/sms')->firstOrFail();
        $this->assertTrue($page->is_published);
        $this->assertEquals($publishedAt, $page->published_at);
        $this->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/services/sms']))->assertOk()->assertSee('Brouillon en cours');
        $this->get(route('admin.site-pages.index'))->assertOk()->assertSee('Publiée, brouillon en cours');

        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertSee('Version en ligne')->assertDontSee('Brouillon en cours');

        $this->actingAs($admin)->put($url, $this->payload($content))->assertSessionHasNoErrors();
        $page->refresh();
        $this->assertArrayNotHasKey('_draft', $page->content_blocks);
        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertSee('Brouillon en cours')->assertDontSee('Version en ligne');
    }

    public function test_home_seo_title_is_kept_on_first_save(): void
    {
        $this->actingAs($this->admin())->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/']))
            ->assertOk()->assertSee('value="Dream Digital — Messagerie, voix et connectivité pour l’Afrique"', false);

        // Champ « Titre dans Google » vidé : le titre de la maquette sert de secours, pas « Accueil ».
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/']), $this->payload(SiteContent::fromFile('/', 'fr'), ['seo_title' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Dream Digital — Messagerie, voix et connectivité pour l’Afrique', Page::where('section', 'site')->where('slug', '/')->value('title'));
        auth()->logout();
        $this->get('/fr')->assertOk()->assertSee('<title>Dream Digital — Messagerie, voix et connectivité pour l’Afrique</title>', false);
    }

    public function test_gated_legal_pages_are_not_editable_here(): void
    {
        $this->actingAs($this->admin())->get(route('admin.site-pages.index'))->assertOk()->assertDontSee('/legal/mentions-legales');
        $this->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/legal/mentions-legales']))->assertNotFound();
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/legal/mentions-legales']), ['content_json' => '{}', 'action' => 'publish'])->assertNotFound();
    }

    public function test_every_mockup_page_is_accepted_as_is(): void
    {
        $editor = app(\App\Services\Site\SiteContentEditor::class);
        foreach ($editor->paths() as $path) {
            foreach (['fr', 'en'] as $locale) {
                $base = collect($editor->base($path, $locale)['data'])->except('_meta')->all();
                $this->assertSame($base, $editor->sanitize($base, $base), "$path ($locale)");
            }
        }
    }

    public function test_menu_item_without_href_is_refused(): void
    {
        $menu = json_decode(file_get_contents(resource_path('site/menu.json')), true);
        $this->assertArrayHasKey('href', $menu[1]['cats'][0]['items'][0]);
        unset($menu[1]['cats'][0]['items'][0]['href']);

        $this->actingAs($this->admin())->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/_menu']), ['content_json' => json_encode(['menu' => $menu]), 'action' => 'publish'])
            ->assertSessionHasErrors('content');

        $bad = $this->sms();
        $bad['hero']['title'] = ['un', 'tableau'];
        $bad['hero']['nouveau'] = 'x';
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($bad))->assertSessionHasErrors('content');
        $this->assertSame(0, Page::where('section', 'site')->count());
    }

    public function test_colors_must_be_hexadecimal(): void
    {
        $url = route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']);
        $bad = $this->sms();
        $bad['hero']['color'] = 'red; background: url(https://evil.test/x.png)';
        $this->actingAs($this->admin())->put($url, $this->payload($bad))->assertSessionHasErrors('content');

        $ok = $this->sms();
        $ok['hero']['color'] = '#123abc';
        $this->put($url, $this->payload($ok))->assertSessionHasNoErrors();

        // Valeur invalide déjà en base (import, ancienne version) : couleur par défaut à l'affichage.
        $this->assertSame(\App\Support\Site\SiteView::ACCENT, \App\Support\Site\SiteView::color('red;x:url(a)'));
        $this->assertStringNotContainsString('evil', \App\Support\Site\SiteView::tileSt('red; background: url(https://evil.test)'));
        $page = Page::where('section', 'site')->firstOrFail();
        $page->content_blocks = array_replace_recursive($page->content_blocks, ['hero' => ['color' => 'red;background:url(https://evil.test/x.png)']]);
        $page->save();
        auth()->logout();
        $this->get('/fr/services/sms')->assertOk()->assertDontSee('evil.test', false);
    }

    public function test_menu_requires_the_navigation_permission(): void
    {
        \App\Models\RoleProfile::updateOrCreate(['role' => User::ROLE_EDITOR], [
            'label' => 'Editor',
            'permissions' => array_values(array_diff(\App\Models\RoleProfile::defaultPermissionsFor(User::ROLE_EDITOR), [\App\Models\RoleProfile::PERMISSION_NAVIGATION_MANAGE])),
        ]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $menu = json_decode(file_get_contents(resource_path('site/menu.json')), true);

        $this->actingAs($editor)->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/_menu']))->assertForbidden();
        $this->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/_menu']), ['content_json' => json_encode(['menu' => $menu]), 'action' => 'publish'])->assertForbidden();
        $this->get(route('admin.site-pages.edit', ['locale' => 'fr', 'path' => '/services/sms']))->assertOk();
    }

    public function test_dangerous_links_and_seo_images_are_refused(): void
    {
        $url = route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']);
        $bad = $this->sms();
        $bad['hero']['cta1'][1] = "java\tscript:alert(1)";
        $this->actingAs($this->admin())->put($url, $this->payload($bad))->assertSessionHasErrors('content');

        $this->put($url, $this->payload($this->sms(), ['image' => '//evil.test/x.png']))->assertSessionHasErrors('image');
        $this->put($url, $this->payload($this->sms(), ['image' => '/img/cms/site/x.png']))->assertSessionHasNoErrors();
    }

    public function test_search_index_is_refreshed_after_publishing(): void
    {
        $this->assertNotEmpty(\App\Support\Site\SiteSearch::index('fr'));
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has('site-search-index:fr'));

        $this->actingAs($this->admin())->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($this->sms()))
            ->assertSessionHasNoErrors();

        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('site-search-index:fr'));
    }

    public function test_viewer_cannot_save_reset_or_restore(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($this->sms()));
        $revision = \App\Models\PageRevision::query()->firstOrFail();

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $this->actingAs($viewer)->put(route('admin.site-pages.update', ['locale' => 'fr', 'path' => '/services/sms']), $this->payload($this->sms()))->assertForbidden();
        $this->delete(route('admin.site-pages.reset', ['locale' => 'fr', 'path' => '/services/sms']))->assertForbidden();
        $this->post(route('admin.site-pages.restore', ['locale' => 'fr', 'revision' => $revision, 'path' => '/services/sms']))->assertForbidden();
    }
}
