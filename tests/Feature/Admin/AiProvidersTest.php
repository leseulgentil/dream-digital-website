<?php

namespace Tests\Feature\Admin;

use App\Models\AiProvider;
use App\Models\AiUsageSetting;
use App\Models\MediaAsset;
use App\Models\User;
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
            ->assertSee('sk-…1234');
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
}
