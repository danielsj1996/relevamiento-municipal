<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdjuntoStorageService
{
    public function diskName(): string
    {
        return (string) config('filesystems.default', 'local');
    }

    /**
     * Strip EXIF/metadata from uploaded images via GD and store on the configured disk.
     *
     * @return array{ruta: string, mime_type: string, tamano: int, hash_archivo: string}
     */
    public function storeSanitizedImage(UploadedFile $file, int $participacionId): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $sanitized = $this->stripExifWithGd($file, $extension);
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = 'participaciones/'.$participacionId.'/'.$filename;

        Storage::disk($this->diskName())->put($path, $sanitized['bytes'], [
            'visibility' => 'private',
        ]);

        return [
            'ruta' => $path,
            'mime_type' => $sanitized['mime_type'],
            'tamano' => strlen($sanitized['bytes']),
            'hash_archivo' => hash('sha256', $sanitized['bytes']),
        ];
    }

    /**
     * @return array{bytes: string, mime_type: string}
     */
    private function stripExifWithGd(UploadedFile $file, string $extension): array
    {
        $realPath = $file->getRealPath();
        $fallbackBytes = $realPath ? (file_get_contents($realPath) ?: '') : '';
        $fallbackMime = $file->getMimeType() ?: 'application/octet-stream';

        if (! $realPath || ! function_exists('imagecreatetruecolor')) {
            return ['bytes' => $fallbackBytes, 'mime_type' => $fallbackMime];
        }

        $image = match ($extension) {
            'jpg' => @imagecreatefromjpeg($realPath),
            'png' => @imagecreatefrompng($realPath),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if ($image === false) {
            return ['bytes' => $fallbackBytes, 'mime_type' => $fallbackMime];
        }

        ob_start();
        $mimeType = $fallbackMime;

        if ($extension === 'png') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagepng($image, null, 6);
            $mimeType = 'image/png';
        } elseif ($extension === 'webp' && function_exists('imagewebp')) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagewebp($image, null, 85);
            $mimeType = 'image/webp';
        } else {
            imagejpeg($image, null, 85);
            $mimeType = 'image/jpeg';
        }

        $bytes = ob_get_clean();
        imagedestroy($image);

        if (! is_string($bytes) || $bytes === '') {
            return ['bytes' => $fallbackBytes, 'mime_type' => $fallbackMime];
        }

        return ['bytes' => $bytes, 'mime_type' => $mimeType];
    }
}
