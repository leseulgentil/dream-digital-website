<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediaUploadRequest;
use App\Models\MediaAsset;
use App\Services\Cms\MediaLibrary;
use App\Support\SiteImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private readonly MediaLibrary $library)
    {
    }

    public function index(Request $request): View
    {
        $this->syncLocalFiles();

        $folder = $request->string('folder')->toString();
        $search = trim($request->string('q')->toString());

        $media = MediaAsset::query()
            ->with('uploader')
            ->when($folder !== '' && array_key_exists($folder, MediaLibrary::FOLDERS), fn ($query) => $query->where('folder', $folder))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('filename', 'like', "%{$search}%")
                ->orWhere('alt_text', 'like', "%{$search}%")))
            ->orderByDesc('updated_at')
            ->paginate(24)
            ->withQueryString();

        // Pages, images du site et profils chargés une seule fois pour toute la page de résultats.
        $context = $this->library->usageContext($media->getCollection()->pluck('id')->all());

        $media->through(function (MediaAsset $asset) use ($context): array {
            $usage = $this->library->usage($asset, $context);

            return [
                'asset' => $asset,
                'size_kb' => $asset->size_bytes ? round($asset->size_bytes / 1024, 1) : null,
                'usage' => $usage['pages'],
                'site_images' => $usage['site_images'],
                'profiles' => $usage['profiles'],
            ];
        });

        return view('admin.media.index', [
            'media' => $media,
            'folders' => MediaLibrary::FOLDERS,
            'folder' => $folder,
            'search' => $search,
        ]);
    }

    /**
     * Liste JSON paginée pour le sélecteur d'image des éditeurs.
     */
    public function library(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'folder' => ['nullable', 'string', Rule::in(array_keys(MediaLibrary::FOLDERS))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));

        $page = MediaAsset::query()
            ->when($validated['folder'] ?? null, fn ($query, $folder) => $query->where('folder', $folder))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('filename', 'like', "%{$search}%")
                ->orWhere('alt_text', 'like', "%{$search}%")))
            ->orderByDesc('updated_at')
            ->paginate($validated['per_page'] ?? 24);

        return response()->json([
            'data' => collect($page->items())->map(fn (MediaAsset $asset) => $this->library->toArray($asset))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
            'folders' => MediaLibrary::FOLDERS,
        ]);
    }

    public function store(MediaUploadRequest $request): JsonResponse|RedirectResponse
    {
        $asset = $this->library->store(
            $request->file('image'),
            $request->safe()->only(['alt_text', 'credit', 'source_url']),
            $request->validated('folder'),
        );

        if (! $request->expectsJson()) {
            return redirect()->route('admin.media.index')->with('status', "Image ajoutée : {$asset->filename}");
        }

        return response()->json($this->library->toArray($asset), 201);
    }

    /**
     * Remplace le fichier d'une image : les pages qui l'utilisent affichent la nouvelle.
     */
    public function replace(Request $request, MediaAsset $media): JsonResponse|RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:8192'],
        ]);

        $asset = $this->library->replace($media, $request->file('image'));

        if ($request->expectsJson()) {
            return response()->json($this->library->toArray($asset));
        }

        return redirect()
            ->route('admin.media.index')
            ->with('status', "Image remplacée : {$asset->filename}. Les pages qui l'utilisent affichent la nouvelle version.");
    }

    public function update(Request $request, MediaAsset $media): RedirectResponse
    {
        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:220'],
            'credit' => ['nullable', 'string', 'max:220'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'folder' => ['nullable', 'string', Rule::in(array_keys(MediaLibrary::FOLDERS))],
        ]);

        $media->update($validated);
        // Le texte alternatif sert de repli aux images du site : vider leur cache.
        SiteImages::flush();

        return redirect()
            ->route('admin.media.index')
            ->with('status', "Média mis à jour : {$media->filename}");
    }

    public function destroy(MediaAsset $media): RedirectResponse
    {
        $usage = $this->library->usage($media);
        if ($usage['total'] > 0) {
            return redirect()
                ->route('admin.media.index')
                ->with('error', "Suppression bloquée : {$media->filename} est utilisé à {$usage['total']} endroit(s). Remplacez-le plutôt.");
        }

        $filename = $media->filename;
        $this->library->delete($media);

        return redirect()
            ->route('admin.media.index')
            ->with('status', "Média supprimé : {$filename}");
    }

    private function syncLocalFiles(): void
    {
        $directory = public_path(MediaLibrary::DIRECTORY);
        File::ensureDirectoryExists($directory);

        // Un seul chargement des chemins connus, comparé en mémoire.
        $known = MediaAsset::query()->pluck('path')->flip();

        collect(File::files($directory))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true))
            ->reject(fn ($file) => $known->has(MediaLibrary::PUBLIC_PREFIX . $file->getFilename()))
            ->each(function ($file): void {
                $dimensions = @getimagesize($file->getPathname());

                MediaAsset::create([
                    'path' => MediaLibrary::PUBLIC_PREFIX . $file->getFilename(),
                    'filename' => $file->getFilename(),
                    'mime_type' => $dimensions['mime'] ?? null,
                    'size_bytes' => $file->getSize(),
                    'width' => $dimensions[0] ?? null,
                    'height' => $dimensions[1] ?? null,
                ]);
            });
    }
}
