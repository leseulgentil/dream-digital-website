<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsageSetting extends Model
{
    public const ARTICLE_GENERATION = 'article_generation';

    public const IMAGE_GENERATION = 'image_generation';

    public const SEO_KEYWORDS = 'seo_keywords';

    public const TRANSLATION = 'translation';

    public const USAGES = [
        self::ARTICLE_GENERATION => ['label' => 'Rédaction d’articles et de pages', 'kind' => 'text'],
        self::IMAGE_GENERATION => ['label' => 'Génération d’images', 'kind' => 'image'],
        self::SEO_KEYWORDS => ['label' => 'Mots-clés SEO', 'kind' => 'text'],
        self::TRANSLATION => ['label' => 'Traduction FR / EN', 'kind' => 'text'],
    ];

    protected $fillable = ['usage', 'ai_provider_id', 'model'];

    public function provider()
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }
}
