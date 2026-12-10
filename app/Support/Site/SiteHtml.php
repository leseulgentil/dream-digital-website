<?php

namespace App\Support\Site;

use App\Services\Cms\RichTextSanitizer;

/**
 * Rendu sûr des textes de contenu.
 *
 * Le contenu de la maquette est du texte brut ; celui saisi dans l'éditeur
 * WYSIWYG de l'admin peut contenir du HTML. Dans les deux cas la sortie
 * est sûre : texte échappé, ou HTML passé au RichTextSanitizer du CMS.
 */
class SiteHtml
{
    public static function isHtml(?string $text): bool
    {
        return $text !== null && preg_match('/<\/?(p|br|strong|b|em|i|a|ul|ol|li|h[2-4]|img|blockquote|code|span)\b/i', $text) === 1;
    }

    /** Texte ou HTML riche, nettoyé. */
    public static function inline(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        return self::isHtml($text) ? app(RichTextSanitizer::class)->clean($text) : e($text);
    }

    /**
     * Texte brut multi-paragraphes (lignes vides) → paragraphes HTML échappés,
     * sauts de ligne simples conservés. Un texte déjà en HTML est renvoyé tel quel
     * (il sera nettoyé au rendu par inline()).
     */
    public static function paragraphs(?string $text): string
    {
        if ($text === null || trim($text) === '' || self::isHtml($text)) {
            return (string) $text;
        }

        $paras = array_filter(array_map('trim', preg_split('/\R{2,}/u', trim($text))), fn ($p) => $p !== '');

        return implode('', array_map(fn ($p) => '<p>'.nl2br(e($p), false).'</p>', $paras));
    }
}
