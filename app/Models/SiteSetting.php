<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use LogsActivity;

    protected string $activityType = 'Réglage';

    protected $fillable = ['key', 'value', 'updated_by_id'];

    protected static function booted(): void
    {
        static::saved(fn () => SiteSettings::flush());
        static::deleted(fn () => SiteSettings::flush());
    }
}
