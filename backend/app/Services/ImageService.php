<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageService
{
    public function __construct(private ImageOptimizer $optimizer) {}

    public function store(UploadedFile $file, string $directory): string
    {
        return $this->optimizer->optimizeUploadedFile($file, trim($directory, '/'), 'public');
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }
        $disk = Storage::disk('public');
        $disk->delete($path);
        $thumb = $this->optimizer->thumbnailPath($path);
        if ($thumb !== $path) {
            $disk->delete($thumb);
        }
    }

    public function thumbPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $thumb = $this->optimizer->thumbnailPath($path);
        return Storage::disk('public')->exists($thumb) ? $thumb : $path;
    }

    public function absoluteUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return Storage::disk('public')->url(ltrim($path, '/'));
    }
}
