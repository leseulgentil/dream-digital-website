<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\RoleProfile;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Services\Inbox\InboxAlert;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxController extends Controller
{
    public function __construct(private readonly Inbox $inbox)
    {
    }

    public function index(Request $request): View
    {
        [$leads, $deletions] = $this->access($request->user(), RoleProfile::PERMISSION_CONTACT_LEADS_VIEW);
        $filters = $this->filters($request);

        return view('admin.inbox.index', [
            'items' => $this->inbox->paginate($filters, $request->user()->id, $leads, $deletions),
            'filters' => $filters,
            'counts' => $this->inbox->counts(),
            'kinds' => Inbox::KINDS,
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->hasPermission(RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE),
            'alertEmails' => (string) (SiteSettings::get('inbox.alert_emails') ?: config('dream-digital.inbox.alert_emails', '')),
            'alertEnabled' => SiteSettings::bool('inbox.alert_enabled', true),
        ]);
    }

    public function assign(Request $request, string $kind, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $permission = $kind === Inbox::KIND_DELETION ? RoleProfile::PERMISSION_DATA_DELETION_MANAGE : RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE;
        abort_unless(in_array($kind, array_keys(Inbox::KINDS), true), 404);
        abort_unless($request->user()->hasPermission($permission), 403);

        $model = $kind === Inbox::KIND_DELETION ? DataDeletionRequest::query()->findOrFail($id) : ContactLead::query()->findOrFail($id);
        $model->update(['assigned_to' => $validated['assigned_to'] ?? null]);

        return back()->with('status', 'Responsable mis à jour.');
    }

    public function export(Request $request): StreamedResponse
    {
        [$leads, $deletions] = $this->access($request->user(), RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE);
        $query = $this->inbox->query($this->filters($request), $request->user()->id, $leads, $deletions)->orderByDesc('created_at');
        $users = User::query()->pluck('name', 'id');

        return response()->streamDownload(function () use ($query, $users): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : ouverture correcte dans Excel
            fputcsv($out, ['type', 'date', 'nom', 'email', 'entreprise', 'formulaire_ou_reference', 'statut', 'responsable', 'echeance'], ';');
            foreach ($query->cursor() as $row) {
                fputcsv($out, [
                    Inbox::KINDS[$row->kind] ?? $row->kind,
                    (string) $row->created_at,
                    $this->safeCell($row->full_name),
                    $this->safeCell($row->email),
                    $this->safeCell($row->company_name),
                    $this->safeCell($row->category),
                    Inbox::statusLabel($row->kind, (string) $row->status),
                    $row->assigned_to ? ($users[$row->assigned_to] ?? '') : '',
                    (string) $row->due_at,
                ], ';');
            }
            fclose($out);
        }, 'boite-de-reception-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission(RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE), 403);

        $validated = $request->validate([
            'alert_emails' => ['nullable', 'string', 'max:1000'],
            'alert_enabled' => ['sometimes', 'boolean'],
        ]);

        $emails = collect(preg_split('/[\s,;]+/', (string) ($validated['alert_emails'] ?? '')) ?: [])->filter()->values();
        $invalid = $emails->reject(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL));
        if ($invalid->isNotEmpty()) {
            return back()->withErrors(['alert_emails' => 'Adresse invalide : ' . $invalid->first()])->withInput();
        }

        SiteSettings::set([
            'inbox.alert_emails' => $emails->implode(', '),
            'inbox.alert_enabled' => $request->boolean('alert_enabled') ? '1' : '0',
        ]);

        return back()->with('status', InboxAlert::enabled()
            ? 'Alertes envoyées à : ' . implode(', ', InboxAlert::recipients())
            : 'Alertes e-mail désactivées.');
    }

    /** @return array{0: bool, 1: bool} */
    private function access(User $user, string $leadPermission): array
    {
        $leads = $user->hasPermission($leadPermission);
        $deletions = $user->hasPermission(RoleProfile::PERMISSION_DATA_DELETION_MANAGE);
        abort_unless($leads || $deletions, 403);

        return [$leads, $deletions];
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'kind' => ['nullable', Rule::in(array_keys(Inbox::KINDS))],
            'state' => ['nullable', Rule::in(['open', 'closed', 'all'])],
            'assigned' => ['nullable', Rule::in(['me', 'none', 'all'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]) + ['state' => 'open'];
    }

    /** Neutralise les formules dans Excel (=, +, -, @). */
    private function safeCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
