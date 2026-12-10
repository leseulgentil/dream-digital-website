<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\DataDeletionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Formulaire public de demande de suppression des données
 * (page /legal/suppression-des-donnees du nouveau design, exigée par Meta
 * pour WhatsApp, Facebook et Instagram).
 */
class DataDeletionRequestController extends Controller
{
    public function store(Request $request, string $locale): RedirectResponse|JsonResponse
    {
        $locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:80'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['string', Rule::in(config('dream-digital.forms.data_deletion.scopes', []))],
            'message' => ['nullable', 'string', 'max:3000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        if (filled($validated['website'] ?? null)) {
            return $this->respond($request, $locale, null);
        }

        $deletionRequest = DataDeletionRequest::create([
            'reference' => DataDeletionRequest::generateReference(),
            'locale' => $locale,
            'status' => DataDeletionRequest::STATUS_RECEIVED,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'scopes' => array_values($validated['scopes'] ?? []) ?: null,
            'message' => $validated['message'] ?? null,
            'consent_at' => now(),
            'due_at' => now()->addDays((int) config('dream-digital.forms.data_deletion.due_days', 30)),
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'user_agent' => mb_strcut((string) $request->userAgent(), 0, 500),
        ]);

        return $this->respond($request, $locale, $deletionRequest->reference, 201);
    }

    private function respond(Request $request, string $locale, ?string $reference, int $status = 200): RedirectResponse|JsonResponse
    {
        $message = $locale === 'en'
            ? 'Your deletion request has been received.'
            : 'Votre demande de suppression a bien été reçue.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'reference' => $reference], $status);
        }

        return back()
            ->with('status', $message)
            ->with('deletion_reference', $reference);
    }
}
