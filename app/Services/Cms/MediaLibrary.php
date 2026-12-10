<?php

namespace App\Services\Cms;

use App\Models\CompanyProfile;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\SiteImage;
use App\Support\SiteImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Médiathèque : téléversement, remplacement et suivi d'utilisation des images.
 *
 * Les fichiers restent sous public/img/cms/pages (préfixe autorisé par le
 * nettoyeur de texte riche), ce qui évite tout lien symbolique côté serveur.
 */
class MediaLibrary
{
    public const DIRECTORY = 'img/cms/pages';

    public const PUBLIC_PREFIX = '/img/cms/pages/';

    public const FOLDERS = [
        'pages' => 'Pages',
        'blog' => 'Blog et ressources',
        'site' => 'Images du site',
        'logos' => 'Logos et partenaires',
        'ai' => 'Images générées par IA',
    ];

    public function store(UploadedFile $file, array $meta = [], ?string $folder = null, ?string $nameHint = null): MediaAsset
    {
        [$path, $filename] = $this->moveFile($file, $nameHint);

        return MediaAsset::create(array_merge($this->fileAttributes($path), [
            'path' => $path,
            'filename' => $filename,
            'folder' => $this->folder($folder),
            'alt_text' => $meta['alt_text'] ?? null,
            'credit' => $meta['credit'] ?? null,
            'source_url' => $meta['source_url'] ?? null,
            'uploaded_by_id' => auth()->id(),
        ]));
    }

    /**
     * Enregistre une image fournie sous forme binaire (ex. image générée par IA).
     */
    public function storeBinary(string $bytes, string $extension, array $meta = [], ?string $folder = null, ?string $nameHint = null): MediaAsset
    {
        File::ensureDirectoryExists(public_path(self::DIRECTORY));
        $filename = $this->filename($extension, $nameHint);
        File::put(public_path(self::DIRECTORY . '/' . $filename), $bytes);
        $path = self::PUBLIC_PREFIX . $filename;

        return MediaAsset::create(array_merge($this->fileAttributes($path), [
            'path' => $path,
            'filename' => $filename,
            'folder' => $this->folder($folder),
            'alt_text' => $meta['alt_text'] ?? null,
            'credit' => $meta['credit'] ?? null,
            'source_url' => $meta['source_url'] ?? null,
            'uploaded_by_id' => auth()->id(),
        ]));
    }

    /**
     * Remplace le fichier d'un média en gardant son identifiant : toutes les
     * pages, images du site et profils qui l'utilisent pointent vers le nouveau fichier.
     */
    public function replace(MediaAsset $asset, UploadedFile $file): MediaAsset
    {
        $oldPath = $asset->path;
        [$newPath, $filename] = $this->moveFile($file, pathinfo((string) $asset->filename, PATHINFO_FILENAME));

        DB::transaction(function () use ($asset, $oldPath, $newPath, $filename): void {
            $asset->update(array_merge($this->fileAttributes($newPath), [
                'path' => $newPath,
                'filename' => $filename,
                'uploaded_by_id' => auth()->id() ?? $asset->uploaded_by_id,
            ]));

            $this->rewriteReferences($oldPath, $newPath);
        });

        $this->deleteFile($oldPath);
        SiteImages::flush();

        return $asset->refresh();
    }

    public function delete(MediaAsset $asset): void
    {
        $this->deleteFile($asset->path);
        $asset->delete();
        SiteImages::flush();
    }

    /**
     * Endroits où un média est utilisé : pages (image de partage, bandeau,
     * sections), images du site et image de partage des profils société.
     *
     * Pour lister de nombreux médias, passer les collections préchargées
     * (voir usageContext()) afin d'éviter de recharger les pages à chaque média.
     *
     * @param  array{pages?: Collection<int, Page>, site_images?: Collection<int, Collection<int, SiteImage>>, profiles?: Collection<int, CompanyProfile>}|null  $context
     * @return array{pages: Collection<int, Page>, site_images: Collection<int, SiteImage>, profiles: Collection<int, CompanyProfile>, total: int}
     */
    public function usage(MediaAsset|string $asset, ?array $context = null): array
    {
        $path = $asset instanceof MediaAsset ? $asset->path : $asset;
        $context ??= $this->usageContext($asset instanceof MediaAsset ? [$asset->id] : []);

        $pages = $context['pages']
            ->filter(fn (Page $page) => $page->meta_image_path === $path || $this->contains($page->content_blocks ?? [], $path))
            ->values();

        $siteImages = $asset instanceof MediaAsset
            ? ($context['site_images']->get($asset->id) ?? collect())->values()
            : collect();

        $profiles = $context['profiles']
            ->filter(fn (CompanyProfile $profile) => $profile->og_image_path === $path)
            ->values();

        return [
            'pages' => $pages,
            'site_images' => $siteImages,
            'profiles' => $profiles,
            'total' => $pages->count() + $siteImages->count() + $profiles->count(),
        ];
    }

    /**
     * Charge en une fois les données nécessaires au calcul d'utilisation.
     *
     * @param  array<int, int>  $assetIds  médias dont il faut charger les images du site
     * @return array{pages: Collection<int, Page>, site_images: Collection<int, Collection<int, SiteImage>>, profiles: Collection<int, CompanyProfile>}
     */
    public function usageContext(array $assetIds = []): array
    {
        $pages = Page::query()
            ->orderBy('section')
            ->orderBy('slug')
            ->get(['id', 'section', 'slug', 'locale', 'title', 'meta_image_path', 'content_blocks']);

        $siteImages = $assetIds !== [] && Schema::hasTable('site_images')
            ? SiteImage::query()->whereIn('media_asset_id', $assetIds)->orderBy('key')->get()->groupBy('media_asset_id')
            : collect();

        $profiles = Schema::hasTable('company_profiles') && Schema::hasColumn('company_profiles', 'og_image_path')
            ? CompanyProfile::query()->whereNotNull('og_image_path')->get(['id', 'country_code', 'locale', 'company_name', 'og_image_path'])
            : collect();

        return ['pages' => $pages, 'site_images' => $siteImages, 'profiles' => $profiles];
    }

    public function urlFor(MediaAsset $asset): string
    {
        return asset(ltrim($asset->path, '/'));
    }

    public function toArray(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'path' => $asset->path,
            'url' => $this->urlFor($asset),
            'filename' => $asset->filename,
            'folder' => $asset->folder,
            'alt_text' => $asset->alt_text,
            'credit' => $asset->credit,
            'width' => $asset->width,
            'height' => $asset->height,
            'size_kb' => $asset->size_bytes ? round($asset->size_bytes / 1024, 1) : null,
            'updated_at' => $asset->updated_at?->toIso8601String(),
        ];
    }

    private function rewriteReferences(string $oldPath, string $newPath): void
    {
        Page::query()
            ->where('meta_image_path', $oldPath)
            ->update(['meta_image_path' => $newPath]);

        Page::query()
            ->where('content_blocks', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], basename($oldPath)) . '%')
            ->get()
            ->each(function (Page $page) use ($oldPath, $newPath): void {
                $page->content_blocks = $this->replaceIn($page->content_blocks ?? [], $oldPath, $newPath);
                $page->saveQuietly();
            });

        if (Schema::hasTable('company_profiles') && Schema::hasColumn('company_profiles', 'og_image_path')) {
            CompanyProfile::query()->where('og_image_path', $oldPath)->update(['og_image_path' => $newPath]);
        }

        if (Schema::hasTable('page_revisions') && Schema::hasColumn('page_revisions', 'meta_image_path')) {
            DB::table('page_revisions')->where('meta_image_path', $oldPath)->update(['meta_image_path' => $newPath]);
        }
    }

    private function replaceIn(mixed $value, string $old, string $new): mixed
    {
        if (is_string($value)) {
            return str_replace($old, $new, $value);
        }

        if (is_array($value)) {
            return array_map(fn ($item) => $this->replaceIn($item, $old, $new), $value);
        }

        return $value;
    }

    private function contains(mixed $content, string $path): bool
    {
        if (is_string($content)) {
            return str_contains($content, $path);
        }

        if (! is_array($content)) {
            return false;
        }

        foreach ($content as $value) {
            if ($this->contains($value, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function moveFile(UploadedFile $file, ?string $nameHint): array
    {
        File::ensureDirectoryExists(public_path(self::DIRECTORY));
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = $this->filename($extension, $nameHint ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $file->move(public_path(self::DIRECTORY), $filename);

        return [self::PUBLIC_PREFIX . $filename, $filename];
    }

    private function filename(string $extension, ?string $nameHint): string
    {
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true) ? $extension : 'jpg';
        // Retirer un horodatage précédent pour garder un nom lisible après remplacement.
        $hint = preg_replace(['/^\d{14}-/', '/-[a-z0-9]{6}$/'], '', (string) $nameHint);
        $base = Str::slug((string) $hint) ?: 'image';
        $base = Str::limit($base, 60, '') ?: 'image';

        return now()->format('YmdHis') . '-' . $base . '-' . Str::lower(Str::random(6)) . '.' . $extension;
    }

    private function fileAttributes(string $path): array
    {
        $fullPath = public_path(ltrim($path, '/'));
        $dimensions = is_file($fullPath) ? @getimagesize($fullPath) : false;

        return [
            'mime_type' => $dimensions['mime'] ?? (is_file($fullPath) ? File::mimeType($fullPath) : null),
            'size_bytes' => is_file($fullPath) ? filesize($fullPath) : null,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
        ];
    }

    private function deleteFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, self::PUBLIC_PREFIX)) {
            return;
        }

        $fullPath = public_path(ltrim($path, '/'));
        if (is_file($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function folder(?string $folder): ?string
    {
        return $folder && array_key_exists($folder, self::FOLDERS) ? $folder : null;
    }
}
