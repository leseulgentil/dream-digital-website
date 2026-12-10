<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public const SESSION_KEY = 'two_factor.login';

    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:12'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')->with('status', 'Session expirée : reconnectez-vous.');
        }

        // Limite par compte (et non par IP) : 5 essais par quart d'heure.
        $throttleKey = '2fa:' . $user->getKey();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->lockOut($request, $throttleKey);
        }

        $valid = false;
        $usedRecovery = false;

        if (filled($request->input('code'))) {
            $step = Totp::verify((string) $user->two_factor_secret, (string) $request->input('code'), $user->two_factor_last_step);
            $valid = $step !== null && $user->claimTwoFactorStep($step);
        } elseif (filled($request->input('recovery_code'))) {
            $valid = $usedRecovery = $user->useRecoveryCode((string) $request->input('recovery_code'));
        }

        if (! $valid) {
            ActivityLogger::log('auth.two_factor_failed', 'Code de double authentification refusé', $user, [], $user->getKey());
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
                $this->lockOut($request, $throttleKey);
            }

            throw ValidationException::withMessages([
                'code' => 'Code invalide ou déjà utilisé.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $pending = $request->session()->pull(self::SESSION_KEY);
        Auth::guard('web')->login($user, (bool) ($pending['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLogger::log('auth.login', $usedRecovery ? 'Connexion avec un code de secours' : 'Connexion avec double authentification', $user, [
            'codes_de_secours_restants' => count($user->two_factor_recovery_codes ?? []),
        ]);

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    /**
     * Trop d'essais : la demande de connexion en attente est oubliee, il faut
     * repasser par le mot de passe une fois le delai ecoule.
     */
    private function lockOut(Request $request, string $throttleKey): never
    {
        $request->session()->forget(self::SESSION_KEY);
        $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

        throw ValidationException::withMessages([
            'email' => "Trop de codes erronés. Réessayez de vous connecter dans {$minutes} minute(s).",
        ])->redirectTo(route('login'));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::query()->find($pending['id'] ?? null);

        return $user && $user->is_active !== false && $user->hasTwoFactorEnabled() ? $user : null;
    }
}
