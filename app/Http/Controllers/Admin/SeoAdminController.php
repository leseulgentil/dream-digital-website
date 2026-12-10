<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Redirect;
use App\Support\Redirects;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Module SEO global : réglages, audit des pages, redirections 301.
 */
class SeoAdminController extends Controller
{
    public const SETTINGS = [
        'seo.title_suffix',
        'seo.default_description_fr',
        'seo.default_description_en',
        'seo.default_og_image',
        'seo.google_site_verification',
        'seo.bing_site_verification',
        'seo.robots_extra',
        'seo.sitemap_extra',
        'seo.sitemap_exclude',
    ];

    public function index(): View
    {
        $pages = Page::query()->published()->orderBy('section')->orderBy('slug')->get();

        $issues = $pages->map(function (Page $page): array {
            $blocks = $page->content_blocks ?? [];
            $problems = [];
            $description = (string) $page->meta_description;
            $title = (string) ($blocks['seo_title'] ?? $page->title);

            if ($description === '') {
                $problems[] = 'Description manquante';
            } elseif (mb_strlen($description) > 160) {
                $problems[] = 'Description trop longue (' . mb_strlen($description) . ' car.)';
            }
            if (mb_strlen($title) > 65) {
                $problems[] = 'Titre SEO trop long (' . mb_strlen($title) . ' car.)';
            }
            if (empty($blocks['seo_focus_keywords'])) {
                $problems[] = 'Aucun mot-clé';
            }
            if ($page->meta_image_path && blank($blocks['image_alt'] ?? null)) {
                $problems[] = 'Image sans texte alternatif';
            }
            if (! empty($blocks['noindex'])) {
                $problems[] = 'Non indexée (noindex)';
            }

            return ['page' => $page, 'problems' => $problems];
        })->filter(fn (array $row) => $row['problems'] !== [])->values();

        return view('admin.seo.index', [
            'settings' => collect(self::SETTINGS)->mapWithKeys(fn ($key) => [$key => SiteSettings::get($key)])->all(),
            'issues' => $issues,
            'publishedCount' => $pages->count(),
            'redirectCount' => Redirect::query()->count(),
            'indexable' => filter_var(config('dream-digital.launch.public_indexable', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seo_title_suffix' => ['nullable', 'string', 'max:80'],
            'seo_default_description_fr' => ['nullable', 'string', 'max:300'],
            'seo_default_description_en' => ['nullable', 'string', 'max:300'],
            'seo_default_og_image' => ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https://)#'],
            'seo_google_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'seo_bing_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'seo_robots_extra' => ['nullable', 'string', 'max:3000'],
            'seo_sitemap_extra' => ['nullable', 'string', 'max:20000'],
            'seo_sitemap_exclude' => ['nullable', 'string', 'max:20000'],
        ]);

        SiteSettings::set(collect(self::SETTINGS)->mapWithKeys(fn ($key) => [
            $key => $validated[str_replace('.', '_', $key)] ?? null,
        ])->all());

        return redirect()->route('admin.seo.index')->with('status', 'Réglages SEO enregistrés.');
    }

    public function redirects(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        return view('admin.seo.redirects', [
            'redirects' => Redirect::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('from_path', 'like', "%{$search}%")
                    ->orWhere('to_url', 'like', "%{$search}%")))
                ->orderBy('from_path')
                ->paginate(50)
                ->withQueryString(),
            'search' => $search,
            'codes' => Redirect::STATUS_CODES,
        ]);
    }

    public function storeRedirect(Request $request): RedirectResponse
    {
        $data = $this->validateRedirect($request, null);
        Redirect::create([...$data, 'updated_by_id' => auth()->id()]);

        return redirect()->route('admin.seo.redirects')->with('status', "Redirection ajoutée : {$data['from_path']} → {$data['to_url']}");
    }

    public function updateRedirect(Request $request, Redirect $redirect): RedirectResponse
    {
        $data = $this->validateRedirect($request, $redirect);
        $redirect->update([...$data, 'updated_by_id' => auth()->id()]);

        return redirect()->route('admin.seo.redirects')->with('status', 'Redirection mise à jour.');
    }

    public function destroyRedirect(Redirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return redirect()->route('admin.seo.redirects')->with('status', 'Redirection supprimée.');
    }

    /**
     * Import CSV : colonnes « ancienne URL ; nouvelle URL ; code (optionnel) ».
     */
    public function importRedirects(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $created = 0;
        $updated = 0;
        $errors = [];
        $path = $request->file('file')->getRealPath();
        $delimiter = $this->delimiter($path);
        $handle = fopen($path, 'r');
        $line = 0;

        while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
            $line++;
            if ($line === 1 && isset($row[0])) {
                $row[0] = $this->stripBom((string) $row[0]);
            }
            [$from, $to, $code] = array_pad(array_map(fn ($cell) => trim((string) $cell), $row), 3, '');

            if ($line === 1 && ! str_starts_with($from, '/') && ! preg_match('#^https?://#i', $from)) {
                continue; // En-tête.
            }

            $code = (int) ($code ?: 301);
            $from = Redirects::normalize($from);
            $problem = $this->redirectProblem($from, $to, $code, null, false);

            if ($problem !== null) {
                $errors[] = "Ligne {$line} : {$problem}";

                continue;
            }

            $redirect = Redirect::query()->firstOrNew(['from_path' => $from]);
            $redirect->exists ? $updated++ : $created++;
            $redirect->fill(['to_url' => $code === 410 ? '' : $this->normalizeTarget($to), 'status_code' => $code, 'is_active' => true, 'updated_by_id' => auth()->id()])->save();
        }

        fclose($handle);

        $message = "Import terminé : {$created} ajoutée(s), {$updated} mise(s) à jour.";

        return redirect()->route('admin.seo.redirects')
            ->with('status', $message)
            ->with('import_errors', array_slice($errors, 0, 30));
    }

    public function exportRedirects(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ancienne_url', 'nouvelle_url', 'code', 'visites', 'derniere_visite']);
            Redirect::query()->orderBy('from_path')->each(function (Redirect $redirect) use ($out): void {
                fputcsv($out, array_map($this->csvCell(...), [$redirect->from_path, $redirect->to_url, $redirect->status_code, $redirect->hits, $redirect->last_hit_at?->toDateTimeString()]));
            });
            fclose($out);
        }, 'redirections-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateRedirect(Request $request, ?Redirect $redirect): array
    {
        $validator = validator($request->all(), [
            'from_path' => ['required', 'string', 'max:500'],
            'to_url' => [Rule::requiredIf((int) $request->input('status_code') !== 410), 'nullable', 'string', 'max:500'],
            'status_code' => ['required', Rule::in(array_keys(Redirect::STATUS_CODES))],
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function (Validator $validator) use ($request, $redirect): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $problem = $this->redirectProblem(Redirects::normalize($request->input('from_path')), (string) $request->input('to_url'), (int) $request->input('status_code'), $redirect);
            if ($problem !== null) {
                $validator->errors()->add('from_path', $problem);
            }
        });

        $data = $validator->validate();

        return [
            'from_path' => Redirects::normalize($data['from_path']),
            'to_url' => (int) $data['status_code'] === 410 ? '' : $this->normalizeTarget((string) ($data['to_url'] ?? '')),
            'status_code' => (int) $data['status_code'],
            'is_active' => $request->boolean('is_active', true),
            'note' => $data['note'] ?? null,
        ];
    }

    private function redirectProblem(string $from, string $to, int $code, ?Redirect $current, bool $checkDuplicate = true): ?string
    {
        if (! array_key_exists($code, Redirect::STATUS_CODES)) {
            return 'code inconnu (301, 302 ou 410).';
        }

        if ($from === '/') {
            return 'la page d’accueil ne peut pas être redirigée.';
        }

        if (str_starts_with($from, '/admin')) {
            return 'les adresses de l’admin ne peuvent pas être redirigées.';
        }

        if (Redirects::isProtectedSource($from)) {
            return 'cette adresse technique (connexion, sitemap, robots…) ne peut pas être redirigée.';
        }

        if ($checkDuplicate && Redirect::query()->where('from_path', $from)->when($current, fn ($query) => $query->whereKeyNot($current->id))->exists()) {
            return 'une redirection existe déjà pour cette adresse.';
        }

        if ($code === 410) {
            return null;
        }

        $target = $this->normalizeTarget($to);
        if ($target === '' || (! str_starts_with($target, '/') && ! preg_match('#^https://#i', $target))) {
            return 'la nouvelle adresse doit commencer par / ou https://.';
        }

        if (Redirects::isUnsafeTarget($target)) {
            return 'la nouvelle adresse ne peut pas commencer par // ou /\\.';
        }

        $targetPath = str_starts_with($target, '/') ? Redirects::normalize($target) : null;
        if ($targetPath === $from) {
            return 'l’adresse redirige vers elle-même.';
        }

        // Boucle : la destination redirige déjà vers la source.
        if ($targetPath !== null) {
            $loop = Redirect::query()
                ->where('from_path', $targetPath)
                ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                ->first();
            if ($loop && Redirects::normalize($loop->to_url) === $from) {
                return "boucle détectée avec {$loop->from_path}.";
            }
        }

        return null;
    }

    private function normalizeTarget(string $to): string
    {
        $to = trim($to);
        $appUrl = rtrim((string) config('app.url'), '/');

        if ($appUrl !== '' && Str::startsWith($to, $appUrl . '/')) {
            $to = Str::after($to, $appUrl);
        }

        return $to;
    }

    private function delimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        $first = $handle === false ? '' : (string) fgets($handle);
        if ($handle !== false) {
            fclose($handle);
        }

        return substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    }

    private function stripBom(string $cell): string
    {
        return str_starts_with($cell, "\xEF\xBB\xBF") ? substr($cell, 3) : $cell;
    }

    /**
     * Neutralise l'injection de formules à l'ouverture dans un tableur.
     */
    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
