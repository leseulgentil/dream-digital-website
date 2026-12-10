<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontPerformanceAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_pages_load_only_the_new_design_bundle(): void
    {
        $content = $this->get('/fr/services/sms')->assertOk()->getContent();

        $this->assertStringContainsString('build/assets/site-', $content);
        $this->assertStringNotContainsString('front-pages-landing', $content);
        $this->assertStringNotContainsString('family=Inter', $content);
    }

    public function test_home_loads_fonts_once(): void
    {
        $content = $this->get('/fr')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'fonts.googleapis.com/css2'));
    }
}
