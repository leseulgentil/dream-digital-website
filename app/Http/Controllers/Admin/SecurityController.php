<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Double authentification du compte connecte (self-service, tout utilisateur de l'admin).
 */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $pending = ! $user->hasTwoFactorEnabled() && filled($user->two_factor_secret);

        return view('admin.security.two-factor', [
            'user' => $user,
            'enabled' => $user->hasTwoFactorEnabled(),
            'pending' => $pending,
            'secret' => $pending ? trim(chunk_split((string) $user->two_factor_secret, 4, ' ')) : null,
            'otpauthUri' => $pending ? Totp::uri((string) $user->two_factor_secret, $user->email, (string) config('app.name', 'Dream Digital')) : null,
            'recoveryCodes' => session('two_factor_recovery_codes'),
            'remainingCodes' => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        // Un nouvel « enable » remplacerait le secret actif : il desactiverait la
        // double authentification sans code ni trace au journal.
        if ($request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('admin.security.two-factor.show')
                ->withErrors(['current_password' => 'La double authentification est déjà active : désactivez-la d\'abord pour en configurer une nouvelle.']);
        }

        $request->validate(['current_password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        return redirect()->route('admin.security.two-factor.show')
            ->with('status', 'Scannez ou saisissez la clé dans votre application, puis entrez le code affiché.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        /** @var User $user */
        $user = $request->user();
        abort_if($user->hasTwoFactorEnabled() || blank($user->two_factor_secret), 409);

        $step = Totp::verify((string) $user->two_factor_secret, (string) $request->input('code'));
        if ($step === null) {
            return back()->withErrors(['code' => 'Code invalide : vérifiez l\'heure de votre téléphone et réessayez.']);
        }

        $codes = User::makeRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => $codes,
        ])->save();

        ActivityLogger::log('security.two_factor_enabled', 'Double authentification activée', $user);

        return redirect()->route('admin.security.two-factor.show')
            ->with('status', 'Double authentification activée. Conservez vos codes de secours en lieu sûr.')
            ->with('two_factor_recovery_codes', $codes);
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:40'],
        ]);

        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasTwoFactorEnabled(), 409);
        $this->ensureSecondFactor($user, (string) $request->input('code'));

        $codes = User::makeRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        ActivityLogger::log('security.recovery_codes_regenerated', 'Codes de secours régénérés', $user);

        return redirect()->route('admin.security.two-factor.show')
            ->with('status', 'Nouveaux codes de secours générés : les anciens ne fonctionnent plus.')
            ->with('two_factor_recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $wasEnabled = $user->hasTwoFactorEnabled();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => [$wasEnabled ? 'required' : 'nullable', 'string', 'max:40'],
        ]);

        if ($wasEnabled) {
            $this->ensureSecondFactor($user, (string) $request->input('code'));
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ]);
        if ($wasEnabled) {
            // Deconnecte les autres appareils restes connectes via « Se souvenir de moi ».
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        if ($wasEnabled) {
            ActivityLogger::log('security.two_factor_disabled', 'Double authentification désactivée', $user);
        }

        return redirect()->route('admin.security.two-factor.show')
            ->with('status', 'Double authentification désactivée.');
    }

    /**
     * Exige, en plus du mot de passe, un code TOTP valide ou un code de secours.
     */
    private function ensureSecondFactor(User $user, string $code): void
    {
        if (! $user->verifyTwoFactorCode($code)) {
            ActivityLogger::log('auth.two_factor_failed', 'Code de double authentification refusé (écran Sécurité)', $user);

            throw ValidationException::withMessages([
                'code' => 'Code invalide ou déjà utilisé : saisissez le code de votre application ou un code de secours.',
            ]);
        }
    }
}
