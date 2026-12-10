<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use LogsActivity;

    protected string $activityType = 'Utilisateur';

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_EDITOR = 'editor';
    public const ROLE_VIEWER = 'viewer';

    public const ROLES = [
        self::ROLE_OWNER => 'Owner',
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_EDITOR => 'Editor',
        self::ROLE_VIEWER => 'Viewer',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Genere 8 codes de secours a usage unique (format xxxxx-xxxxx). */
    public static function makeRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => strtolower(\Illuminate\Support\Str::random(5) . '-' . \Illuminate\Support\Str::random(5)))
            ->all();
    }

    /**
     * Anti-rejeu atomique : enregistre le pas TOTP seulement s'il est plus
     * recent que le dernier utilise (deux requetes simultanees avec le meme
     * code ne peuvent pas reussir toutes les deux).
     */
    public function claimTwoFactorStep(int $step): bool
    {
        $claimed = static::query()
            ->whereKey($this->getKey())
            ->where(fn ($query) => $query->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;

        if ($claimed) {
            $this->forceFill(['two_factor_last_step' => $step])->syncOriginalAttribute('two_factor_last_step');
        }

        return $claimed;
    }

    /** Verifie un code TOTP (anti-rejeu) ou, a defaut, consomme un code de secours. */
    public function verifyTwoFactorCode(string $code): bool
    {
        $code = trim($code);
        if ($code === '' || ! $this->hasTwoFactorEnabled()) {
            return false;
        }

        $step = \App\Support\Totp::verify((string) $this->two_factor_secret, $code, $this->two_factor_last_step);
        if ($step !== null) {
            return $this->claimTwoFactorStep($step);
        }

        return $this->useRecoveryCode($code);
    }

    /** Consomme un code de secours ; renvoie true s'il etait valide. */
    public function useRecoveryCode(string $code): bool
    {
        $code = strtolower(trim($code));
        $codes = $this->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $stored) {
            if (hash_equals((string) $stored, $code)) {
                unset($codes[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function canViewAdmin(): bool
    {
        return $this->hasPermission(RoleProfile::PERMISSION_ADMIN_ACCESS);
    }

    public function canManageContent(): bool
    {
        return $this->hasAnyPermission([
            RoleProfile::PERMISSION_PAGES_MANAGE,
            RoleProfile::PERMISSION_NAVIGATION_MANAGE,
            RoleProfile::PERMISSION_MEDIA_MANAGE,
            RoleProfile::PERMISSION_PRICING_MANAGE,
        ]);
    }

    public function canManageUsers(): bool
    {
        return $this->hasPermission(RoleProfile::PERMISSION_USERS_MANAGE);
    }

    public function roleProfile(): HasOne
    {
        return $this->hasOne(RoleProfile::class, 'role', 'role');
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active && RoleProfile::roleHasPermission($this->role, $permission);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }
}
