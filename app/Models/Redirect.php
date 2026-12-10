<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Redirects;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use LogsActivity;

    protected string $activityType = 'Redirection';

    public const STATUS_CODES = [
        301 => '301 · définitive',
        302 => '302 · temporaire',
        410 => '410 · page supprimée',
    ];

    protected $fillable = ['from_path', 'to_url', 'status_code', 'is_active', 'note', 'updated_by_id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = Redirects::normalize($redirect->from_path);
        });
        static::saved(fn () => Redirects::flush());
        static::deleted(fn () => Redirects::flush());
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
