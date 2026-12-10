<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class LegalPageSeeder extends Seeder
{
    /**
     * Peuple la table `pages` (section='legal') a partir du config
     * dream-digital.legal.pages. Idempotent via updateOrCreate sur la
     * cle composite (slug, section, country_id, locale).
     */
    public function run(): void
    {
        $pages = config('dream-digital.legal.pages', []);

        foreach ($pages as $slug => $cfg) {
            foreach (['fr', 'en'] as $locale) {
                $title = $cfg['title'][$locale] ?? $cfg['title']['fr'] ?? $slug;

                $keys = [
                    'slug' => $cfg['slug'] ?? $slug,
                    'section' => 'legal',
                    'country_id' => null,
                    'locale' => $locale,
                ];

                if (!empty($cfg['requires_validation'])) {
                    // Texte a valider : cree une seule fois en brouillon, jamais publie par le seeder.
                    Page::firstOrCreate($keys, $this->attributes($cfg, $locale, $title) + [
                        'is_published' => false,
                        'published_at' => null,
                        'editorial_status' => Page::STATUS_IN_REVIEW,
                        'review_notes' => 'Texte à faire valider avant publication.',
                    ]);
                    continue;
                }

                if (!empty($cfg['seed_once'])) {
                    // Texte de base publie une seule fois : les modifications faites
                    // ensuite dans l'admin ne sont jamais ecrasees par le seeder.
                    Page::firstOrCreate($keys, $this->attributes($cfg, $locale, $title) + [
                        'is_published' => true,
                        'published_at' => now(),
                        'editorial_status' => Page::STATUS_PUBLISHED,
                        'review_notes' => 'Texte de base (10/12/2026) à adapter si besoin.',
                    ]);
                    continue;
                }

                Page::updateOrCreate(
                    $keys,
                    $this->attributes($cfg, $locale, $title) + [
                        'is_published' => true,
                        'published_at' => now(),
                    ],
                );
            }
        }

        $this->command?->info('Legal pages seeded: ' . Page::where('section', 'legal')->count() . ' entries.');
    }

    private function attributes(array $cfg, string $locale, string $title): array
    {
        return [
            'title' => $title,
            'meta_description' => $this->extractMetaDescription($cfg, $locale),
            'meta_image_path' => null,
            'content_blocks' => [
                'eyebrow' => $cfg['eyebrow'][$locale] ?? $cfg['eyebrow']['fr'] ?? null,
                'lead' => $cfg['lead'][$locale] ?? $cfg['lead']['fr'] ?? null,
                'last_updated' => $cfg['last_updated'] ?? null,
                'sections' => array_map(
                    fn ($section) => [
                        'heading' => $section['heading'][$locale] ?? $section['heading']['fr'] ?? '',
                        'body' => $section['body'][$locale] ?? $section['body']['fr'] ?? '',
                    ],
                    $cfg['sections'] ?? []
                ),
            ],
        ];
    }

    private function extractMetaDescription(array $cfg, string $locale): ?string
    {
        $lead = $cfg['lead'][$locale] ?? $cfg['lead']['fr'] ?? null;
        if (!$lead) {
            return null;
        }
        return mb_substr($lead, 0, 280);
    }
}
