<?php

namespace App\Services\Ai\Gateway;

use App\Models\AiProvider;
use App\Models\AiUsageSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Choisit le fournisseur IA configuré pour un usage.
 *
 * Ordre : réglage de l'usage dans l'admin (Admin > Fournisseurs IA),
 * sinon configuration historique .env (OPENAI_API_KEY + DD_ARTICLE_GENERATOR_PROVIDER=openai),
 * sinon aucun fournisseur : les services basculent sur leur génération locale.
 */
class AiGateway
{
    public function client(string $usage): ?AiClient
    {
        $setting = $this->setting($usage);

        if ($setting?->provider && $setting->provider->is_active) {
            return $this->fromProvider($setting->provider, $usage, $setting->model);
        }

        return $this->fromEnv($usage);
    }

    public function forProvider(AiProvider $provider, string $kind = 'text'): ?AiClient
    {
        return $this->fromProvider($provider, $kind === 'image' ? AiUsageSetting::IMAGE_GENERATION : AiUsageSetting::ARTICLE_GENERATION, null);
    }

    /**
     * Libellé lisible de la source configurée (affiché dans l'éditeur).
     */
    public function describe(string $usage): string
    {
        $client = $this->client($usage);

        return $client ? ($client->providerName ?: $client->driver) . ' · ' . $client->model : 'génération locale';
    }

    /**
     * Vrai si l'admin a configuré l'usage (même avec un fournisseur désactivé).
     */
    public function isConfigured(string $usage): bool
    {
        return $this->setting($usage)?->ai_provider_id !== null;
    }

    private function fromProvider(AiProvider $provider, string $usage, ?string $model): ?AiClient
    {
        try {
            $key = (string) $provider->api_key;
        } catch (Throwable $exception) {
            Log::warning('AI provider key cannot be decrypted.', ['provider_id' => $provider->id]);

            return null;
        }

        $isImage = (AiUsageSetting::USAGES[$usage]['kind'] ?? 'text') === 'image';
        $model = $model ?: ($isImage ? $provider->resolvedImageModel() : $provider->resolvedTextModel());

        if ($key === '' || ! $model || $provider->resolvedBaseUrl() === '') {
            return null;
        }

        return new AiClient(
            driver: $provider->driver,
            model: $model,
            apiKey: $key,
            baseUrl: $provider->resolvedBaseUrl(),
            providerName: $provider->name,
            timeout: (int) config('services.openai.timeout', 45),
        );
    }

    private function fromEnv(string $usage): ?AiClient
    {
        $enabled = strtolower((string) config('services.openai.article_provider', 'local')) === 'openai';
        $key = (string) config('services.openai.api_key');

        if (! $enabled || $key === '') {
            return null;
        }

        $isImage = (AiUsageSetting::USAGES[$usage]['kind'] ?? 'text') === 'image';

        return new AiClient(
            driver: 'openai',
            model: $isImage ? (string) config('services.openai.image_model', 'gpt-image-1') : (string) config('services.openai.model', 'gpt-5-mini'),
            apiKey: $key,
            baseUrl: rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/'),
            providerName: null,
            timeout: (int) config('services.openai.timeout', 45),
        );
    }

    private function setting(string $usage): ?AiUsageSetting
    {
        try {
            if (! Schema::hasTable('ai_usage_settings')) {
                return null;
            }

            return AiUsageSetting::query()->with('provider')->where('usage', $usage)->first();
        } catch (Throwable) {
            return null;
        }
    }
}
