<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DataDeletionRequest extends Model
{
    protected static function booted(): void
    {
        // Alerte e-mail a l'equipe (Admin > Boite de reception > Alertes).
        static::created(fn (self $item) => \App\Services\Inbox\InboxAlert::queue($item));
    }

    public const STATUS_RECEIVED = 'received';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_RECEIVED => 'Reçue',
        self::STATUS_IN_PROGRESS => 'En cours',
        self::STATUS_COMPLETED => 'Traitée',
        self::STATUS_REJECTED => 'Refusée',
    ];

    protected $fillable = [
        'reference',
        'locale',
        'status',
        'full_name',
        'email',
        'phone',
        'scopes',
        'message',
        'consent_at',
        'due_at',
        'processed_at',
        'processed_by',
        'assigned_to',
        'processing_note',
        'ip_hash',
        'user_agent',
    ];

    protected $casts = [
        'scopes' => 'array',
        'consent_at' => 'datetime',
        'due_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public static function generateReference(): string
    {
        do {
            $reference = 'DD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (self::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_IN_PROGRESS], true);
    }
}
