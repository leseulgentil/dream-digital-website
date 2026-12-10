<?php

namespace App\Http\Requests\Admin;

use App\Services\Cms\MediaLibrary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:8192'],
            'alt_text' => ['nullable', 'string', 'max:220'],
            'credit' => ['nullable', 'string', 'max:220'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'folder' => ['nullable', 'string', Rule::in(array_keys(MediaLibrary::FOLDERS))],
        ];
    }

    public function messages(): array
    {
        return [
            'image.image' => 'Le fichier doit être une image (JPG, PNG, WebP, GIF ou AVIF).',
            'image.max' => 'L’image ne doit pas dépasser 8 Mo.',
        ];
    }
}
