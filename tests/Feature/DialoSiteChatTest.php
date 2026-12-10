<?php

namespace Tests\Feature;

use App\Models\AiChatSetting;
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
        AiChatSetting::current()->update(['enabled' => true]);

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
        AiChatSetting::current()->update(['enabled' => true]);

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

    public function test_legacy_ai_chat_endpoints_return_404_with_dialo(): void
    {
        $this->configureDialo();
        AiChatSetting::current()->update(['enabled' => true]);

        $this->postJson(route('front.ai-chat.message'), ['message' => 'Bonjour', 'locale' => 'fr'])
            ->assertNotFound();
        $this->postJson(route('front.ai-chat.lead'), ['locale' => 'fr', 'email' => 'exemple@exemple.test'])
            ->assertNotFound();

        $this->assertDatabaseCount('ai_chat_sessions', 0);
    }
}
