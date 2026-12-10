<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class I18nContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_page_renders_english_content(): void
    {
        $this->get('/en/services/sms')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Business SMS, OTP and campaigns', false)
            ->assertDontSee('SMS professionnels, OTP et campagnes', false);
    }

    public function test_fr_page_keeps_french_content(): void
    {
        $this->get('/fr/services/sms')
            ->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('SMS professionnels, OTP et campagnes', false);
    }

    public function test_untranslated_en_page_falls_back_to_french_and_says_so(): void
    {
        // Tant que la traduction n'existe pas, le contenu FR est servi avec lang="fr".
        $this->get('/en/carriers')
            ->assertOk()
            ->assertSee('<html lang="fr">', false);
    }

    public function test_en_menu_is_english(): void
    {
        $this->get('/en/services')
            ->assertOk()
            ->assertSee('href="http://127.0.0.1:8888/en/carriers', false);
    }
}
