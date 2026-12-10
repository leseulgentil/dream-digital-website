<?php

namespace App\Support;

use Closure;
use WeakMap;

/**
 * Valeurs memorisees pour la duree de la requete en cours seulement : la cle
 * est l'objet Request du conteneur, donc chaque requete HTTP (y compris en
 * test) repart d'un cache vide, sans tableau statique a vider.
 */
class RequestMemo
{
    /** @var WeakMap<object, array<string, mixed>>|null */
    private static ?WeakMap $store = null;

    public static function remember(string $key, Closure $callback): mixed
    {
        $scope = self::scope();
        if ($scope === null) {
            return $callback();
        }

        $values = self::$store[$scope] ?? [];
        if (! array_key_exists($key, $values)) {
            $values[$key] = $callback();
            self::$store[$scope] = $values;
        }

        return $values[$key];
    }

    /** Oublie les valeurs dont la cle commence par $prefix (toutes si vide). */
    public static function forget(string $prefix = ''): void
    {
        $scope = self::scope();
        if ($scope === null || ! isset(self::$store[$scope])) {
            return;
        }

        self::$store[$scope] = $prefix === ''
            ? []
            : array_filter(self::$store[$scope], fn (string $key) => ! str_starts_with($key, $prefix), ARRAY_FILTER_USE_KEY);
    }

    private static function scope(): ?object
    {
        if (! app()->bound('request')) {
            return null;
        }
        self::$store ??= new WeakMap();

        return app('request');
    }
}
