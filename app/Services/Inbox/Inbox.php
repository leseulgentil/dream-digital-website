<?php

namespace App\Services\Inbox;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Boite de reception unifiee : demandes des formulaires (contact_leads)
 * et demandes de suppression des donnees (data_deletion_requests).
 */
class Inbox
{
    public const KIND_LEAD = 'lead';

    public const KIND_DELETION = 'deletion';

    public const KINDS = [
        self::KIND_LEAD => 'Demande',
        self::KIND_DELETION => 'Suppression des données',
    ];

    public const OPEN_STATUSES = [
        ContactLead::STATUS_NEW,
        ContactLead::STATUS_QUALIFIED,
        ContactLead::STATUS_IN_PROGRESS,
        DataDeletionRequest::STATUS_RECEIVED,
        DataDeletionRequest::STATUS_IN_PROGRESS,
    ];

    /**
     * @param  array{kind?: ?string, state?: ?string, assigned?: ?string, q?: ?string}  $filters
     */
    public function query(array $filters, ?int $userId, bool $canSeeLeads, bool $canSeeDeletions): Builder
    {
        $kind = $filters['kind'] ?? null;
        $parts = [];

        if ($canSeeLeads && in_array($kind, [null, '', self::KIND_LEAD], true)) {
            $parts[] = DB::table('contact_leads')->select([
                DB::raw("'" . self::KIND_LEAD . "' as kind"),
                'id',
                'full_name',
                'email',
                'company_name',
                'form_type as category',
                'status',
                'assigned_to',
                DB::raw('null as due_at'),
                'created_at',
            ]);
        }

        if ($canSeeDeletions && in_array($kind, [null, '', self::KIND_DELETION], true)) {
            $parts[] = DB::table('data_deletion_requests')->select([
                DB::raw("'" . self::KIND_DELETION . "' as kind"),
                'id',
                'full_name',
                'email',
                DB::raw('null as company_name'),
                'reference as category',
                'status',
                'assigned_to',
                'due_at',
                'created_at',
            ]);
        }

        if ($parts === []) {
            return DB::table('contact_leads')->select('id')->whereRaw('1 = 0');
        }

        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        $query = DB::query()->fromSub($union, 'inbox');

        $state = $filters['state'] ?? 'open';
        if ($state === 'open') {
            $query->whereIn('status', self::OPEN_STATUSES);
        } elseif ($state === 'closed') {
            $query->whereNotIn('status', self::OPEN_STATUSES);
        }

        $assigned = $filters['assigned'] ?? null;
        if ($assigned === 'me' && $userId) {
            $query->where('assigned_to', $userId);
        } elseif ($assigned === 'none') {
            $query->whereNull('assigned_to');
        }

        if (filled($filters['q'] ?? null)) {
            $search = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']) . '%';
            $query->where(function (Builder $inner) use ($search): void {
                $inner->where('full_name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('company_name', 'like', $search)
                    ->orWhere('category', 'like', $search);
            });
        }

        return $query;
    }

    public function paginate(array $filters, ?int $userId, bool $canSeeLeads, bool $canSeeDeletions, int $perPage = 30): LengthAwarePaginator
    {
        return $this->query($filters, $userId, $canSeeLeads, $canSeeDeletions)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Compteurs pour l'admin (menu, tableau de bord du nouveau design).
     *
     * @return array{new_leads: int, open_leads: int, unassigned: int, open_deletions: int, overdue_deletions: int}
     */
    public function counts(): array
    {
        $openDeletions = DataDeletionRequest::query()->whereIn('status', [DataDeletionRequest::STATUS_RECEIVED, DataDeletionRequest::STATUS_IN_PROGRESS]);

        return [
            'new_leads' => ContactLead::query()->where('status', ContactLead::STATUS_NEW)->count(),
            'open_leads' => ContactLead::query()->whereIn('status', self::OPEN_STATUSES)->count(),
            'unassigned' => ContactLead::query()->whereIn('status', self::OPEN_STATUSES)->whereNull('assigned_to')->count()
                + (clone $openDeletions)->whereNull('assigned_to')->count(),
            'open_deletions' => (clone $openDeletions)->count(),
            'overdue_deletions' => (clone $openDeletions)->whereNotNull('due_at')->where('due_at', '<', now())->count(),
        ];
    }

    public static function statusLabel(string $kind, string $status): string
    {
        return $kind === self::KIND_DELETION
            ? (DataDeletionRequest::STATUSES[$status] ?? $status)
            : (ContactLead::STATUSES[$status] ?? $status);
    }
}
