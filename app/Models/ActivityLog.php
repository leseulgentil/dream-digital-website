<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const EVENTS = [
        'auth.login' => 'Connexion',
        'auth.login_failed' => 'Échec de connexion',
        'auth.logout' => 'Déconnexion',
        'auth.two_factor_failed' => 'Code de double authentification refusé',
        'security.two_factor_enabled' => 'Double authentification activée',
        'security.two_factor_disabled' => 'Double authentification désactivée',
        'security.recovery_codes_regenerated' => 'Codes de secours régénérés',
        'security.two_factor_reset' => 'Double authentification réinitialisée',
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
    ];

    protected $fillable = [
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    /** Conservation : config dream-digital.activity_log.retention_days (365 par defaut). */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays((int) config('dream-digital.activity_log.retention_days', 365)));
    }
}
