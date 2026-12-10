<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceStatus extends Model
{
    use LogsActivity;

    protected string $activityType = 'Statut de service';

    public const OPERATIONAL = 'operational';

    public const DEGRADED = 'degraded';

    public const PARTIAL_OUTAGE = 'partial_outage';

    public const MAJOR_OUTAGE = 'major_outage';

    public const MAINTENANCE = 'maintenance';

    /**
     * Ordre de gravité croissant : sert à calculer l'état global.
     *
     * @var array<string, array{fr: string, en: string}>
     */
    public const STATUSES = [
        self::OPERATIONAL => ['fr' => 'Opérationnel', 'en' => 'Operational'],
        self::MAINTENANCE => ['fr' => 'Maintenance', 'en' => 'Maintenance'],
        self::DEGRADED => ['fr' => 'Dégradé', 'en' => 'Degraded performance'],
        self::PARTIAL_OUTAGE => ['fr' => 'Panne partielle', 'en' => 'Partial outage'],
        self::MAJOR_OUTAGE => ['fr' => 'Panne', 'en' => 'Major outage'],
    ];

    protected $fillable = [
        'key',
        'name_fr',
        'name_en',
        'description_fr',
        'description_en',
        'status',
        'sort_order',
        'is_public',
        'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function incidents(): HasMany
    {
        return $this->hasMany(ServiceIncident::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->orderBy('sort_order')->orderBy('id');
    }

    public function statusLabel(string $locale = 'fr'): string
    {
        return self::STATUSES[$this->status][$locale] ?? (string) $this->status;
    }

    public static function severityRank(string $status): int
    {
        $index = array_search($status, array_keys(self::STATUSES), true);

        return $index === false ? 0 : $index;
    }
}
