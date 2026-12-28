<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageOptimizer
{
    private int $maxWidth;
    private int $maxHeight;
    private int $quality;
    private int $thumbWidth;
    private int $thumbQuality;
    private ImageManager $manager;

    public function __construct(
        int $maxWidth = 1400,
        int $maxHeight = 1400,
        int $quality = 82,
        int $thumbWidth = 480,
        int $thumbQuality = 76,
    ) {
        $this->maxWidth = $maxWidth;
        $this->maxHeight = $maxHeight;
        $this->quality = $quality;
        $this->thumbWidth = $thumbWidth;
        $this->thumbQuality = $thumbQuality;
        $this->manager = new ImageManager(new Driver);
    }

    public function optimizeUploadedFile(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $mime = mime_content_type($file->getRealPath());

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            return $file->store($directory, $disk);
        }

        $img = $this->manager->read($file->getRealPath());

        if ($img->width() > $this->maxWidth || $img->height() > $this->maxHeight) {
            $img->scaleDown(width: $this->maxWidth, height: $this->maxHeight);
        }

        $filename = pathinfo($file->hashName(), PATHINFO_FILENAME).'.webp';
        $path = trim($directory, '/').'/'.$filename;

        $encoded = $img->toWebp($this->quality)->toString();
        Storage::disk($disk)->put($path, $encoded);

        $this->writeThumbnail($img, $path, $disk);

        return $path;
    }

    /**
     * Convert an image that already lives on the disk to optimized WebP + thumbnail.
     * Returns the new relative path (or the original when the file is not a supported image).
     */
    public function optimizeExisting(string $relativePath, string $disk = 'public'): string
    {
        $storage = Storage::disk($disk);
        $full = $storage->path($relativePath);
        if (! is_file($full)) {
            return $relativePath;
        }

        $mime = mime_content_type($full);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            return $relativePath;
        }

        $img = $this->manager->read($full);
        if ($img->width() > $this->maxWidth || $img->height() > $this->maxHeight) {
            $img->scaleDown(width: $this->maxWidth, height: $this->maxHeight);
        }

        $target = preg_replace('/\.(webp|jpe?g|png|gif)$/i', '.webp', $relativePath);
        $storage->put($target, $img->toWebp($this->quality)->toString());

        if ($img->width() > $this->thumbWidth) {
            $thumb = clone $img;
            $thumb->scaleDown(width: $this->thumbWidth);
            $storage->put($this->thumbnailPath($target), $thumb->toWebp($this->thumbQuality)->toString());
        }

        if ($target !== $relativePath) {
            $storage->delete($relativePath);
        }

        return $target;
    }

    private function writeThumbnail(\Intervention\Image\Interfaces\ImageInterface $img, string $sourcePath, string $disk = 'public', int $size = 0): void
    {
        $thumbWidth = $size > 0 ? $size : $this->thumbWidth;

        if ($img->width() <= $thumbWidth) {
            return;
        }

        $thumb = clone $img;
        $thumb->scaleDown(width: $thumbWidth);

        Storage::disk($disk)->put($this->thumbnailPath($sourcePath), $thumb->toWebp($this->thumbQuality)->toString());
    }

    public function thumbnailPath(string $relativePath): string
    {
        return preg_replace('/\.(webp|jpe?g|png|gif)$/i', '_thumb.webp', $relativePath);
    }
}
