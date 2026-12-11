<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\ApplyCompanyProfile;
use App\Http\Middleware\ApplyRedirects;
use App\Http\Middleware\InternalDemoGuard;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCountryAndLocale;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Redirections 301 gérées dans l'admin : avant le routage, pour couvrir les anciennes URL.
        $middleware->prepend(ApplyRedirects::class);
        // Langue choisie dans le sélecteur du site : posée en JavaScript, donc non chiffrée.
        $middleware->encryptCookies(except: ['dd_locale']);
        $middleware->web(append: [
            RequestId::class,
            SecurityHeaders::class,
            LocaleMiddleware::class,
            SetCountryAndLocale::class,
            ApplyCompanyProfile::class,
        ]);
        $middleware->alias([
            'admin.access' => EnsureAdminAccess::class,
            'admin.permission' => EnsureAdminPermission::class,
            'admin.role' => EnsureAdminRole::class,
            'internal.demo' => InternalDemoGuard::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
