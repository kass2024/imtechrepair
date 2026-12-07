<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Images
{
    public const RULES = ['image', 'mimes:jpeg,png,webp', 'max:4096', 'dimensions:max_width=4800,max_height=4800'];

    public function save(UploadedFile $file, string $directory, bool $private = false): string
    {
        $image = @imagecreatefromstring($file->getContent());
        if (! $image) {
            throw ValidationException::withMessages(['image' => 'Upload a readable JPG, PNG or WebP image.']);
        }
        $width = imagesx($image);
        $height = imagesy($image);
        if (max($width, $height) > 1440) {
            $image = imagescale($image, max(1, (int) round(1440 * $width / max($width, $height))),
                max(1, (int) round(1440 * $height / max($width, $height))));
            if (! $image) {
                throw ValidationException::withMessages(['image' => 'The image could not be resized.']);
            }
        }

        ob_start();
        $saved = imagewebp($image, null, 84);
        $data = ob_get_clean();
        $path = $directory.'/'.Str::uuid().'.webp';
        if (! $saved || ! $data || ! Storage::disk($private ? 'local' : 'public')->put($path, $data)) {
            throw ValidationException::withMessages(['image' => 'The image could not be saved.']);
        }

        return $path;
    }
}
