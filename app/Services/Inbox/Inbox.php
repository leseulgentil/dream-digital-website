<?php

namespace App\Services\Inbox;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\RoleProfile;
use App\Models\User;
use App\Support\RequestMemo;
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
     * Compteurs pour l'admin (menu, tableau de bord du nouveau design), limites
     * a ce que l'utilisateur a le droit de voir (0 sinon).
     *
     * Memorise par utilisateur pour la requete en cours : le menu, la barre du
     * haut et le tableau de bord les affichent sur la meme page.
     *
     * pending = open_leads + open_deletions (cloche et pastille du menu).
     *
     * @return array{new_leads: int, open_leads: int, unassigned: int, open_deletions: int, overdue_deletions: int, pending: int}
     */
    public function counts(?User $user = null): array
    {
        $user ??= auth()->user();

        return RequestMemo::remember('inbox-counts:' . ($user instanceof User ? $user->getKey() : 'guest'), fn () => $this->compute($user));
    }

    /** @return array{new_leads: int, open_leads: int, unassigned: int, open_deletions: int, overdue_deletions: int, pending: int} */
    private function compute(?User $user): array
    {
        $canSeeLeads = $user instanceof User && $user->hasPermission(RoleProfile::PERMISSION_CONTACT_LEADS_VIEW);
        $canSeeDeletions = $user instanceof User && $user->hasPermission(RoleProfile::PERMISSION_DATA_DELETION_MANAGE);

        $openLeads = ContactLead::query()->whereIn('status', self::OPEN_STATUSES);
        $openDeletions = DataDeletionRequest::query()->whereIn('status', [DataDeletionRequest::STATUS_RECEIVED, DataDeletionRequest::STATUS_IN_PROGRESS]);

        $counts = [
            'new_leads' => $canSeeLeads ? ContactLead::query()->where('status', ContactLead::STATUS_NEW)->count() : 0,
            'open_leads' => $canSeeLeads ? (clone $openLeads)->count() : 0,
            'unassigned' => ($canSeeLeads ? (clone $openLeads)->whereNull('assigned_to')->count() : 0)
                + ($canSeeDeletions ? (clone $openDeletions)->whereNull('assigned_to')->count() : 0),
            'open_deletions' => $canSeeDeletions ? (clone $openDeletions)->count() : 0,
            'overdue_deletions' => $canSeeDeletions ? (clone $openDeletions)->whereNotNull('due_at')->where('due_at', '<', now())->count() : 0,
        ];

        return $counts + ['pending' => $counts['open_leads'] + $counts['open_deletions']];
    }

    /** L'utilisateur voit-il au moins un type de demande (boite de reception, cloche) ? */
    public static function canAccess(?User $user): bool
    {
        return $user instanceof User && $user->hasAnyPermission([
            RoleProfile::PERMISSION_CONTACT_LEADS_VIEW,
            RoleProfile::PERMISSION_DATA_DELETION_MANAGE,
        ]);
    }

    /** Permission qu'un responsable doit avoir pour voir ce type de demande. */
    public static function viewPermission(string $kind): string
    {
        return $kind === self::KIND_DELETION
            ? RoleProfile::PERMISSION_DATA_DELETION_MANAGE
            : RoleProfile::PERMISSION_CONTACT_LEADS_VIEW;
    }

    /** Permission requise pour attribuer ce type de demande. */
    public static function managePermission(string $kind): string
    {
        return $kind === self::KIND_DELETION
            ? RoleProfile::PERMISSION_DATA_DELETION_MANAGE
            : RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE;
    }

    public static function statusLabel(string $kind, string $status): string
    {
        return $kind === self::KIND_DELETION
            ? (DataDeletionRequest::STATUSES[$status] ?? $status)
            : (ContactLead::STATUSES[$status] ?? $status);
    }
}
