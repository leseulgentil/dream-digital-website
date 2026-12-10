<?php

namespace Tests\Feature;

use App\Models\ServicePrice;
use Database\Seeders\CountrySeeder;
use Database\Seeders\ServicePriceSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Grille tarifaire publique (/tarifs/sms) alimentée par l'admin « Tarifs » (ServicePrice). */
class CorridorCardsDbTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_grid_renders_published_prices_from_db(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, ServicePriceSeeder::class]);

        $this->get('/fr/tarifs/sms')->assertOk()
            ->assertSee('Route prioritaire')
            ->assertSee('Corridor suivi')
            ->assertSee('SMS vers RDC')
            ->assertDontSee('[prix à valider]');
    }

    public function test_price_grid_renders_localized_status_en(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, ServicePriceSeeder::class]);

        $this->get('/en/pricing/sms')->assertOk()
            ->assertSee('Priority route')
            ->assertSee('Monitored corridor');
    }

    public function test_unpublished_price_is_not_rendered(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class, ServicePriceSeeder::class]);
        ServicePrice::query()->where('label_fr', 'SMS vers RDC')->update(['is_published' => false]);

        $this->get('/fr/tarifs/sms')->assertOk()->assertDontSee('SMS vers RDC');
    }

    public function test_grid_falls_back_to_design_rows_without_published_prices(): void
    {
        $this->seed([CountrySeeder::class, ServiceSeeder::class]);

        $this->get('/fr/tarifs/sms')->assertOk()->assertSee('Données de démonstration');
    }
}
