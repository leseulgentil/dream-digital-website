<?php

namespace App\Support\Site;

use App\Models\Page;
use Illuminate\Support\Str;

/**
 * Données structurées (JSON-LD) et extraits SEO du site public.
 */
class SiteSeo
{
    /** @return array<string, mixed> */
    public static function organization(string $locale): array
    {
        $name = config('dream-digital.site.company.name', 'Dream Digital');
        $payload = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $name,
            'legalName' => config('dream-digital.site.company.legal_name') ?: $name,
            'url' => url('/'.$locale),
            'logo' => asset('img/brand/logo-dd-icon.png'),
            'description' => data_get(config('dream-digital.site.meta.description_default'), $locale),
            'sameAs' => array_values(array_filter([
                config('dream-digital.site.social.linkedin'),
                config('dream-digital.site.social.twitter'),
                config('dream-digital.site.social.github'),
            ])),
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'email' => config('dream-digital.site.contact.email_sales', 'sales@dream-digital.info'),
                'contactType' => 'sales',
                'availableLanguage' => ['fr', 'en'],
            ]],
            'address' => array_values(array_filter(array_map(function ($office) {
                if (! is_string($office) || ! preg_match('/^([^(]+)\s*\(([^)]+)\)/', $office, $m)) {
                    return null;
                }
                $iso = ['RDC' => 'CD', 'CI' => 'CI', 'CG' => 'CG', 'KENYA' => 'KE', 'FRANCE' => 'FR'][strtoupper(trim($m[2]))] ?? trim($m[2]);

                return ['@type' => 'PostalAddress', 'addressLocality' => trim($m[1]), 'addressCountry' => $iso];
            }, (array) config('dream-digital.site.company.offices', [])))),
        ];

        return array_filter($payload, fn ($v) => $v !== [] && $v !== null);
    }

    /** @param  array<int, array{0: string, 1: ?string}>  $crumbs */
    public static function breadcrumb(array $crumbs, string $locale): ?array
    {
        if (count($crumbs) < 2) {
            return null;
        }

        $items = [];
        foreach (array_values($crumbs) as $i => $c) {
            $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) ($c[0] ?? '')];
            $item['item'] = ! empty($c[1]) ? SiteRoutes::url($c[1], $locale) : request()->url();
            $items[] = $item;
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** @param  array<int, array{0: string, 1: string}>  $faq */
    public static function faq(array $faq): ?array
    {
        $faq = array_values(array_filter($faq, fn ($q) => ! empty($q[0]) && ! empty($q[1])));
        if ($faq === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => [
                '@type' => 'Question',
                'name' => strip_tags((string) $q[0]),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $q[1])],
            ], $faq),
        ];
    }

    /** @return array<string, mixed> */
    public static function article(Page $page, string $locale): array
    {
        $blocks = $page->content_blocks ?? [];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $page->title,
            'description' => $page->meta_description,
            'image' => SiteView::media($blocks['hero_image_path'] ?? $page->meta_image_path),
            'datePublished' => ($page->published_at ?? $page->created_at)?->toIso8601String(),
            'dateModified' => $page->updated_at?->toIso8601String(),
            'inLanguage' => $locale,
            'author' => ['@type' => 'Organization', 'name' => $blocks['author'] ?? 'Dream Digital'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Dream Digital', 'logo' => ['@type' => 'ImageObject', 'url' => asset('img/brand/logo-dd-icon.png')]],
            'keywords' => implode(', ', (array) ($blocks['seo_focus_keywords'] ?? $blocks['tags'] ?? [])) ?: null,
        ]);
    }

    public static function excerpt(?string $text, int $max = 160): ?string
    {
        if (blank($text)) {
            return null;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($text))), $max, '…');
    }
}
