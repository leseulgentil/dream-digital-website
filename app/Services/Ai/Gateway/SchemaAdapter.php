<?php

namespace App\Services\Ai\Gateway;

/**
 * Adapte un JSON Schema « strict OpenAI » aux sous-ensembles acceptés par
 * les autres fournisseurs (contraintes de longueur et de nombre retirées ;
 * elles sont de toute façon revérifiées à la normalisation).
 */
class SchemaAdapter
{
    private const UNSUPPORTED_ANTHROPIC = ['minItems', 'maxItems', 'minLength', 'maxLength', 'minimum', 'maximum', 'pattern', 'format'];

    private const UNSUPPORTED_GEMINI = ['additionalProperties', 'pattern'];

    public static function forAnthropic(array $schema): array
    {
        return self::strip($schema, self::UNSUPPORTED_ANTHROPIC);
    }

    public static function forGemini(array $schema): array
    {
        return self::strip($schema, self::UNSUPPORTED_GEMINI);
    }

    private static function strip(array $schema, array $keys): array
    {
        $clean = [];

        foreach ($schema as $key => $value) {
            if (is_string($key) && in_array($key, $keys, true)) {
                // "additionalProperties: false" reste utile pour Claude ; on ne retire que les contraintes.
                continue;
            }

            if ($key === 'properties' && is_array($value)) {
                $clean[$key] = array_map(fn ($property) => is_array($property) ? self::strip($property, $keys) : $property, $value);

                continue;
            }

            $clean[$key] = is_array($value) && $key !== 'required' && $key !== 'enum' ? self::strip($value, $keys) : $value;
        }

        return $clean;
    }
}
