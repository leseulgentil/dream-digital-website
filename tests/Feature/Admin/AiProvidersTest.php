<?php

namespace Tests\Feature\Admin;

use App\Models\AiProvider;
use App\Models\AiUsageSetting;
use App\Models\MediaAsset;
use App\Models\User;
use App\Support\PublicHttpsUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProvidersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.article_provider' => 'local', 'services.openai.api_key' => null]);
    }

    protected function tearDown(): void
    {
        MediaAsset::query()->pluck('path')->each(fn ($path) => File::delete(public_path(ltrim($path, '/'))));

        parent::tearDown();
    }

    public function test_api_key_is_encrypted_at_rest_and_never_shown(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.ai-providers.store'), [
            'name' => 'Claude production',
            'driver' => 'anthropic',
            'api_key' => 'sk-ant-secret-1234',
            'is_active' => '1',
        ])->assertRedirect(route('admin.ai-providers.index'));

        $raw = DB::table('ai_providers')->value('api_key');
        $this->assertStringNotContainsString('sk-ant-secret', $raw);
        $this->assertSame('sk-ant-secret-1234', AiProvider::query()->first()->api_key);

        $this->actingAs($admin)->get(route('admin.ai-providers.index'))
            ->assertOk()
            ->assertDontSee('sk-ant-secret-1234')
            ->assertDontSee('sk-…1234')
            ->assertSee('…1234');
    }

    public function test_blank_key_on_update_keeps_the_previous_key(): void
    {
        $provider = AiProvider::create(['name' => 'OpenAI', 'driver' => 'openai', 'api_key' => 'sk-old-9999', 'is_active' => true]);

        $this->actingAs(User::factory()->create())->put(route('admin.ai-providers.update', $provider), [
            'name' => 'OpenAI renommé',
            'driver' => 'openai',
            'api_key' => '',
            'is_active' => '1',
        ])->assertRedirect();

        $provider->refresh();
        $this->assertSame('OpenAI renommé', $provider->name);
        $this->assertSame('sk-old-9999', $provider->api_key);
    }

    public function test_article_generation_uses_the_provider_chosen_for_the_usage(): void
    {
        $provider = AiProvider::create(['name' => 'Claude', 'driver' => 'anthropic', 'api_key' => 'sk-ant-key', 'is_active' => true]);
        $this->actingAs(User::factory()->create())->put(route('admin.ai-usages.update'), [
            'usages' => ['article_generation' => ['provider_id' => $provider->id, 'model' => 'claude-sonnet-5-5']],
        ])->assertRedirect();

        Http::fake([
            'api.anthropic.com/v1/messages' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [['type' => 'text', 'text' => json_encode(['articles' => [[
                    'title' => 'Passerelle SMS pour les banques',
                    'slug' => 'passerelle-sms-banques',
                    'meta_description' => 'Comment fiabiliser les OTP bancaires.',
                    'lead' => 'Les OTP doivent arriver vite.',
                    'tags' => ['SMS', 'OTP', 'Banque'],
                    'meta_image_path' => 'https://images.unsplash.com/fake.jpg',
                    'image_alt' => 'Agence bancaire',
                    'image_prompt' => 'Editorial photo of a bank branch in Kinshasa',
                    'faq' => [['question' => 'Pourquoi ?', 'answer' => 'Parce que.']],
                    'sections' => [['heading' => 'Contexte', 'body' => 'Texte', 'body_html' => '<p>Texte</p>']],
                ]]])]],
            ]),
        ]);

        $this->postJson(route('admin.pages.generate-article'), ['idea' => 'SMS bancaires', 'locale' => 'fr', 'variants' => 1])
            ->assertOk()
            ->assertJsonPath('provider', 'anthropic')
            ->assertJsonPath('model', 'claude-sonnet-5-5')
            ->assertJsonPath('articles.0.title', 'Passerelle SMS pour les banques')
            ->assertJsonPath('articles.0.meta_image_path', '')
            ->assertJsonPath('articles.0.image_source_url', '')
            ->assertJsonPath('articles.0.image_prompt', 'Editorial photo of a bank branch in Kinshasa');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.anthropic.com/v1/messages'
            && $request->hasHeader('x-api-key', 'sk-ant-key')
            && data_get($request->data(), 'model') === 'claude-sonnet-5-5'
            && data_get($request->data(), 'output_config.format.type') === 'json_schema'
            && ! str_contains(json_encode(data_get($request->data(), 'output_config.format.schema')), 'minItems'));
    }

    public function test_local_generation_never_proposes_external_image_urls(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('admin.pages.generate-article'), ['idea' => 'eSIM voyage', 'locale' => 'fr', 'variants' => 2])
            ->assertOk()
            ->assertJsonPath('provider', 'local')
            ->assertJsonPath('articles.0.meta_image_path', '')
            ->assertJsonPath('articles.1.image_credit', '');
    }

    public function test_generated_image_lands_in_the_media_library(): void
    {
        $provider = AiProvider::create(['name' => 'OpenAI', 'driver' => 'openai', 'api_key' => 'sk-openai', 'is_active' => true]);
        AiUsageSetting::create(['usage' => 'image_generation', 'ai_provider_id' => $provider->id]);

        $png = base64_encode(file_get_contents(base_path('tests/fixtures/pixel.png')) ?: str_repeat('x', 200));
        Http::fake(['api.openai.com/v1/images/generations' => Http::response(['data' => [['b64_json' => $png]]])]);

        $response = $this->actingAs(User::factory()->create())->postJson(route('admin.pages.generate-image'), [
            'prompt' => 'Editorial photo of a network operations center in Lubumbashi',
            'alt' => 'Centre de supervision réseau',
            'name' => 'centre-supervision',
        ])->assertCreated();

        $this->assertSame('ai', $response->json('folder'));
        $this->assertStringContainsString('centre-supervision', $response->json('filename'));
        $this->assertFileExists(public_path(ltrim($response->json('path'), '/')));
        $this->assertStringContainsString('Image générée par IA', MediaAsset::query()->first()->credit);

        Http::assertSent(fn ($request) => data_get($request->data(), 'model') === 'gpt-image-1'
            && data_get($request->data(), 'size') === '1536x1024');
    }

    public function test_image_generation_without_provider_returns_a_clear_error(): void
    {
        $this->actingAs(User::factory()->create())->postJson(route('admin.pages.generate-image'), [
            'prompt' => 'Editorial photo of a call center',
        ])->assertStatus(502)->assertJsonFragment(['message' => 'La génération d’image a échoué : Aucun fournisseur d’images n’est configuré (Admin > Fournisseurs IA).']);
    }

    public function test_text_only_provider_cannot_be_assigned_to_images(): void
    {
        $provider = AiProvider::create(['name' => 'Mistral', 'driver' => 'mistral', 'api_key' => 'k', 'is_active' => true]);

        $this->actingAs(User::factory()->create())->put(route('admin.ai-usages.update'), [
            'usages' => ['image_generation' => ['provider_id' => $provider->id]],
        ])->assertSessionHasErrors('usages.image_generation.provider_id');
    }

    public function test_connection_test_records_the_result(): void
    {
        $provider = AiProvider::create(['name' => 'Gemini', 'driver' => 'gemini', 'api_key' => 'g-key', 'is_active' => true]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'API key not valid']], 400)]);

        $this->actingAs(User::factory()->create())->post(route('admin.ai-providers.test', $provider))->assertSessionHas('error');

        $provider->refresh();
        $this->assertFalse($provider->last_test_ok);
        $this->assertStringContainsString('API key not valid', $provider->last_test_message);
    }

    public function test_editor_cannot_manage_providers(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.ai-providers.index'))
            ->assertForbidden();
    }

    public function test_masked_key_hides_the_prefix_of_short_keys(): void
    {
        $this->assertSame('…5678', (new AiProvider(['api_key' => 'abcd-12345678']))->maskedKey());
        $this->assertSame('sk-…wxyz', (new AiProvider(['api_key' => 'sk-proj-abcdefghijklmnopqrstuvwxyz']))->maskedKey());
    }

    public function test_gemini_ping_sends_the_key_in_a_header_and_never_stores_it(): void
    {
        $provider = AiProvider::create(['name' => 'Gemini', 'driver' => 'gemini', 'api_key' => 'g-secret-key-0001', 'is_active' => true]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Invalid key g-secret-key-0001']], 400)]);

        $this->actingAs(User::factory()->create())->post(route('admin.ai-providers.test', $provider))->assertSessionHas('error');

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'g-secret-key-0001')
            && ! str_contains($request->url(), 'g-secret-key-0001'));
        $provider->refresh();
        $this->assertStringNotContainsString('g-secret-key-0001', $provider->last_test_message);
        $this->assertStringContainsString('***', $provider->last_test_message);
    }

    public function test_redirect_from_provider_counts_as_a_failure(): void
    {
        $provider = AiProvider::create(['name' => 'OpenAI', 'driver' => 'openai', 'api_key' => 'sk-redirect', 'is_active' => true]);
        Http::fake(['api.openai.com/*' => Http::response('', 302, ['Location' => 'https://evil.test/collect'])]);

        $this->actingAs(User::factory()->create())->post(route('admin.ai-providers.test', $provider))->assertSessionHas('error');

        Http::assertSentCount(1);
        $this->assertFalse($provider->fresh()->last_test_ok);
    }

    public function test_base_url_is_only_kept_for_openai_compatible_and_must_be_public(): void
    {
        $admin = User::factory()->create();
        $this->partialMock(PublicHttpsUrl::class, fn ($mock) => $mock->shouldReceive('resolve')->andReturnUsing(
            fn (string $host) => $host === 'internal.example.test' ? ['10.0.0.5'] : ['203.0.113.10', '93.184.216.34'],
        ));

        $this->actingAs($admin)->post(route('admin.ai-providers.store'), [
            'name' => 'OpenAI', 'driver' => 'openai', 'api_key' => 'sk-a', 'base_url' => 'https://evil.test/v1', 'is_active' => '1',
        ])->assertRedirect(route('admin.ai-providers.index'));
        $this->assertNull(AiProvider::query()->where('name', 'OpenAI')->value('base_url'));

        foreach (['https://localhost/v1', 'https://127.0.0.1/v1', 'https://[::1]/v1', 'https://169.254.169.254/latest', 'http://api.example.org/v1', 'https://internal.example.test/v1'] as $url) {
            $this->actingAs($admin)->post(route('admin.ai-providers.store'), [
                'name' => 'Compat', 'driver' => 'openai_compatible', 'api_key' => 'k', 'text_model' => 'm', 'base_url' => $url,
            ])->assertSessionHasErrors('base_url');
        }

        $this->actingAs($admin)->post(route('admin.ai-providers.store'), [
            'name' => 'Compat', 'driver' => 'openai_compatible', 'api_key' => 'k', 'text_model' => 'm', 'base_url' => 'https://api.example.org/v1/',
        ])->assertSessionHasNoErrors();
        $this->assertSame('https://api.example.org/v1', AiProvider::query()->where('name', 'Compat')->value('base_url'));
    }

    public function test_changing_driver_or_base_url_requires_the_key_again(): void
    {
        $admin = User::factory()->create();
        $this->partialMock(PublicHttpsUrl::class, fn ($mock) => $mock->shouldReceive('resolve')->andReturn(['93.184.216.34']));
        $provider = AiProvider::create(['name' => 'Compat', 'driver' => 'openai_compatible', 'base_url' => 'https://api.example.org/v1', 'text_model' => 'm', 'api_key' => 'sk-stored', 'is_active' => true]);

        $this->actingAs($admin)->put(route('admin.ai-providers.update', $provider), [
            'name' => 'Compat', 'driver' => 'openai_compatible', 'base_url' => 'https://attacker.example.net/v1', 'text_model' => 'm', 'api_key' => '',
        ])->assertSessionHasErrors('api_key');

        $this->actingAs($admin)->put(route('admin.ai-providers.update', $provider), [
            'name' => 'Compat', 'driver' => 'openai', 'api_key' => '',
        ])->assertSessionHasErrors('api_key');

        $this->assertSame('https://api.example.org/v1', $provider->fresh()->base_url);
        $this->assertSame('sk-stored', $provider->fresh()->api_key);

        $this->actingAs($admin)->put(route('admin.ai-providers.update', $provider), [
            'name' => 'Compat renommé', 'driver' => 'openai_compatible', 'base_url' => 'https://api.example.org/v1', 'text_model' => 'm', 'api_key' => '',
        ])->assertSessionHasNoErrors();
    }

    public function test_generated_image_must_be_a_real_image_and_takes_its_real_extension(): void
    {
        $provider = AiProvider::create(['name' => 'Gemini', 'driver' => 'gemini', 'api_key' => 'g-key', 'is_active' => true]);
        AiUsageSetting::create(['usage' => 'image_generation', 'ai_provider_id' => $provider->id]);
        $admin = User::factory()->create();

        $part = fn (string $data, string $mime) => ['candidates' => [['content' => ['parts' => [['inlineData' => ['mimeType' => $mime, 'data' => $data]]]]]]];
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push($part(base64_encode('<svg xmlns="http://www.w3.org/2000/svg"></svg>'), 'image/png'))
            ->push($part('###pas du base64###', 'image/png'))
            ->push($part(base64_encode(file_get_contents(base_path('tests/fixtures/pixel.png'))), 'image/jpeg'));

        $this->actingAs($admin)->postJson(route('admin.pages.generate-image'), ['prompt' => 'Editorial photo of a data center'])->assertStatus(502);
        $this->actingAs($admin)->postJson(route('admin.pages.generate-image'), ['prompt' => 'Editorial photo of a data center'])->assertStatus(502);
        $this->assertSame(0, MediaAsset::query()->count());

        $response = $this->actingAs($admin)->postJson(route('admin.pages.generate-image'), ['prompt' => 'Editorial photo of a data center'])->assertCreated();
        $this->assertStringEndsWith('.png', $response->json('path'));
    }

    public function test_anthropic_article_generation_leaves_room_for_thinking(): void
    {
        $provider = AiProvider::create(['name' => 'Claude', 'driver' => 'anthropic', 'api_key' => 'sk-ant-key', 'is_active' => true]);
        AiUsageSetting::create(['usage' => 'article_generation', 'ai_provider_id' => $provider->id]);
        Http::fake(['api.anthropic.com/v1/messages' => Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"articles":[]}']]])]);

        $this->actingAs(User::factory()->create())->postJson(route('admin.pages.generate-article'), ['idea' => 'SMS bancaires', 'locale' => 'fr', 'variants' => 1]);

        Http::assertSent(fn ($request) => data_get($request->data(), 'max_tokens') === 16000);
    }

    public function test_usages_are_not_partially_saved_when_one_is_invalid(): void
    {
        $text = AiProvider::create(['name' => 'Mistral', 'driver' => 'mistral', 'api_key' => 'k', 'is_active' => true]);

        $this->actingAs(User::factory()->create())->put(route('admin.ai-usages.update'), [
            'usages' => [
                'article_generation' => ['provider_id' => $text->id],
                'image_generation' => ['provider_id' => $text->id],
            ],
        ])->assertSessionHasErrors('usages.image_generation.provider_id');

        $this->assertSame(0, AiUsageSetting::query()->count());
    }
}
