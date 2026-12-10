<?php

namespace App\Services\Cms;

class PageContentNormalizer
{
    public function __construct(private readonly RichTextSanitizer $sanitizer)
    {
    }

    public function normalizeSections(?array $sections): array
    {
        return collect($sections ?? [])
            ->filter(fn ($section) => is_array($section))
            ->map(function (array $section): array {
                $body = trim((string) ($section['body'] ?? ''));
                $bodyHtml = $this->sanitizer->clean($section['body_html'] ?? '');

                if ($bodyHtml === '' && $body !== '') {
                    $bodyHtml = $this->bodyToHtml($body);
                }

                if ($body === '' && $bodyHtml !== '') {
                    $body = $this->htmlToText($bodyHtml);
                }

                $normalized = [
                    'heading' => trim(strip_tags((string) ($section['heading'] ?? ''))),
                    'body' => $body,
                    'body_html' => $bodyHtml,
                ];

                // Image de section remplaçable (choisie dans la médiathèque).
                $imagePath = $this->imagePath($section['image_path'] ?? null);
                if ($imagePath !== null) {
                    $normalized['image_path'] = $imagePath;
                    $normalized['image_alt'] = trim(strip_tags((string) ($section['image_alt'] ?? '')));
                }

                return $normalized;
            })
            ->filter(fn (array $section) => $section['heading'] !== '' || $section['body'] !== '' || $section['body_html'] !== '' || isset($section['image_path']))
            ->values()
            ->all();
    }

    private function imagePath(mixed $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        foreach (config('dream-digital.cms.rich_text.allowed_image_prefixes', ['/img/cms/pages/']) as $prefix) {
            if (str_starts_with($path, $prefix) && ! str_contains($path, '..')) {
                return $path;
            }
        }

        return null;
    }

    private function bodyToHtml(string $body): string
    {
        return collect(preg_split("/\r?\n\r?\n/", $body))
            ->map(fn ($paragraph) => trim((string) $paragraph))
            ->filter()
            ->map(fn (string $paragraph) => '<p>' . nl2br(e($paragraph), false) . '</p>')
            ->implode('');
    }

    private function htmlToText(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/li|\/h[1-6])\b[^>]*>/i', "\n", $html);
        $text = strip_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", (string) $text);

        return trim((string) $text);
    }
}
