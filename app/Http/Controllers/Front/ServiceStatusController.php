<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\ServiceIncident;
use App\Models\ServiceStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Données de la page « Statut des services » (/developpeurs/statut).
 * Saisie manuelle dans l'admin en attendant un outil de supervision.
 */
class ServiceStatusController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = $request->query('locale') === 'en' ? 'en' : 'fr';

        $services = ServiceStatus::query()->public()->get();

        $incidents = ServiceIncident::query()
            ->published()
            ->whereHas('service', fn ($query) => $query->where('is_public', true))
            ->with('service')
            ->where(function ($query) {
                $query->whereNull('resolved_at')
                    ->orWhere('resolved_at', '>=', now()->subDays(30));
            })
            ->orderByDesc('started_at')
            ->get();

        $worst = $services->reduce(
            fn (string $carry, ServiceStatus $service) => ServiceStatus::severityRank($service->status) > ServiceStatus::severityRank($carry) ? $service->status : $carry,
            ServiceStatus::OPERATIONAL,
        );

        return response()->json([
            'overall' => [
                'status' => $worst,
                'label' => $worst === ServiceStatus::OPERATIONAL
                    ? ($locale === 'en' ? 'All systems operational' : 'Tous les services fonctionnent')
                    : (ServiceStatus::STATUSES[$worst][$locale] ?? $worst),
            ],
            'services' => $services->map(fn (ServiceStatus $service) => [
                'key' => $service->key,
                'name' => $locale === 'en' ? $service->name_en : $service->name_fr,
                'description' => $locale === 'en' ? $service->description_en : $service->description_fr,
                'status' => $service->status,
                'label' => $service->statusLabel($locale),
            ])->values(),
            'incidents' => $incidents->map(fn (ServiceIncident $incident) => [
                'service' => $incident->service?->key,
                'title' => $locale === 'en' ? ($incident->title_en ?: $incident->title_fr) : $incident->title_fr,
                'body' => $locale === 'en' ? ($incident->body_en ?: $incident->body_fr) : $incident->body_fr,
                'severity' => $incident->severity,
                'status' => $incident->status,
                'started_at' => $incident->started_at?->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
            ])->values(),
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'public, max-age=60');
    }
}
