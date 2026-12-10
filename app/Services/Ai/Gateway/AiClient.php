<?php

namespace App\Services\Ai\Gateway;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Client IA configuré pour un usage : fournisseur, clé, modèle.
 * Une seule interface pour tous les fournisseurs : sortie JSON structurée et images.
 */
class AiClient
{
    public function __construct(
        public readonly string $driver,
        public readonly string $model,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        public readonly ?string $providerName = null,
        private readonly int $timeout = 45,
    ) {
    }

    /**
     * Demande une réponse JSON conforme au schéma.
     *
     * @return array<string, mixed>
     */
    public function json(string $system, string $prompt, string $schemaName, array $schema, int $maxTokens = 9000, ?int $timeout = null): array
    {
        $text = match ($this->driver) {
            'openai' => $this->openAiJson($system, $prompt, $schemaName, $schema, $maxTokens, $timeout),
            'anthropic' => $this->anthropicJson($system, $prompt, $schema, $maxTokens, $timeout),
            'gemini' => $this->geminiJson($system, $prompt, $schema, $maxTokens, $timeout),
            default => $this->chatCompletionsJson($system, $prompt, $schema, $maxTokens, $timeout),
        };

        $decoded = json_decode($this->stripFences($text), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException("Réponse {$this->driver} non exploitable.");
        }

        return $decoded;
    }

    /**
     * Génère une image et renvoie ses octets.
     *
     * @return array{bytes: string, extension: string}
     */
    public function image(string $prompt, string $format = 'landscape'): array
    {
        return match ($this->driver) {
            'openai' => $this->openAiImage($prompt, $format),
            'gemini' => $this->geminiImage($prompt, $format),
            default => throw new RuntimeException("Le fournisseur {$this->driver} ne génère pas d'images."),
        };
    }

    /**
     * Vérifie la clé sans générer de contenu (liste des modèles).
     */
    public function ping(): void
    {
        $response = match ($this->driver) {
            'anthropic' => $this->anthropicRequest(15)->get($this->baseUrl . '/models', ['limit' => 1]),
            'gemini' => Http::acceptJson()->timeout(15)->get($this->baseUrl . '/models', ['key' => $this->apiKey, 'pageSize' => 1]),
            default => Http::acceptJson()->withToken($this->apiKey)->timeout(15)->get($this->baseUrl . '/models'),
        };

        if ($response->failed()) {
            $message = data_get($response->json(), 'error.message') ?: 'HTTP ' . $response->status();

            throw new RuntimeException(is_string($message) ? $message : 'HTTP ' . $response->status());
        }
    }

    private function openAiJson(string $system, string $prompt, string $schemaName, array $schema, int $maxTokens, ?int $timeout): string
    {
        $response = Http::acceptJson()
            ->withToken($this->apiKey)
            ->timeout($timeout ?? $this->timeout)
            ->post($this->baseUrl . '/responses', [
                'model' => $this->model,
                'instructions' => $system,
                'input' => [[
                    'role' => 'user',
                    'content' => [['type' => 'input_text', 'text' => $prompt]],
                ]],
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => $schemaName,
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],
                'max_output_tokens' => $maxTokens,
            ]);

        $this->guard($response);
        $payload = $response->json();

        if (data_get($payload, 'status') === 'incomplete') {
            throw new RuntimeException('Réponse OpenAI incomplète.');
        }

        $direct = data_get($payload, 'output_text');
        if (is_string($direct) && trim($direct) !== '') {
            return $direct;
        }

        foreach ((array) data_get($payload, 'output', []) as $output) {
            foreach ((array) data_get($output, 'content', []) as $content) {
                if (is_string(data_get($content, 'refusal')) && trim((string) data_get($content, 'refusal')) !== '') {
                    throw new RuntimeException('OpenAI a refusé la demande.');
                }

                $text = data_get($content, 'text');
                if (is_string($text) && trim($text) !== '') {
                    return $text;
                }
            }
        }

        throw new RuntimeException('Réponse OpenAI sans texte.');
    }

    private function anthropicJson(string $system, string $prompt, array $schema, int $maxTokens, ?int $timeout): string
    {
        $response = $this->anthropicRequest($timeout ?? $this->timeout)->post($this->baseUrl . '/messages', [
            'model' => $this->model,
            'max_tokens' => min(max($maxTokens, 1024), 16000),
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => $prompt]],
            'output_config' => [
                'format' => ['type' => 'json_schema', 'schema' => SchemaAdapter::forAnthropic($schema)],
            ],
        ]);

        $this->guard($response);
        $payload = $response->json();

        if (data_get($payload, 'stop_reason') === 'refusal') {
            throw new RuntimeException('Claude a refusé la demande.');
        }

        if (data_get($payload, 'stop_reason') === 'max_tokens') {
            throw new RuntimeException('Réponse Claude tronquée (limite de longueur).');
        }

        $text = collect((array) data_get($payload, 'content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('Réponse Claude sans texte.');
        }

        return $text;
    }

    private function geminiJson(string $system, string $prompt, array $schema, int $maxTokens, ?int $timeout): string
    {
        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->timeout($timeout ?? $this->timeout)
            ->post($this->baseUrl . '/models/' . rawurlencode($this->model) . ':generateContent', [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => SchemaAdapter::forGemini($schema),
                    'maxOutputTokens' => $maxTokens,
                ],
            ]);

        $this->guard($response);

        $text = collect((array) data_get($response->json(), 'candidates.0.content.parts', []))
            ->pluck('text')
            ->filter()
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('Réponse Gemini sans texte (' . (data_get($response->json(), 'candidates.0.finishReason') ?: 'inconnu') . ').');
        }

        return $text;
    }

    private function chatCompletionsJson(string $system, string $prompt, array $schema, int $maxTokens, ?int $timeout): string
    {
        // Mode JSON simple : compatible avec le plus grand nombre de fournisseurs.
        $system .= "\n\nReturn only one JSON object that validates against this JSON Schema:\n"
            . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $response = Http::acceptJson()
            ->withToken($this->apiKey)
            ->timeout($timeout ?? $this->timeout)
            ->post($this->baseUrl . '/chat/completions', [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'max_tokens' => $maxTokens,
            ]);

        $this->guard($response);
        $text = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException("Réponse {$this->driver} sans texte.");
        }

        return $text;
    }

    private function openAiImage(string $prompt, string $format): array
    {
        $isGptImage = str_starts_with($this->model, 'gpt-image');
        $size = match ($format) {
            'square' => '1024x1024',
            'portrait' => $isGptImage ? '1024x1536' : '1024x1792',
            default => $isGptImage ? '1536x1024' : '1792x1024',
        };

        $payload = ['model' => $this->model, 'prompt' => $prompt, 'size' => $size, 'n' => 1];
        if ($isGptImage) {
            $payload['output_format'] = 'webp';
        } else {
            $payload['response_format'] = 'b64_json';
        }

        $response = Http::acceptJson()->withToken($this->apiKey)->timeout(120)->post($this->baseUrl . '/images/generations', $payload);
        $this->guard($response);

        $b64 = data_get($response->json(), 'data.0.b64_json');
        if (! is_string($b64) || $b64 === '') {
            throw new RuntimeException('OpenAI n’a pas renvoyé d’image.');
        }

        return ['bytes' => base64_decode($b64), 'extension' => $isGptImage ? 'webp' : 'png'];
    }

    private function geminiImage(string $prompt, string $format): array
    {
        $ratio = match ($format) {
            'square' => '1:1',
            'portrait' => '2:3',
            default => '16:9',
        };

        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->timeout(120)
            ->post($this->baseUrl . '/models/' . rawurlencode($this->model) . ':generateContent', [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseModalities' => ['IMAGE'],
                    'imageConfig' => ['aspectRatio' => $ratio],
                ],
            ]);

        $this->guard($response);

        foreach ((array) data_get($response->json(), 'candidates.0.content.parts', []) as $part) {
            $data = data_get($part, 'inlineData.data');
            if (is_string($data) && $data !== '') {
                $mime = (string) data_get($part, 'inlineData.mimeType', 'image/png');

                return ['bytes' => base64_decode($data), 'extension' => $mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/webp' ? 'webp' : 'png')];
            }
        }

        throw new RuntimeException('Gemini n’a pas renvoyé d’image.');
    }

    private function anthropicRequest(int $timeout): PendingRequest
    {
        return Http::acceptJson()
            ->withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2026-10-21',
            ])
            ->timeout($timeout);
    }

    private function guard($response): void
    {
        if ($response->failed()) {
            throw new RuntimeException(ucfirst($this->driver) . ' API returned HTTP ' . $response->status());
        }
    }

    private function stripFences(string $text): string
    {
        $text = trim($text);

        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text) ?? $text;
        }

        return trim($text);
    }
}
