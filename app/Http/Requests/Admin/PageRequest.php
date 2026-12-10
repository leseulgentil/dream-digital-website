<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $page = $this->route('page');
        $pageId = is_object($page) ? $page->id : null;

        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'section' => ['required', 'string', 'max:60', Rule::in(['home', 'product', 'legal', 'marketing', 'blog', 'help'])],
            'country_id' => ['nullable', 'integer', Rule::exists('countries', 'id')],
            'locale' => ['required', 'string', 'size:2', Rule::in(['fr', 'en'])],
            'title' => ['required', 'string', 'max:200'],
            'seo_title' => ['nullable', 'string', 'max:220'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_image_path' => ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https://)#'],
            'hero_image_path' => ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https://)#'],
            'hero_image_alt' => ['nullable', 'string', 'max:220'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'eyebrow' => ['nullable', 'string', 'max:200'],
            'lead' => ['nullable', 'string'],
            'author' => ['nullable', 'string', 'max:120'],
            'reading_time' => ['nullable', 'string', 'max:40'],
            'image_alt' => ['nullable', 'string', 'max:220'],
            'image_credit' => ['nullable', 'string', 'max:220'],
            'image_source_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'tags' => ['nullable', 'string', 'max:500'],
            'seo_keywords' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url:https', 'max:500'],
            'noindex' => ['nullable', 'boolean'],
            'last_updated' => ['nullable', 'string', 'max:30'],
            'sections_json' => ['nullable', 'string'],
            'faq_json' => ['nullable', 'string'],
            'product_detail_json' => ['nullable', 'string'],
            'editorial_status' => ['nullable', Rule::in(array_keys(Page::EDITORIAL_STATUSES))],
            'review_notes' => ['nullable', 'string', 'max:3000'],
            'is_published' => ['sometimes', 'boolean'],
            'generate_translation' => ['sometimes', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        $rawSlug = $this->input('slug');
        $rawLocale = $this->input('locale');
        $rawCountry = $this->input('country_id');

        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'generate_translation' => $this->boolean('generate_translation'),
            'country_id' => $rawCountry !== '' && $rawCountry !== null ? $rawCountry : null,
            'slug' => $rawSlug ? strtolower(trim($rawSlug)) : null,
            'locale' => $rawLocale ? strtolower($rawLocale) : null,
            'editorial_status' => $this->input('editorial_status') ?: null,
        ]);
    }

    public function decodedSeoKeywords(): array
    {
        return collect(explode(',', (string) $this->input('seo_keywords')))
            ->map(fn (string $keyword) => trim($keyword))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function decodedTags(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Valide que sections_json est du JSON valide si fourni, et le
     * decode pour utilisation dans le controller. Retourne null si vide.
     */
    public function decodedSections(): ?array
    {
        $raw = $this->input('sections_json');
        if (empty($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    public function decodedFaq(): ?array
    {
        $raw = $this->input('faq_json');
        if (empty($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return null;
        }

        return collect($decoded)
            ->map(fn ($item) => [
                'question' => trim((string) data_get($item, 'question')),
                'answer' => trim((string) data_get($item, 'answer')),
            ])
            ->filter(fn (array $item) => $item['question'] !== '' && $item['answer'] !== '')
            ->values()
            ->all();
    }

    public function decodedProductDetail(): ?array
    {
        $raw = $this->input('product_detail_json');
        if (empty($raw)) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return null;
        }

        return [
            'proofs' => collect($decoded['proofs'] ?? [])
                ->map(fn ($item) => [
                    'icon' => $this->cleanIcon(data_get($item, 'icon', 'bx-check')),
                    'title' => trim((string) data_get($item, 'title')),
                    'body' => trim((string) data_get($item, 'body')),
                ])
                ->filter(fn (array $item) => $item['title'] !== '' || $item['body'] !== '')
                ->values()
                ->all(),
            'workflow' => collect($decoded['workflow'] ?? [])
                ->map(fn ($item) => [
                    'label' => trim((string) data_get($item, 'label')),
                    'body' => trim((string) data_get($item, 'body')),
                ])
                ->filter(fn (array $item) => $item['label'] !== '' || $item['body'] !== '')
                ->values()
                ->all(),
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $raw = $this->input('sections_json');
            if (! empty($raw) && $this->decodedSections() === null) {
                $validator->errors()->add('sections_json', 'Le champ "Sections (JSON)" doit etre un JSON valide (tableau).');
            }

            $faqRaw = $this->input('faq_json');
            if (! empty($faqRaw) && $this->decodedFaq() === null) {
                $validator->errors()->add('faq_json', 'Le champ "FAQ SEO (JSON)" doit etre un JSON valide (tableau).');
            }

            $productDetailRaw = $this->input('product_detail_json');
            if (! empty($productDetailRaw) && $this->decodedProductDetail() === null) {
                $validator->errors()->add('product_detail_json', 'Le champ "Blocs produit (JSON)" doit etre un JSON valide.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Le slug ne doit contenir que des lettres minuscules, chiffres et tirets.',
            'meta_image_path.regex' => 'L’image doit venir de la médiathèque (chemin /img/...) ou d’une adresse https.',
            'hero_image_path.regex' => 'L’image doit venir de la médiathèque (chemin /img/...) ou d’une adresse https.',
        ];
    }

    private function cleanIcon(mixed $icon): string
    {
        $icon = trim((string) $icon);

        return preg_match('/^bx-[a-z0-9-]+$/', $icon) ? $icon : 'bx-check';
    }
}
