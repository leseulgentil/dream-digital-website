<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\SiteImages;
use Illuminate\Database\Eloquent\Model;

/**
 * Emplacement d'image du site public (hero, logo partenaire, illustration...).
 * Les vues l'appellent par sa clé ; l'admin y associe une image de la médiathèque.
 */
class SiteImage extends Model
{
    use LogsActivity;

    protected string $activityType = 'Image du site';

    protected $fillable = [
        'key',
        'label',
        'group',
        'default_path',
        'media_asset_id',
        'alt_fr',
        'alt_en',
        'updated_by_id',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => SiteImages::flush());
        static::deleted(fn () => SiteImages::flush());
    }

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function currentPath(): ?string
    {
        return $this->media?->path ?: $this->default_path;
    }

    public function isCustomized(): bool
    {
        return $this->media_asset_id !== null;
    }
}
