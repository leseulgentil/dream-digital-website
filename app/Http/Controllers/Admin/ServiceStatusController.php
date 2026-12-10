<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceIncident;
use App\Models\ServiceStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceStatusController extends Controller
{
    public function index(): View
    {
        return view('admin.service-status.index', [
            'services' => ServiceStatus::query()->orderBy('sort_order')->orderBy('id')->get(),
            'incidents' => ServiceIncident::query()->with('service')->latest('started_at')->paginate(15),
            'statuses' => ServiceStatus::STATUSES,
        ]);
    }

    public function updateService(Request $request, ServiceStatus $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(ServiceStatus::STATUSES))],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $service->update([
            'status' => $validated['status'],
            'is_public' => $request->boolean('is_public'),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.service-status.index')->with('status', "Statut de {$service->name_fr} mis à jour.");
    }

    public function createIncident(): View
    {
        return $this->incidentForm(new ServiceIncident([
            'severity' => 'minor',
            'status' => 'investigating',
            'started_at' => now(),
        ]));
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        ServiceIncident::create([...$this->validateIncident($request), 'updated_by' => $request->user()->id]);

        return redirect()->route('admin.service-status.index')->with('status', 'Incident enregistré.');
    }

    public function editIncident(ServiceIncident $incident): View
    {
        return $this->incidentForm($incident);
    }

    public function updateIncident(Request $request, ServiceIncident $incident): RedirectResponse
    {
        $incident->update([...$this->validateIncident($request), 'updated_by' => $request->user()->id]);

        return redirect()->route('admin.service-status.index')->with('status', 'Incident mis à jour.');
    }

    private function incidentForm(ServiceIncident $incident): View
    {
        return view('admin.service-status.incident-form', [
            'incident' => $incident,
            'services' => ServiceStatus::query()->orderBy('sort_order')->get(),
            'severities' => ServiceIncident::SEVERITIES,
            'statuses' => ServiceIncident::STATUSES,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateIncident(Request $request): array
    {
        $validated = $request->validate([
            'service_status_id' => ['required', 'integer', Rule::exists('service_statuses', 'id')],
            'title_fr' => ['required', 'string', 'max:190'],
            'title_en' => ['nullable', 'string', 'max:190'],
            'body_fr' => ['nullable', 'string', 'max:5000'],
            'body_en' => ['nullable', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(array_keys(ServiceIncident::SEVERITIES))],
            'status' => ['required', Rule::in(array_keys(ServiceIncident::STATUSES))],
            'started_at' => ['required', 'date'],
            'resolved_at' => ['nullable', 'date', 'after_or_equal:started_at'],
        ]);

        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['status'] !== 'resolved') {
            // Un incident rouvert ne doit pas garder sa date de résolution.
            $validated['resolved_at'] = null;
        } elseif (empty($validated['resolved_at'])) {
            $validated['resolved_at'] = now();
        }

        return $validated;
    }
}
