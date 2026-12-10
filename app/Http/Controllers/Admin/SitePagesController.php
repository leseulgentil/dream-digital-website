<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageRevision;
use App\Services\Site\SiteContentEditor;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteMenu;
use App\Support\Site\SiteRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Pages du site : contenus FR/EN des pages du nouveau design, menu
 * principal et fiche SEO. Le chemin canonique passe en parametre « path ».
 */
class SitePagesController extends Controller
{
    public function __construct(private readonly SiteContentEditor $editor)
    {
    }

    public function index(Request $request): View
    {
        $statuses = $this->editor->statuses();
        $search = trim((string) $request->query('q', ''));

        $rows = collect($this->editor->paths())
            ->map(function (string $path) use ($statuses) {
                $base = $this->editor->base($path, 'fr')['data'];

                return [
                    'path' => $path,
                    'title' => $this->editor->title($path, $base),
                    'group' => $path === '/' ? 'accueil' : explode('/', trim($path, '/'))[0],
                    'fr' => $statuses[$path]['fr'],
                    'en' => $statuses[$path]['en'],
                    'url_fr' => SiteRoutes::url($path, 'fr'),
                    'url_en' => SiteRoutes::url($path, 'en'),
                ];
            })
            ->when($search !== '', fn ($rows) => $rows->filter(fn ($row) => str_contains(mb_strtolower($row['title'] . ' ' . $row['path']), mb_strtolower($search))))
            ->values();

        return view('admin.site-pages.index', [
            'rows' => $rows,
            'groups' => $rows->groupBy('group'),
            'menu' => $statuses[SiteMenu::ADMIN_SLUG]['fr'],
            'search' => $search,
        ]);
    }

    public function edit(Request $request, string $locale): View
    {
        $path = $this->path($request, $locale);
        $base = $this->editor->base($path, $locale);
        $page = $this->editor->page($path, $locale);
        $content = $page?->content_blocks ?: $base['data'];
        $meta = is_array($content['_meta'] ?? null) ? $content['_meta'] : ($base['data']['_meta'] ?? []);

        return view('admin.site-pages.edit', [
            'path' => $path,
            'locale' => $locale,
            'isMenu' => $path === SiteMenu::ADMIN_SLUG,
            'title' => $this->editor->title($path, $base['data']),
            'page' => $page,
            'content' => collect($content)->except('_meta')->all(),
            'base' => collect($base['data'])->except('_meta')->all(),
            'baseLocale' => $base['locale'],
            'meta' => $meta,
            'publicUrl' => $path === SiteMenu::ADMIN_SLUG ? SiteRoutes::url('/', $locale) : SiteRoutes::url($path, $locale),
            'otherLocale' => $locale === 'fr' ? 'en' : 'fr',
            'revisions' => $page ? PageRevision::query()->where('page_id', $page->id)->latest('id')->with('user')->limit(8)->get() : collect(),
        ]);
    }

    public function update(Request $request, string $locale): RedirectResponse
    {
        $path = $this->path($request, $locale);
        $validated = $request->validate([
            'content_json' => ['required', 'string', 'max:' . SiteContentEditor::MAX_BYTES],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:320'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'string', 'max:500', 'regex:#^(/|https://)#'],
            'noindex' => ['sometimes', 'boolean'],
            'action' => ['required', Rule::in(['draft', 'publish'])],
        ]);

        $base = $this->editor->base($path, $locale)['data'];
        $content = $this->editor->sanitize(json_decode($validated['content_json'], true), collect($base)->except('_meta')->all());

        if ($path !== SiteMenu::ADMIN_SLUG) {
            $content['_meta'] = $this->editor->meta($base, $validated + ['noindex' => $request->boolean('noindex')]);
        }

        $publish = $validated['action'] === 'publish';
        $page = $this->editor->page($path, $locale) ?? new Page([
            'slug' => $path,
            'section' => SiteContent::SECTION,
            'locale' => $locale,
        ]);
        $creating = ! $page->exists;

        $page->fill([
            'title' => ($validated['seo_title'] ?? null) ?: $this->editor->title($path, $content + $base),
            'meta_description' => $validated['description'] ?? null,
            'meta_image_path' => $validated['image'] ?? null,
            'content_blocks' => $content,
            'is_published' => $publish,
            'published_at' => $publish ? ($page->published_at ?? now()) : null,
            'editorial_status' => $publish ? Page::STATUS_PUBLISHED : Page::STATUS_DRAFT,
            'updated_by_id' => $request->user()->id,
        ]);
        $page->country_id = null;
        $page->save();

        $this->revision($page, $creating ? 'created' : ($publish ? 'published' : 'updated'));
        SiteMenu::flush();

        return redirect()
            ->route('admin.site-pages.edit', ['locale' => $locale, 'path' => $path])
            ->with('status', $publish ? 'Page publiée sur le site.' : 'Brouillon enregistré (le site affiche encore la version précédente).');
    }

    /** Supprime la version de l'admin : le site revient au contenu de la maquette. */
    public function reset(Request $request, string $locale): RedirectResponse
    {
        $path = $this->path($request, $locale);
        $page = $this->editor->page($path, $locale);

        if ($page !== null) {
            // On garde la fiche (et son historique) mais vide : SiteContent retombe sur la maquette.
            $page->forceFill([
                'content_blocks' => [],
                'is_published' => false,
                'published_at' => null,
                'editorial_status' => Page::STATUS_DRAFT,
                'updated_by_id' => $request->user()->id,
            ])->save();
            $this->revision($page, 'reset');
        }
        SiteMenu::flush();

        return redirect()
            ->route('admin.site-pages.edit', ['locale' => $locale, 'path' => $path])
            ->with('status', 'Contenu de la maquette rétabli.');
    }

    /** Restaure une revision (en brouillon, a publier ensuite). */
    public function restore(Request $request, string $locale, PageRevision $revision): RedirectResponse
    {
        $path = $this->path($request, $locale);
        abort_unless($revision->section === SiteContent::SECTION && $revision->slug === $path && $revision->locale === $locale, 404);

        $page = $this->editor->page($path, $locale) ?? new Page(['slug' => $path, 'section' => SiteContent::SECTION, 'locale' => $locale]);
        $page->fill([
            'title' => $revision->title,
            'meta_description' => $revision->meta_description,
            'meta_image_path' => $revision->meta_image_path,
            'content_blocks' => $revision->content_blocks,
            'is_published' => false,
            'published_at' => null,
            'editorial_status' => Page::STATUS_DRAFT,
            'updated_by_id' => $request->user()->id,
        ]);
        $page->country_id = null;
        $page->save();
        $this->revision($page, 'restored');

        return redirect()
            ->route('admin.site-pages.edit', ['locale' => $locale, 'path' => $path])
            ->with('status', 'Version restaurée en brouillon : vérifiez puis publiez.');
    }

    private function path(Request $request, string $locale): string
    {
        abort_unless(in_array($locale, SiteRoutes::LOCALES, true), 404);
        $path = '/' . trim((string) $request->input('path', '/'), '/');
        $path = $path === '/_menu' ? SiteMenu::ADMIN_SLUG : $path;
        abort_unless($this->editor->isEditable($path), 404);
        abort_if($path === SiteMenu::ADMIN_SLUG && $locale !== 'fr', 404);

        return $path;
    }

    private function revision(Page $page, string $action): void
    {
        PageRevision::create([
            'page_id' => $page->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'slug' => $page->slug,
            'section' => $page->section,
            'locale' => $page->locale,
            'title' => $page->title,
            'meta_description' => $page->meta_description,
            'meta_image_path' => $page->meta_image_path,
            'content_blocks' => $page->content_blocks,
            'is_published' => $page->is_published,
            'published_at' => $page->published_at,
        ]);
    }
}
