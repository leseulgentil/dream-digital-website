<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\SiteImage;
use App\Services\Cms\MediaLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Images du site public : chaque emplacement (hero, logo, illustration) peut
 * recevoir une image de la médiathèque ou un nouveau téléversement, et revenir
 * à l'image d'origine à tout moment.
 */
class SiteImagesController extends Controller
{
    public function __construct(private readonly MediaLibrary $library)
    {
    }

    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $images = SiteImage::query()
            ->with('media')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('key', 'like', "%{$search}%")
                ->orWhere('label', 'like', "%{$search}%")))
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy(fn (SiteImage $image) => $image->group ?: 'autres');

        return view('admin.site-images.index', ['groups' => $images, 'search' => $search]);
    }

    public function update(Request $request, SiteImage $siteImage): RedirectResponse
    {
        $validated = $request->validate([
            'image_path' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:8192'],
            'alt_fr' => ['nullable', 'string', 'max:220'],
            'alt_en' => ['nullable', 'string', 'max:220'],
            'label' => ['nullable', 'string', 'max:200'],
        ]);

        $mediaId = $siteImage->media_asset_id;

        if ($request->hasFile('image')) {
            $mediaId = $this->library->store($request->file('image'), ['alt_text' => $validated['alt_fr'] ?? null], 'site', $siteImage->key)->id;
        } elseif (array_key_exists('image_path', $validated)) {
            $path = trim((string) $validated['image_path']);
            $mediaId = $path === '' || $path === $siteImage->default_path
                ? null
                : MediaAsset::query()->where('path', $path)->value('id');

            if ($path !== '' && $path !== $siteImage->default_path && $mediaId === null) {
                return back()->withErrors(['image_path' => 'Choisissez une image de la médiathèque ou téléversez un fichier.'])->withInput();
            }
        }

        $siteImage->update([
            'media_asset_id' => $mediaId,
            'alt_fr' => $validated['alt_fr'] ?? null,
            'alt_en' => $validated['alt_en'] ?? null,
            'label' => $validated['label'] ?? $siteImage->label,
            'updated_by_id' => auth()->id(),
        ]);

        return redirect()
            ->route('admin.site-images.index', ['q' => $request->input('q')])
            ->with('status', "Image « {$siteImage->label} » mise à jour.");
    }

    public function reset(SiteImage $siteImage): RedirectResponse
    {
        $siteImage->update(['media_asset_id' => null, 'updated_by_id' => auth()->id()]);

        return redirect()
            ->route('admin.site-images.index')
            ->with('status', "Image d'origine rétablie pour « " . ($siteImage->label ?: $siteImage->key) . ' ».');
    }
}
