<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Auto-load CMS-ready content configs from config/dream-digital/ into
        // the 'dream-digital.*' namespace so Blade can use
        // config('dream-digital.services.items') etc. without registering each
        // file manually. Sprint 1.5 — Étape 2 architecture decision.
        $configDir = config_path('dream-digital');
        if (is_dir($configDir)) {
            foreach (glob($configDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $this->mergeConfigFrom($file, "dream-digital.{$name}");
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Journal d'activite : tentatives de connexion refusees.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function (\Illuminate\Auth\Events\Failed $event): void {
            // L'identifiant n'est conserve que s'il ressemble a un e-mail : un mot de
            // passe tape par erreur dans le champ e-mail ne doit pas finir au journal.
            $email = trim((string) ($event->credentials['email'] ?? ''));
            $description = filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 120
                ? 'Échec de connexion pour ' . $email
                : 'Échec de connexion (identifiant saisi non conservé)';

            \App\Support\ActivityLogger::log(
                'auth.login_failed',
                $description,
                null,
                [],
                $event->user?->getAuthIdentifier(),
            );
        });

        Blade::directive('price', function ($expression) {
            return "<?php echo \\App\\Helpers\\PriceFormatter::display({$expression}); ?>";
        });
    }
}
