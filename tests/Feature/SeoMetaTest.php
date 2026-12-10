<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_inner_page_sets_title_and_og_title(): void
    {
        $this->get('/fr/services/sms')
            ->assertOk()
            ->assertSee('<title>SMS — Dream Digital</title>', false)
            ->assertSee('<meta property="og:title" content="SMS — Dream Digital"', false);
    }

    public function test_inner_page_description_comes_from_hero_lead(): void
    {
        $this->get('/fr/couverture')
            ->assertOk()
            ->assertSee('<meta property="og:description" content="Une vue d’ensemble des destinations', false)
            ->assertSee('<meta name="description" content="Une vue d’ensemble des destinations', false);
    }

    public function test_legal_page_sets_og_type_article(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        $this->get('/fr/legal/mentions-legales')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article"', false);
    }

    public function test_canonical_url_matches_request_url(): void
    {
        $this->get('/fr/services')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://127.0.0.1:8888/fr/services"', false);
    }

    public function test_og_image_falls_back_to_brand_logo(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('logo-dd-icon.png', false);
    }

    public function test_twitter_card_present_with_summary_large_image(): void
    {
        $this->get('/fr/services')
            ->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary_large_image"', false)
            ->assertSee('<meta name="twitter:title"', false)
            ->assertSee('<meta name="twitter:description"', false);
    }

    public function test_og_locale_changes_with_route_locale(): void
    {
        $this->get('/fr')->assertOk()->assertSee('<meta property="og:locale" content="fr_FR"', false);
        $this->get('/en')->assertOk()->assertSee('<meta property="og:locale" content="en_US"', false);
    }

    public function test_robots_remains_noindex_when_indexable_disabled(): void
    {
        config(['dream-digital.launch.public_indexable' => false]);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow"', false);
    }

    public function test_search_page_is_never_indexed(): void
    {
        config(['dream-digital.launch.public_indexable' => true]);

        $this->get('/fr/recherche')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false);
    }
}
