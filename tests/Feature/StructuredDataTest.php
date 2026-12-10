<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_json_ld_present_on_localized_pages(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"name":"Dream Digital"', false)
            ->assertSee('"email":"sales@dream-digital.info"', false);
    }

    public function test_organization_json_ld_includes_offices(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('"addressLocality":"Kinshasa"', false)
            ->assertSee('"addressCountry":"CD"', false);
    }

    public function test_organization_not_rendered_on_non_localized_pages(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('"@type":"Organization"', false);
    }

    public function test_breadcrumb_json_ld_on_inner_page_has_3_levels(): void
    {
        $this->get('/fr/services/sms')
            ->assertOk()
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"name":"Accueil"', false)
            ->assertSee('"position":3', false)
            ->assertSee('"name":"Services"', false);
    }

    public function test_breadcrumb_json_ld_on_legal_page(): void
    {
        $this->seed(\Database\Seeders\LegalPageSeeder::class);

        $this->get('/fr/legal/confidentialite')
            ->assertOk()
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"name":"Informations légales"', false)
            ->assertSee('"name":"Politique de confidentialite et cookies"', false);
    }

    public function test_breadcrumb_en_uses_english_labels(): void
    {
        $this->get('/en/services/sms')
            ->assertOk()
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"name":"Home"', false);
    }
}
