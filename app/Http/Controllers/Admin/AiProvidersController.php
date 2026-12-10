<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\AiUsageSetting;
use App\Services\Ai\Gateway\AiGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Fournisseurs IA (clés chiffrées) et choix du fournisseur par usage.
 */
class AiProvidersController extends Controller
{
    public function index(AiGateway $gateway): View
    {
        $providers = AiProvider::query()->orderBy('name')->get();
        $settings = AiUsageSetting::query()->get()->keyBy('usage');

        return view('admin.ai-providers.index', [
            'providers' => $providers,
            'usages' => AiUsageSetting::USAGES,
            'settings' => $settings,
            'sources' => collect(AiUsageSetting::USAGES)->mapWithKeys(fn ($usage, $key) => [$key => $gateway->describe($key)]),
        ]);
    }

    public function create(): View
    {
        return view('admin.ai-providers.form', ['provider' => new AiProvider(['driver' => 'openai', 'is_active' => true]), 'drivers' => AiProvider::DRIVERS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request, null);
        $provider = AiProvider::create([...$validated, 'updated_by_id' => auth()->id()]);

        return redirect()->route('admin.ai-providers.index')->with('status', "Fournisseur « {$provider->name} » ajouté. Testez la connexion puis choisissez ses usages.");
    }

    public function edit(AiProvider $aiProvider): View
    {
        return view('admin.ai-providers.form', ['provider' => $aiProvider, 'drivers' => AiProvider::DRIVERS]);
    }

    public function update(Request $request, AiProvider $aiProvider): RedirectResponse
    {
        $validated = $this->validated($request, $aiProvider);

        // Clé laissée vide : on garde l'ancienne.
        if (($validated['api_key'] ?? '') === '') {
            unset($validated['api_key']);
        }

        $aiProvider->update([...$validated, 'updated_by_id' => auth()->id()]);

        return redirect()->route('admin.ai-providers.index')->with('status', "Fournisseur « {$aiProvider->name} » mis à jour.");
    }

    public function destroy(AiProvider $aiProvider): RedirectResponse
    {
        $name = $aiProvider->name;
        $aiProvider->delete();

        return redirect()->route('admin.ai-providers.index')->with('status', "Fournisseur « {$name} » supprimé. Les usages qui l’utilisaient repassent en génération locale.");
    }

    public function test(AiProvider $aiProvider, AiGateway $gateway): RedirectResponse
    {
        $client = $gateway->forProvider($aiProvider);

        if ($client === null) {
            $ok = false;
            $message = 'Clé, modèle ou adresse manquant.';
        } else {
            try {
                $client->ping();
                $ok = true;
                $message = 'Connexion réussie.';
            } catch (Throwable $exception) {
                $ok = false;
                $message = Str::limit('Échec : ' . $exception->getMessage(), 290);
            }
        }

        $aiProvider->update(['last_tested_at' => now(), 'last_test_ok' => $ok, 'last_test_message' => $message]);

        return redirect()->route('admin.ai-providers.index')->with($ok ? 'status' : 'error', "{$aiProvider->name} : {$message}");
    }

    public function updateUsages(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (array_keys(AiUsageSetting::USAGES) as $usage) {
            $rules["usages.{$usage}.provider_id"] = ['nullable', 'integer', Rule::exists('ai_providers', 'id')];
            $rules["usages.{$usage}.model"] = ['nullable', 'string', 'max:120'];
        }
        $validated = $request->validate($rules);

        foreach (AiUsageSetting::USAGES as $usage => $meta) {
            $providerId = data_get($validated, "usages.{$usage}.provider_id");

            if ($providerId && $meta['kind'] === 'image' && ! AiProvider::query()->find($providerId)?->supportsImages()) {
                return back()->withErrors(["usages.{$usage}.provider_id" => 'Ce fournisseur ne génère pas d’images (choisissez OpenAI ou Gemini).'])->withInput();
            }

            AiUsageSetting::query()->updateOrCreate(['usage' => $usage], [
                'ai_provider_id' => $providerId ?: null,
                'model' => trim((string) data_get($validated, "usages.{$usage}.model")) ?: null,
            ]);
        }

        return redirect()->route('admin.ai-providers.index')->with('status', 'Choix des fournisseurs par usage enregistré.');
    }

    private function validated(Request $request, ?AiProvider $provider): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', Rule::in(array_keys(AiProvider::DRIVERS))],
            'base_url' => [Rule::requiredIf($request->input('driver') === 'openai_compatible'), 'nullable', 'url:https', 'max:300'],
            'api_key' => [$provider ? 'nullable' : 'required', 'string', 'max:500'],
            'text_model' => [Rule::requiredIf($request->input('driver') === 'openai_compatible'), 'nullable', 'string', 'max:120'],
            'image_model' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['api_key'] = trim((string) ($validated['api_key'] ?? ''));

        return $validated;
    }
}
