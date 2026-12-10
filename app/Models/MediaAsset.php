<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    use LogsActivity;

    protected string $activityType = 'Média';

    protected $fillable = [
        'path',
        'filename',
        'folder',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'credit',
        'source_url',
        'uploaded_by_id',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }
}
