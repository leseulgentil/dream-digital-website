<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class AiProvider extends Model
{
    use LogsActivity;

    protected string $activityType = 'Fournisseur IA';

    public const DRIVERS = [
        'openai' => [
            'label' => 'OpenAI',
            'base_url' => 'https://api.openai.com/v1',
            'text_model' => 'gpt-5-mini',
            'image_model' => 'gpt-image-1',
            'images' => true,
        ],
        'anthropic' => [
            'label' => 'Anthropic (Claude)',
            'base_url' => 'https://api.anthropic.com/v1',
            'text_model' => 'claude-opus-5-5',
            'image_model' => null,
            'images' => false,
        ],
        'gemini' => [
            'label' => 'Google Gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'text_model' => 'gemini-2.5-flash',
            'image_model' => 'gemini-2.5-flash-image',
            'images' => true,
        ],
        'mistral' => [
            'label' => 'Mistral AI',
            'base_url' => 'https://api.mistral.ai/v1',
            'text_model' => 'mistral-large-latest',
            'image_model' => null,
            'images' => false,
        ],
        'openai_compatible' => [
            'label' => 'Compatible OpenAI (DeepSeek, OpenRouter, Groq…)',
            'base_url' => null,
            'text_model' => null,
            'image_model' => null,
            'images' => false,
        ],
    ];

    protected $fillable = [
        'name',
        'driver',
        'base_url',
        'api_key',
        'text_model',
        'image_model',
        'is_active',
        'last_tested_at',
        'last_test_ok',
        'last_test_message',
        'updated_by_id',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
        ];
    }

    public function usages()
    {
        return $this->hasMany(AiUsageSetting::class);
    }

    public function driverLabel(): string
    {
        return self::DRIVERS[$this->driver]['label'] ?? $this->driver;
    }

    public function supportsImages(): bool
    {
        return (bool) (self::DRIVERS[$this->driver]['images'] ?? false);
    }

    public function resolvedBaseUrl(): string
    {
        return rtrim((string) ($this->base_url ?: (self::DRIVERS[$this->driver]['base_url'] ?? '')), '/');
    }

    public function resolvedTextModel(): ?string
    {
        return $this->text_model ?: (self::DRIVERS[$this->driver]['text_model'] ?? null);
    }

    public function resolvedImageModel(): ?string
    {
        return $this->image_model ?: (self::DRIVERS[$this->driver]['image_model'] ?? null);
    }

    /**
     * Clé masquée pour l'affichage : « sk-…a1b2 ».
     */
    public function maskedKey(): ?string
    {
        try {
            $key = (string) $this->api_key;
        } catch (Throwable) {
            return 'clé illisible (APP_KEY changée ?)';
        }

        if ($key === '') {
            return null;
        }

        // Clé courte : le préfixe et le suffixe en dévoileraient une trop grande part.
        if (Str::length($key) < 20) {
            return '…' . Str::substr($key, -4);
        }

        return Str::substr($key, 0, 3) . '…' . Str::substr($key, -4);
    }
}
