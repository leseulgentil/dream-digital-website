<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\MarketingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingPagesDbTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketing_seeder_populates_14_rows(): void
    {
        $this->seed(MarketingPageSeeder::class);

        $this->assertSame(14, Page::where('section', 'marketing')->count());
        $this->assertSame(7, Page::where('section', 'marketing')->where('locale', 'fr')->count());
        $this->assertSame(7, Page::where('section', 'marketing')->where('locale', 'en')->count());

        foreach (['products', 'developers', 'solutions', 'coverage', 'pricing', 'company', 'contact'] as $slug) {
            $this->assertNotNull(
                Page::where('section', 'marketing')->where('slug', $slug)->where('locale', 'fr')->first(),
                "Missing FR row for slug=$slug",
            );
            $this->assertNotNull(
                Page::where('section', 'marketing')->where('slug', $slug)->where('locale', 'en')->first(),
                "Missing EN row for slug=$slug",
            );
        }
    }

    public function test_unknown_marketing_slug_returns_404(): void
    {
        $this->get('/fr/inconnue')->assertNotFound();
    }
}
