<?php

namespace Tests\Feature\Admin;

use App\Models\CompanyProfile;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\SiteImage;
use App\Models\User;
use App\Services\Cms\MediaLibrary;
use App\Services\Cms\PageContentNormalizer;
use App\Support\SiteImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        MediaAsset::query()->pluck('path')->each(fn ($path) => File::delete(public_path(ltrim($path, '/'))));
        SiteImages::flush();

        parent::tearDown();
    }

    public function test_upload_returns_media_and_library_lists_it(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->postJson(route('admin.media.store'), [
            'image' => UploadedFile::fake()->image('Bannière accueil.png', 1200, 600),
            'alt_text' => 'Équipe Dream Digital',
            'folder' => 'site',
        ])->assertCreated();

        $this->assertStringStartsWith('/img/cms/pages/', $response->json('path'));
        $this->assertStringContainsString('banniere-accueil', $response->json('filename'));
        $this->assertSame('site', $response->json('folder'));
        $this->assertFileExists(public_path(ltrim($response->json('path'), '/')));

        $this->actingAs($admin)->getJson(route('admin.media.library', ['q' => 'Équipe']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.alt_text', 'Équipe Dream Digital')
            ->assertJsonPath('data.0.width', 1200);

        $this->actingAs($admin)->getJson(route('admin.media.library', ['folder' => 'blog']))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_replacing_an_image_updates_every_page_and_site_image_using_it(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $library = app(MediaLibrary::class);
        $asset = $library->store(UploadedFile::fake()->image('hero.jpg', 800, 400), ['alt_text' => 'Hero']);
        $oldPath = $asset->path;

        $page = Page::create([
            'slug' => 'sms', 'section' => 'product', 'locale' => 'fr', 'title' => 'SMS',
            'meta_image_path' => $oldPath,
            'content_blocks' => [
                'hero_image_path' => $oldPath,
                'sections' => [['heading' => 'A', 'body' => 'x', 'body_html' => '<p><img src="' . $oldPath . '" alt=""></p>']],
            ],
            'is_published' => true,
        ]);
        $slot = SiteImage::create(['key' => 'home.hero', 'label' => 'Accueil', 'media_asset_id' => $asset->id]);

        $this->post(route('admin.media.replace', $asset), [
            'image' => UploadedFile::fake()->image('hero-v2.webp', 1600, 800),
        ])->assertRedirect(route('admin.media.index'));

        $asset->refresh();
        $page->refresh();

        $this->assertNotSame($oldPath, $asset->path);
        $this->assertSame(1600, $asset->width);
        $this->assertFileDoesNotExist(public_path(ltrim($oldPath, '/')));
        $this->assertSame($asset->path, $page->meta_image_path);
        $this->assertSame($asset->path, $page->content_blocks['hero_image_path']);
        $this->assertStringContainsString($asset->path, $page->content_blocks['sections'][0]['body_html']);
        $this->assertSame($asset->path, $slot->fresh()->currentPath());
        $this->assertSame(asset(ltrim($asset->path, '/')), SiteImages::url('home.hero', '/img/default.jpg'));
    }

    public function test_used_media_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $asset = app(MediaLibrary::class)->store(UploadedFile::fake()->image('logo.png'));
        SiteImage::create(['key' => 'partners.telna.logo', 'media_asset_id' => $asset->id]);

        $this->delete(route('admin.media.destroy', $asset))->assertSessionHas('error');
        $this->assertModelExists($asset);
    }

    public function test_unknown_site_image_key_is_registered_with_its_default(): void
    {
        $this->assertSame(asset('img/site/hero.webp'), SiteImages::url('home.hero', '/img/site/hero.webp', 'Accueil · visuel principal'));

        $slot = SiteImage::query()->where('key', 'home.hero')->firstOrFail();
        $this->assertSame('/img/site/hero.webp', $slot->default_path);
        $this->assertSame('home', $slot->group);
        $this->assertSame('Accueil · visuel principal', $slot->label);
        $this->assertSame('Texte', SiteImages::alt('home.hero', 'fr', 'Texte'));
    }

    public function test_admin_can_swap_and_reset_a_site_image(): void
    {
        $admin = User::factory()->create();
        $slot = SiteImage::create(['key' => 'home.hero', 'label' => 'Accueil', 'default_path' => '/img/site/hero.webp']);

        $this->actingAs($admin)->get(route('admin.site-images.index'))->assertOk()->assertSee('home.hero');

        $this->actingAs($admin)->put(route('admin.site-images.update', $slot), [
            'image' => UploadedFile::fake()->image('nouveau-hero.jpg', 1400, 700),
            'alt_fr' => 'Nouveau visuel',
            'alt_en' => 'New visual',
        ])->assertRedirect();

        $slot->refresh();
        $this->assertTrue($slot->isCustomized());
        $this->assertSame('site', $slot->media->folder);
        $this->assertSame('New visual', SiteImages::alt('home.hero', 'en'));
        $this->assertStringContainsString('/img/cms/pages/', SiteImages::url('home.hero', '/img/site/hero.webp'));

        $this->actingAs($admin)->post(route('admin.site-images.reset', $slot))->assertRedirect();
        $this->assertSame(asset('img/site/hero.webp'), SiteImages::url('home.hero', '/img/site/hero.webp'));
    }

    public function test_site_image_rejects_a_path_outside_the_library(): void
    {
        $admin = User::factory()->create();
        $slot = SiteImage::create(['key' => 'home.hero', 'default_path' => '/img/site/hero.webp']);

        $this->actingAs($admin)->put(route('admin.site-images.update', $slot), ['image_path' => 'https://evil.test/x.jpg'])
            ->assertSessionHasErrors('image_path');
        $this->assertNull($slot->fresh()->media_asset_id);
    }

    public function test_viewer_cannot_use_media_library(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $this->actingAs($viewer)->getJson(route('admin.media.library'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.site-images.index'))->assertForbidden();
    }

    public function test_sections_keep_library_images_and_drop_foreign_ones(): void
    {
        $sections = app(PageContentNormalizer::class)->normalizeSections([
            ['heading' => 'Avec image', 'body' => 'Texte', 'image_path' => '/img/cms/pages/a.jpg', 'image_alt' => 'Alt <b>gras</b>'],
            ['heading' => 'Image externe', 'body' => 'Texte', 'image_path' => 'https://evil.test/x.jpg'],
            ['heading' => '', 'body' => '', 'image_path' => '/img/cms/pages/../../.env'],
        ]);

        $this->assertCount(2, $sections);
        $this->assertSame('/img/cms/pages/a.jpg', $sections[0]['image_path']);
        $this->assertSame('Alt gras', $sections[0]['image_alt']);
        $this->assertArrayNotHasKey('image_path', $sections[1]);
    }

    public function test_media_used_as_profile_og_image_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $asset = app(MediaLibrary::class)->store(UploadedFile::fake()->image('og.png'));
        CompanyProfile::create(['country_code' => 'cd', 'locale' => 'fr', 'company_name' => 'DD', 'og_image_path' => $asset->path]);

        $this->assertSame(1, app(MediaLibrary::class)->usage($asset)['total']);
        $this->delete(route('admin.media.destroy', $asset))->assertSessionHas('error');
        $this->assertModelExists($asset);
    }

    public function test_replacing_an_image_rewrites_page_revisions(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $library = app(MediaLibrary::class);
        $asset = $library->store(UploadedFile::fake()->image('rev.jpg'));
        $oldPath = $asset->path;
        $page = Page::create(['slug' => 'rev', 'section' => 'product', 'locale' => 'fr', 'title' => 'Rev', 'is_published' => false]);
        DB::table('page_revisions')->insert([
            'page_id' => $page->id, 'slug' => 'rev', 'section' => 'product', 'locale' => 'fr', 'title' => 'Rev',
            'meta_image_path' => $oldPath, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $library->replace($asset, UploadedFile::fake()->image('rev-v2.jpg'));

        $this->assertSame($asset->fresh()->path, DB::table('page_revisions')->value('meta_image_path'));
    }

    public function test_upload_accepts_avif_and_rejects_svg(): void
    {
        $admin = User::factory()->create();
        $avif = "\x00\x00\x00\x1cftypavif\x00\x00\x00\x00avifmif1miaf" . str_repeat("\x00", 64);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs($admin)->postJson(route('admin.media.store'), ['image' => $this->realUpload('photo.avif', $avif)])
            ->assertCreated()
            ->assertJsonPath('path', fn (string $path) => str_ends_with($path, '.avif'));

        $this->actingAs($admin)->postJson(route('admin.media.store'), ['image' => $this->realUpload('logo.svg', $svg)])
            ->assertJsonValidationErrors('image');
        $this->actingAs($admin)->postJson(route('admin.media.store'), ['image' => $this->realUpload('logo.png', $svg)])
            ->assertJsonValidationErrors('image');
    }

    /**
     * Fichier téléversé dont le type est détecté à partir du contenu (et non du nom, comme UploadedFile::fake()).
     */
    private function realUpload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_updating_alt_text_flushes_site_images_cache(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $asset = app(MediaLibrary::class)->store(UploadedFile::fake()->image('alt.jpg'), ['alt_text' => 'Ancien']);
        SiteImage::create(['key' => 'home.alt', 'media_asset_id' => $asset->id]);
        $this->assertSame('Ancien', SiteImages::alt('home.alt', 'fr'));

        $this->put(route('admin.media.update', $asset), ['alt_text' => 'Nouveau'])->assertRedirect();

        $this->assertSame('Nouveau', SiteImages::alt('home.alt', 'fr'));
    }

    public function test_media_index_paginates_and_lists_usage(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $asset = app(MediaLibrary::class)->store(UploadedFile::fake()->image('used.jpg'));
        SiteImage::create(['key' => 'home.used', 'label' => 'Visuel utilisé', 'media_asset_id' => $asset->id]);
        CompanyProfile::create(['country_code' => 'cd', 'locale' => 'fr', 'company_name' => 'Profil RDC', 'og_image_path' => $asset->path]);

        $response = $this->get(route('admin.media.index'))->assertOk()->assertSee('Visuel utilisé')->assertSee('Profil RDC');
        $this->assertInstanceOf(\Illuminate\Contracts\Pagination\LengthAwarePaginator::class, $response->viewData('media'));
    }

    public function test_image_picker_offers_folder_filter(): void
    {
        $admin = User::factory()->create();
        SiteImage::create(['key' => 'home.hero', 'default_path' => '/img/site/hero.webp']);

        $this->actingAs($admin)->get(route('admin.site-images.index'))
            ->assertOk()
            ->assertSee('data-dd-media-folder', false)
            ->assertSee("url.searchParams.set('folder', folderSelect.value)", false);
    }
}
