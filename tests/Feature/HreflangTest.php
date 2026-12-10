<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HreflangTest extends TestCase
{
    use RefreshDatabase;

    public function test_fr_home_renders_hreflang_alternates(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('hreflang="fr" href="http://127.0.0.1:8888/fr"', false)
            ->assertSee('hreflang="en" href="http://127.0.0.1:8888/en"', false)
            ->assertSee('hreflang="x-default" href="http://127.0.0.1:8888/fr"', false);
    }

    public function test_inner_page_alternates_use_translated_segments(): void
    {
        $this->get('/en/carriers/numbering')
            ->assertOk()
            ->assertSee('hreflang="fr" href="http://127.0.0.1:8888/fr/operateurs/numerotation"', false)
            ->assertSee('hreflang="en" href="http://127.0.0.1:8888/en/carriers/numbering"', false);
    }

    public function test_legal_page_renders_hreflang_with_full_path(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        $this->get('/fr/legal/mentions-legales')
            ->assertOk()
            ->assertSee('hreflang="fr" href="http://127.0.0.1:8888/fr/legal/mentions-legales"', false)
            ->assertSee('hreflang="en" href="http://127.0.0.1:8888/en/legal/legal-notice"', false);
    }

    public function test_not_found_page_has_no_alternates(): void
    {
        $this->get('/fr/page-qui-nexiste-pas')
            ->assertNotFound()
            ->assertDontSee('rel="alternate" hreflang', false);
    }

    public function test_login_page_does_not_render_hreflang(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('rel="alternate" hreflang', false);
    }
}
