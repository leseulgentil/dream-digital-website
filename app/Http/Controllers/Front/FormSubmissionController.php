<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\ContactLead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Reçoit les formulaires typés du nouveau design (commercial, support,
 * interconnexion, demande de tarif) et les range dans contact_leads.
 */
class FormSubmissionController extends Controller
{
    public function store(Request $request, string $locale, string $form): RedirectResponse|JsonResponse
    {
        $locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        $definition = config("dream-digital.forms.forms.{$form}");

        abort_if(! is_array($definition) || empty($definition['fields']), 404);

        $validated = $request->validate($this->rules($definition['fields']));

        if (filled($validated['website'] ?? null)) {
            return $this->respond($request, $locale);
        }

        $columns = [];
        $details = [];

        foreach ($definition['fields'] as $key => $field) {
            $value = $validated[$key] ?? null;

            if (isset($field['column'])) {
                $columns[$field['column']] = $value;
            } elseif ($value !== null && $value !== [] && $value !== '') {
                $details[$key] = $value;
            }
        }

        ContactLead::create([
            ...$columns,
            'message' => $columns['message'] ?? '',
            'locale' => $locale,
            'form_type' => $form,
            'status' => ContactLead::STATUS_NEW,
            'country_code' => app()->bound('current_country') ? app('current_country')?->code : null,
            'details' => $details ?: null,
            'consent_at' => now(),
            'source_page' => Str::limit($request->headers->get('referer') ?: $request->fullUrl(), 255, ''),
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'user_agent' => mb_strcut((string) $request->userAgent(), 0, 500),
        ]);

        return $this->respond($request, $locale, 201);
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private function rules(array $fields): array
    {
        $rules = [
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:255'],
        ];

        foreach ($fields as $key => $field) {
            $fieldRules = $field['rules'] ?? ['nullable', 'string'];

            if (isset($field['options'])) {
                $fieldRules[] = Rule::in($field['options']);
            }

            $rules[$key] = $fieldRules;

            if (isset($field['item_options'])) {
                $rules[$key.'.*'] = ['string', Rule::in($field['item_options'])];
            }
        }

        return $rules;
    }

    private function respond(Request $request, string $locale, int $status = 200): RedirectResponse|JsonResponse
    {
        $message = $locale === 'en'
            ? 'Thank you, your request has been sent.'
            : 'Merci, votre demande a été envoyée.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message], $status);
        }

        return back()->with('status', $message);
    }
}
