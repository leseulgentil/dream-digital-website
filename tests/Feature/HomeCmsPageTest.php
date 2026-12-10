<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeCmsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_cms_page_is_locale_scoped(): void
    {
        Page::create([
            'slug' => 'home',
            'section' => 'home',
            'locale' => 'fr',
            'title' => 'Titre accueil FR uniquement',
            'content_blocks' => ['lead' => 'Lead FR uniquement', 'sections' => []],
            'is_published' => true,
            'editorial_status' => Page::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('Titre accueil FR uniquement')
            ->assertDontSee('Lead FR uniquement');
    }

    public function test_admin_page_form_supports_home_section(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]));

        $this->get(route('admin.pages.create'))
            ->assertOk()
            ->assertSee('value="home"', false)
            ->assertSee('Page accueil');
    }
}
