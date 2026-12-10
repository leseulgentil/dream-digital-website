<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactLead extends Model
{
    protected static function booted(): void
    {
        // Alerte e-mail a l'equipe (Admin > Boite de reception > Alertes).
        static::created(fn (self $item) => \App\Services\Inbox\InboxAlert::queue($item));
    }

    public const STATUS_NEW = 'new';

    public const STATUS_QUALIFIED = 'qualified';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_SPAM = 'spam';

    /**
     * Libellés affichés dans l'admin.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_NEW => 'Nouveau',
        self::STATUS_QUALIFIED => 'Qualifié',
        self::STATUS_IN_PROGRESS => 'En cours',
        self::STATUS_CLOSED => 'Fermé',
        self::STATUS_SPAM => 'Spam',
    ];

    public const FORM_CONTACT = 'contact';

    protected $fillable = [
        'locale',
        'country_code',
        'status',
        'form_type',
        'full_name',
        'company_name',
        'email',
        'phone',
        'service_interest',
        'monthly_volume',
        'message',
        'details',
        'consent_at',
        'assigned_to',
        'internal_notes',
        'source_page',
        'ip_hash',
        'user_agent',
        'qualified_at',
    ];

    protected $casts = [
        'qualified_at' => 'datetime',
        'consent_at' => 'datetime',
        'details' => 'array',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function formLabel(string $locale = 'fr'): string
    {
        $form = config('dream-digital.forms.forms.'.($this->form_type ?: self::FORM_CONTACT));

        return $form['label'][$locale] ?? ($this->form_type ?: self::FORM_CONTACT);
    }
}
