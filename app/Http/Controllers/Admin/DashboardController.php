<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactLead;
use App\Models\Page;
use App\Models\RoleProfile;
use App\Models\ServiceStatus;
use App\Services\Inbox\Inbox;

/**
 * Tableau de bord de l'admin (design C) : indicateurs calculés depuis la base,
 * dernières demandes, activité récente, état des services et raccourcis
 * limités à ce que le rôle de l'utilisateur permet.
 */
class DashboardController extends Controller
{
  public function index(Inbox $inbox)
  {
    $user = auth()->user();
    $can = fn (string $permission): bool => (bool) $user?->hasPermission($permission);

    $counts = rescue(fn () => $inbox->counts($user), [], false);
    $canLeads = $can(RoleProfile::PERMISSION_CONTACT_LEADS_VIEW);
    $canDeletions = $can(RoleProfile::PERMISSION_DATA_DELETION_MANAGE);

    $kpis = [];
    if ($canLeads) {
      $kpis[] = ['label' => 'Nouvelles demandes', 'value' => $counts['new_leads'] ?? 0, 'note' => 'À qualifier'];
      $kpis[] = ['label' => 'Demandes ouvertes', 'value' => $counts['open_leads'] ?? 0, 'note' => 'Nouvelles, qualifiées ou en cours'];
    }
    if ($canLeads || $canDeletions) {
      $kpis[] = ['label' => 'Non attribuées', 'value' => $counts['unassigned'] ?? 0, 'note' => 'Sans responsable'];
    }
    if ($canDeletions) {
      $kpis[] = ['label' => 'Suppressions en retard', 'value' => $counts['overdue_deletions'] ?? 0, 'note' => ($counts['open_deletions'] ?? 0).' demande(s) ouverte(s)', 'alert' => ($counts['overdue_deletions'] ?? 0) > 0];
    }
    if ($can(RoleProfile::PERMISSION_PAGES_VIEW)) {
      $kpis[] = ['label' => 'Pages publiées', 'value' => rescue(fn () => Page::query()->where('is_published', true)->count(), 0, false), 'note' => 'Site, blog et pages légales'];
    }

    $latestLeads = $canLeads
      ? rescue(fn () => ContactLead::query()->latest()->limit(5)->get(), collect(), false)
      : collect();

    $activity = $can(RoleProfile::PERMISSION_ACTIVITY_LOG_VIEW)
      ? rescue(fn () => ActivityLog::query()->with('user')->latest('created_at')->limit(6)->get(), collect(), false)
      : collect();

    $services = rescue(fn () => ServiceStatus::query()->orderBy('id')->get(), collect(), false);

    $shortcuts = collect([
      ['label' => 'Boîte de réception', 'route' => 'admin.inbox.index', 'ok' => $canLeads || $canDeletions],
      ['label' => 'Nouvelle page', 'route' => 'admin.pages.create', 'ok' => $can(RoleProfile::PERMISSION_PAGES_MANAGE)],
      ['label' => 'Médias', 'route' => 'admin.media.index', 'ok' => $can(RoleProfile::PERMISSION_MEDIA_MANAGE)],
      ['label' => 'Statut des services', 'route' => 'admin.service-status.index', 'ok' => $can(RoleProfile::PERMISSION_SERVICE_STATUS_MANAGE)],
      ['label' => 'Tarifs', 'route' => 'admin.pricing.index', 'ok' => $can(RoleProfile::PERMISSION_PRICING_VIEW)],
      ['label' => 'Utilisateurs', 'route' => 'admin.users.index', 'ok' => (bool) $user?->canManageUsers()],
    ])->filter(fn (array $s): bool => $s['ok'] && \Illuminate\Support\Facades\Route::has($s['route']))->values();

    return view('admin.dashboard', compact('kpis', 'latestLeads', 'activity', 'services', 'shortcuts', 'canLeads'));
  }
}
