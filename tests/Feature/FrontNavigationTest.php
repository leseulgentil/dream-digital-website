<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Site\SiteMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu public du nouveau design (méga-menu MENU2) : contenu de la maquette par
 * défaut, remplaçable par un menu publié depuis l'admin (section « site », slug « /_menu »).
 */
class FrontNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_main_menu_exposes_blog_link(): void
    {
        $html = $this->get('/fr')->assertOk()->getContent();

        $this->assertStringContainsString('data-site-header', $html);
        $this->assertStringContainsString('/fr/ressources/blog', $html);
    }

    public function test_admin_published_menu_replaces_design_menu(): void
    {
        $menu = json_decode((string) file_get_contents(resource_path('site/menu.json')), true);
        $menu[0]['label'] = 'Accueil admin';

        Page::query()->create([
            'section' => 'site', 'slug' => SiteMenu::ADMIN_SLUG, 'locale' => 'fr', 'title' => 'Menu principal',
            'is_published' => true, 'published_at' => now(), 'content_blocks' => ['menu' => $menu],
        ]);

        $this->get('/fr')->assertOk()->assertSee('Accueil admin');
    }
}
