<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactLead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactLeadController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $formType = $request->string('form_type')->toString();

        $leads = ContactLead::query()
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($formType !== '', fn ($query) => $query->where('form_type', $formType))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.contact-leads.index', [
            'leads' => $leads,
            'status' => $status,
            'formType' => $formType,
            'statuses' => ContactLead::STATUSES,
            'formTypes' => collect(config('dream-digital.forms.forms', []))->map(fn (array $form) => $form['label']['fr']),
        ]);
    }

    public function show(ContactLead $lead): View
    {
        return view('admin.contact-leads.show', [
            'lead' => $lead->load('assignee'),
            'statuses' => ContactLead::STATUSES,
            'fields' => config('dream-digital.forms.forms.'.($lead->form_type ?: ContactLead::FORM_CONTACT).'.fields', []),
            'assignees' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, ContactLead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(ContactLead::STATUSES))],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['status'] === ContactLead::STATUS_QUALIFIED && $lead->qualified_at === null) {
            $validated['qualified_at'] = now();
        }

        $lead->update($validated);

        return redirect()
            ->route('admin.contact-leads.show', $lead)
            ->with('status', 'Demande mise à jour.');
    }

    /**
     * Suppression définitive d'une demande, notamment pour répondre à une
     * demande de suppression des données.
     */
    public function destroy(ContactLead $lead): RedirectResponse
    {
        $lead->delete();

        return redirect()
            ->route('admin.contact-leads.index')
            ->with('status', 'Demande supprimée.');
    }
}
