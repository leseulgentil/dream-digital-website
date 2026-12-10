<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\BlogContentSeeder;
use Database\Seeders\LegalPageSeeder;
use Database\Seeders\MarketingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicQaSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_surfaces_render_without_template_residue(): void
    {
        $this->seed([
            LegalPageSeeder::class,
            MarketingPageSeeder::class,
            BlogContentSeeder::class,
        ]);

        $blogSlug = Page::published()
            ->where('section', 'blog')
            ->where('locale', 'fr')
            ->value('slug');

        $paths = [
            '/fr',
            '/en',
            '/fr/services',
            '/fr/services/sms',
            '/fr/developpeurs/api',
            '/fr/entreprises',
            '/fr/couverture',
            '/fr/tarifs',
            '/fr/a-propos',
            '/fr/contact',
            '/fr/ressources/blog',
            "/fr/ressources/blog/{$blogSlug}",
            '/fr/legal/mentions-legales',
            '/fr/legal/conditions-utilisation',
            '/fr/legal/confidentialite',
        ];

        foreach ($paths as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('Sneat', false)
                ->assertDontSee('Pixinvent', false)
                ->assertDontSee('ThemeSelection', false);
        }
    }
}
