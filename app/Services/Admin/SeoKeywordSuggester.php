<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Suggère des mots-clés SEO pour une page ou un article.
 *
 * Utilise OpenAI quand services.openai.article_provider = "openai" et qu'une
 * clé est configurée ; sinon (ou en cas d'erreur) une extraction locale par
 * fréquence de termes, sans appel externe.
 */
class SeoKeywordSuggester
{
    private const STOPWORDS = [
        'fr' => ['le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'd', 'l', 'et', 'ou', 'en', 'au', 'aux', 'a', 'à', 'pour', 'par', 'sur', 'dans', 'avec', 'sans', 'qui', 'que', 'quoi', 'dont', 'est', 'sont', 'être', 'avoir', 'ce', 'cet', 'cette', 'ces', 'son', 'sa', 'ses', 'leur', 'leurs', 'nos', 'notre', 'vos', 'votre', 'vous', 'nous', 'il', 'elle', 'ils', 'elles', 'on', 'plus', 'moins', 'très', 'tout', 'tous', 'toute', 'toutes', 'comme', 'mais', 'pas', 'ne', 'se', 's', 'y', 'c', 'qu', 'n', 'j', 'm', 't', 'si', 'aussi', 'entre', 'chez', 'vers', 'peut', 'faire', 'fait', 'comment', 'pourquoi', 'quand'],
        'en' => ['the', 'a', 'an', 'and', 'or', 'of', 'to', 'in', 'on', 'for', 'with', 'without', 'by', 'from', 'at', 'is', 'are', 'be', 'been', 'it', 'its', 'this', 'that', 'these', 'those', 'your', 'our', 'we', 'you', 'they', 'their', 'as', 'not', 'but', 'more', 'most', 'can', 'how', 'why', 'what', 'when', 'all', 'into', 'about', 'than', 'will', 'has', 'have'],
    ];

    /**
     * @param  array{title: string, text?: string|null, locale?: string|null, existing?: list<string>}  $input
     * @return array{keywords: list<string>, provider: string}
     */
    public function suggest(array $input, int $limit = 8): array
    {
        $locale = ($input['locale'] ?? 'fr') === 'en' ? 'en' : 'fr';

        if ($this->usesOpenAi()) {
            try {
                return ['keywords' => $this->fromOpenAi($input, $locale, $limit), 'provider' => 'openai'];
            } catch (Throwable) {
                // Repli local ci-dessous.
            }
        }

        return ['keywords' => $this->local($input, $locale, $limit), 'provider' => 'local'];
    }

    private function usesOpenAi(): bool
    {
        return strtolower((string) config('services.openai.article_provider', 'local')) === 'openai'
            && filled(config('services.openai.api_key'));
    }

    /**
     * @return list<string>
     */
    private function local(array $input, string $locale, int $limit): array
    {
        $title = (string) ($input['title'] ?? '');
        $text = strip_tags((string) ($input['text'] ?? ''));
        $stop = array_flip(self::STOPWORDS[$locale]);

        $tokenize = function (string $value) use ($stop): array {
            $words = preg_split('/[^\p{L}\p{N}+]+/u', Str::lower($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            return array_values(array_filter($words, fn (string $word) => mb_strlen($word) > 2 && ! isset($stop[$word]) && ! ctype_digit($word)));
        };

        $scores = [];
        // Le titre pèse plus lourd que le corps du texte.
        foreach ([[$title, 3], [$text, 1]] as [$chunk, $weight]) {
            $words = $tokenize($chunk);
            foreach ($words as $i => $word) {
                $scores[$word] = ($scores[$word] ?? 0) + $weight;
                if (isset($words[$i + 1])) {
                    $bigram = $word.' '.$words[$i + 1];
                    $scores[$bigram] = ($scores[$bigram] ?? 0) + $weight * 1.5;
                }
            }
        }

        foreach ($input['existing'] ?? [] as $existing) {
            unset($scores[Str::lower(trim($existing))]);
        }

        arsort($scores);

        return array_slice(array_keys(array_filter($scores, fn ($score) => $score >= 2)), 0, $limit);
    }

    /**
     * @return list<string>
     */
    private function fromOpenAi(array $input, string $locale, int $limit): array
    {
        $language = $locale === 'en' ? 'English' : 'French';
        $response = Http::acceptJson()
            ->withToken((string) config('services.openai.api_key'))
            ->timeout((int) config('services.openai.timeout', 45))
            ->post(rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/').'/responses', [
                'model' => (string) config('services.openai.model', 'gpt-5-mini'),
                'input' => [
                    ['role' => 'system', 'content' => "You are an SEO assistant for Dream Digital, a B2B telecom provider in Africa (SMS, voice, DID, SIP, WhatsApp Business, USSD, eSIM). Suggest {$limit} search keywords in {$language} that real customers would type. Never invent brand names, prices or figures."],
                    ['role' => 'user', 'content' => "Title: {$input['title']}\n\nContent:\n".Str::limit(strip_tags((string) ($input['text'] ?? '')), 6000)],
                ],
                'text' => ['format' => [
                    'type' => 'json_schema',
                    'name' => 'seo_keywords',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['keywords'],
                        'properties' => ['keywords' => ['type' => 'array', 'items' => ['type' => 'string']]],
                    ],
                ]],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI API returned HTTP '.$response->status());
        }

        $text = (string) (data_get($response->json(), 'output_text') ?? data_get($response->json(), 'output.0.content.0.text', ''));
        $keywords = json_decode($text, true, 32, JSON_THROW_ON_ERROR)['keywords'] ?? [];

        return collect($keywords)
            ->filter(fn ($keyword) => is_string($keyword) && trim($keyword) !== '')
            ->map(fn (string $keyword) => Str::limit(trim($keyword), 80, ''))
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }
}
