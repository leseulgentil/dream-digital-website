<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // « / » choisit la langue du navigateur (voir SitePostLaunchFixesTest).
        $response = $this->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9'])->get('/');

        $response->assertRedirect('/fr');
    }

    #[DataProvider('publicPageProvider')]
    public function test_public_marketing_pages_return_successful_response(string $uri): void
    {
        $this->get($uri)->assertStatus(200);
    }

    public static function publicPageProvider(): array
    {
        return [
            ['/fr'],
            ['/fr/services'],
            ['/fr/services/sms'],
            ['/fr/developpeurs/api'],
            ['/fr/entreprises'],
            ['/fr/couverture'],
            ['/fr/tarifs'],
            ['/fr/a-propos'],
            ['/fr/contact'],
        ];
    }
}
