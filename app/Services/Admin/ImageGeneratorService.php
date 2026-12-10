<?php

namespace App\Services\Admin;

use App\Models\AiUsageSetting;
use App\Models\MediaAsset;
use App\Services\Ai\Gateway\AiGateway;
use App\Services\Cms\MediaLibrary;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Génère une image avec le fournisseur choisi pour « Génération d'images »
 * et l'enregistre dans la médiathèque (dossier « ai »), où elle reste remplaçable.
 */
class ImageGeneratorService
{
    public function __construct(
        private readonly AiGateway $gateway,
        private readonly MediaLibrary $library,
    ) {
    }

    public function available(): bool
    {
        return $this->gateway->client(AiUsageSetting::IMAGE_GENERATION) !== null;
    }

    public function generate(string $prompt, string $format = 'landscape', ?string $alt = null, ?string $nameHint = null): MediaAsset
    {
        $client = $this->gateway->client(AiUsageSetting::IMAGE_GENERATION);

        if ($client === null) {
            throw new RuntimeException('Aucun fournisseur d’images n’est configuré (Admin > Fournisseurs IA).');
        }

        $image = $client->image($prompt, $format);

        if (strlen($image['bytes']) < 32) {
            throw new RuntimeException('Image générée vide.');
        }

        return $this->library->storeBinary(
            $image['bytes'],
            $image['extension'],
            [
                'alt_text' => $alt ? Str::limit($alt, 220, '') : null,
                'credit' => 'Image générée par IA (' . ($client->providerName ?: $client->driver) . ' · ' . $client->model . ')',
            ],
            'ai',
            $nameHint ?: Str::limit($prompt, 40, ''),
        );
    }
}
