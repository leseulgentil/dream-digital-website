<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DialoSiteChatTest extends TestCase
{
    use RefreshDatabase;

    private function configureDialo(): void
    {
        config([
            'dream-digital.chat.provider' => 'dialo',
            'dream-digital.chat.dialo.script_url' => 'https://cdn.dialo.test/chat.js',
            'dream-digital.chat.dialo.site_key' => 'pk_test_123',
            'dream-digital.chat.dialo.csp' => [
                'script-src' => [],
                'connect-src' => ['https://chat.dialo.test', 'wss://chat.dialo.test'],
                'frame-src' => ['https://chat.dialo.test'],
                'img-src' => [],
            ],
        ]);
    }

    public function test_dialo_snippet_replaces_local_assistant_on_public_pages(): void
    {
        $this->configureDialo();

        $this->get('/fr/contact')
            ->assertOk()
            ->assertSee('<script async src="https://cdn.dialo.test/chat.js" data-site="pk_test_123"></script>', false)
            ->assertDontSee('dd-ai-chat-widget', false);
    }

    public function test_csp_allows_dialo_hosts_only_when_enabled(): void
    {
        $this->configureDialo();

        $headers = $this->get('/fr/contact')->headers;
        $csp = (string) ($headers->get('Content-Security-Policy') ?? $headers->get('Content-Security-Policy-Report-Only'));

        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' https://cdn.dialo.test", $csp);
        $this->assertStringContainsString("connect-src 'self' https://chat.dialo.test wss://chat.dialo.test", $csp);
        $this->assertStringContainsString("frame-src 'self' https://chat.dialo.test", $csp);
    }

    public function test_nothing_is_injected_without_site_key(): void
    {
        config([
            'dream-digital.chat.provider' => 'dialo',
            'dream-digital.chat.dialo.script_url' => 'https://cdn.dialo.test/chat.js',
            'dream-digital.chat.dialo.site_key' => null,
        ]);

        $response = $this->get('/fr/contact')->assertOk()
            ->assertDontSee('cdn.dialo.test', false)
            ->assertDontSee('dd-ai-chat-widget', false);

        $csp = $response->headers->get('Content-Security-Policy') ?? $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertStringNotContainsString('dialo', (string) $csp);
    }

    public function test_non_https_script_url_is_refused(): void
    {
        config([
            'dream-digital.chat.provider' => 'dialo',
            'dream-digital.chat.dialo.script_url' => 'http://cdn.dialo.test/chat.js',
            'dream-digital.chat.dialo.site_key' => 'pk_test_123',
        ]);

        $this->get('/fr/contact')->assertOk()->assertDontSee('cdn.dialo.test', false);
    }

    public function test_admin_settings_override_env_and_inject_dialo(): void
    {
        config(['dream-digital.chat.provider' => 'none', 'dream-digital.chat.dialo.script_url' => null, 'dream-digital.chat.dialo.site_key' => null]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.site-chat.update'), [
            'provider' => 'dialo',
            'script_url' => 'https://cdn.dialo.test/chat.js',
            'site_key' => 'pk_live_42',
            'csp' => ['connect-src' => 'https://chat.dialo.test, wss://chat.dialo.test', 'frame-src' => 'https://chat.dialo.test'],
        ])->assertRedirect(route('admin.site-chat.edit'))->assertSessionHasNoErrors();

        $this->assertSame('pk_live_42', SiteSettings::get('chat.dialo.site_key'));
        $this->actingAs($admin)->get(route('admin.site-chat.edit'))->assertOk()->assertSee('Actif');

        auth()->logout();
        $response = $this->get('/fr/contact')->assertOk()
            ->assertSee('<script async src="https://cdn.dialo.test/chat.js" data-site="pk_live_42"></script>', false);
        $csp = (string) ($response->headers->get('Content-Security-Policy') ?? $response->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertStringContainsString('wss://chat.dialo.test', $csp);

        $this->actingAs($admin)->put(route('admin.site-chat.update'), ['provider' => 'none'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/fr/contact')->assertOk()->assertDontSee('cdn.dialo.test', false);
    }

    public function test_admin_settings_refuse_unsafe_values(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.site-chat.update'), [
            'provider' => 'dialo', 'script_url' => 'http://cdn.dialo.test/chat.js', 'site_key' => 'pk',
        ])->assertSessionHasErrors('script_url');

        $this->put(route('admin.site-chat.update'), [
            'provider' => 'dialo', 'script_url' => 'https://cdn.dialo.test/chat.js', 'site_key' => 'pk"><script>',
        ])->assertSessionHasErrors('site_key');

        $this->put(route('admin.site-chat.update'), [
            'provider' => 'dialo', 'script_url' => 'https://cdn.dialo.test/chat.js', 'site_key' => 'pk',
            'csp' => ['script-src' => "https://ok.test, 'unsafe-eval'"],
        ])->assertSessionHasErrors('csp.script-src');

        $this->assertNull(SiteSettings::get('chat.dialo.site_key'));
    }

    public function test_only_owner_and_admin_manage_the_chat(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.site-chat.edit'))->assertForbidden();
    }
}
