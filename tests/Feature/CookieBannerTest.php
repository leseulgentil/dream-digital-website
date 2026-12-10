<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bandeau cookies du nouveau design (partial site.partials.cookie-banner, piloté par site.js). */
class CookieBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cookie_banner_rendered_on_fr_home(): void
    {
        $this->get('/fr')->assertOk()
            ->assertSee('data-cookie-banner', false)
            ->assertSee('data-cookie-choice="accepted"', false)
            ->assertSee('data-cookie-choice="refused"', false);
    }

    public function test_cookie_banner_has_french_and_english_copy(): void
    {
        $this->get('/fr')->assertOk()->assertSee('cookies techniques')->assertSee('Accepter')->assertSee('Refuser');
        $this->get('/en')->assertOk()->assertSee('technical cookies')->assertSee('Accept')->assertSee('Refuse');
    }

    public function test_cookie_banner_links_to_cookie_policy_only_once_published(): void
    {
        $this->get('/fr')->assertOk()->assertDontSee('/fr/legal/cookies', false);

        \App\Models\Page::create([
            'slug' => 'cookies', 'section' => 'legal', 'country_id' => null, 'locale' => 'fr',
            'title' => 'Cookies', 'content_blocks' => ['sections' => [['heading' => 'H', 'body' => '<p>B</p>']]],
            'is_published' => true, 'published_at' => now(),
        ]);

        $this->get('/fr')->assertOk()->assertSee('/fr/legal/cookies', false);
        $this->get('/en')->assertOk()->assertSee('/en/legal/cookies', false);
    }

    public function test_cookie_banner_starts_hidden_for_js_to_unhide(): void
    {
        $html = $this->get('/fr')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="site-cookie[^"]*" data-cookie-banner[^>]* hidden>/', $html);
    }

    public function test_cookie_banner_and_settings_button_on_every_public_page(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        foreach (['/fr', '/fr/services/sms', '/fr/legal/mentions-legales', '/en/pricing'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-cookie-banner', false)
                ->assertSee('data-cookie-settings', false)
                ->assertSee('build/assets/site-', false);
        }
    }
}
