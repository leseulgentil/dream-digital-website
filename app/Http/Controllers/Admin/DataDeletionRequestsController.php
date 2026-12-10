<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataDeletionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataDeletionRequestsController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        return view('admin.data-deletion.index', [
            'requests' => DataDeletionRequest::query()
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
            'statuses' => DataDeletionRequest::STATUSES,
        ]);
    }

    public function show(DataDeletionRequest $deletionRequest): View
    {
        return view('admin.data-deletion.show', [
            'item' => $deletionRequest->load(['processor', 'assignee']),
            'assignees' => \App\Models\User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => DataDeletionRequest::STATUSES,
            'scopeLabels' => config('dream-digital.forms.data_deletion.scope_labels', []),
        ]);
    }

    public function update(Request $request, DataDeletionRequest $deletionRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(DataDeletionRequest::STATUSES))],
            'processing_note' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $closing = in_array($validated['status'], [DataDeletionRequest::STATUS_COMPLETED, DataDeletionRequest::STATUS_REJECTED], true);

        $deletionRequest->update([
            ...$validated,
            'processed_at' => $closing ? ($deletionRequest->processed_at ?? now()) : null,
            'processed_by' => $closing ? ($deletionRequest->processed_by ?? $request->user()->id) : null,
        ]);

        return redirect()
            ->route('admin.data-deletion.show', $deletionRequest)
            ->with('status', 'Demande de suppression mise à jour.');
    }
}
