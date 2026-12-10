<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceIncident extends Model
{
    use LogsActivity;

    protected string $activityType = 'Incident';

    /**
     * @var array<string, string>
     */
    public const SEVERITIES = [
        'minor' => 'Mineur',
        'major' => 'Majeur',
        'critical' => 'Critique',
        'maintenance' => 'Maintenance planifiée',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'investigating' => 'Analyse en cours',
        'identified' => 'Cause identifiée',
        'monitoring' => 'Surveillance',
        'resolved' => 'Résolu',
    ];

    protected $fillable = [
        'service_status_id',
        'title_fr',
        'title_en',
        'body_fr',
        'body_en',
        'severity',
        'status',
        'started_at',
        'resolved_at',
        'is_published',
        'updated_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'resolved_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(ServiceStatus::class, 'service_status_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function isOpen(): bool
    {
        return $this->status !== 'resolved';
    }
}
