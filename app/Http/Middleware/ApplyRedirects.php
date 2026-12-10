<?php

namespace App\Http\Middleware;

use App\Support\Redirects;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Applique les redirections gérées dans Admin > SEO > Redirections,
 * avant le routage (donc aussi pour les anciennes URL qui n'existent plus).
 */
class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . ltrim($request->path(), '/');

        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true) || Redirects::isProtectedSource($path)) {
            return $next($request);
        }

        $match = Redirects::match($path);

        // Une cible relative au protocole (//evil.com) enverrait vers un autre domaine.
        if ($match === null || ($match['code'] !== 410 && Redirects::isUnsafeTarget($match['to']))) {
            return $next($request);
        }

        try {
            DB::table('redirects')->where('id', $match['id'])->update([
                'hits' => DB::raw('hits + 1'),
                'last_hit_at' => now(),
            ]);
        } catch (Throwable) {
            // Le compteur ne doit jamais bloquer une redirection.
        }

        if ($match['code'] === 410) {
            abort(410);
        }

        $target = $match['to'];
        if (! preg_match('#^https?://#i', $target)) {
            $target = url($target);
            if ($request->getQueryString()) {
                $target .= (str_contains($target, '?') ? '&' : '?') . $request->getQueryString();
            }
        }

        return redirect()->away($target, $match['code'] === 302 ? 302 : 301);
    }
}
