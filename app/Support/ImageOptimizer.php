<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ImageOptimizer
{
    /**
     * Save an uploaded image directly as a resized, compressed .webp file when GD WebP is supported.
     * Falls back to original extension only if GD / imagewebp cannot decode or encode the image.
     */
    public static function saveUploadedAsWebp(
        UploadedFile $file,
        string $destDir,
        string $baseSlug = 'image',
        int $maxWidth = 1024,
        int $quality = 80
    ): string {
        if (! is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $safeSlug = Str::slug($baseSlug) ?: 'image';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $prefix = time().'_'.Str::random(5).'_'.$safeSlug;
        $tempName = $prefix.'.'.$ext;
        $movedAbs = rtrim($destDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$tempName;

        $file->move($destDir, $tempName);

        $finalAbs = self::convertFileToWebp($movedAbs, $maxWidth, $quality);

        return basename($finalAbs);
    }

    /**
     * Convert or optimize an image file on disk into .webp in the same directory.
     * Returns the resulting absolute file path (.webp on success, original path on fallback).
     */
    public static function convertFileToWebp(string $absolutePath, int $maxWidth = 1024, int $quality = 80): string
    {
        if (! is_file($absolutePath) || ! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return $absolutePath;
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)) {
            return $absolutePath;
        }

        $raw = @file_get_contents($absolutePath);
        if ($raw === false || $raw === '') {
            return $absolutePath;
        }

        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return $absolutePath;
        }

        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($absolutePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0 && function_exists('imagerotate')) {
                $rotated = @imagerotate($src, $angle, 0);
                if ($rotated) {
                    imagedestroy($src);
                    $src = $rotated;
                }
            }
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($src);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);

            return $absolutePath;
        }

        $maxHeight = (int) round($maxWidth * 1.5);
        $scale = 1.0;
        if ($w > $maxWidth) {
            $scale = min($scale, $maxWidth / $w);
        }
        if ($h > $maxHeight) {
            $scale = min($scale, $maxHeight / $h);
        }
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);

        $dir = dirname($absolutePath);
        $stem = pathinfo($absolutePath, PATHINFO_FILENAME);
        $targetAbs = $dir.DIRECTORY_SEPARATOR.$stem.'.webp';
        $tmpAbs = $targetAbs.'.opt.tmp';

        $ok = @imagewebp($dst, $tmpAbs, $quality);
        imagedestroy($dst);

        clearstatcache(true, $tmpAbs);
        if (! $ok || ! is_file($tmpAbs) || @filesize($tmpAbs) <= 0) {
            @unlink($tmpAbs);

            return $absolutePath;
        }

        if ($targetAbs === $absolutePath) {
            $origSize = @filesize($absolutePath) ?: PHP_INT_MAX;
            $newSize = @filesize($tmpAbs) ?: $origSize;
            if ($newSize < $origSize || $scale < 1.0) {
                @rename($tmpAbs, $targetAbs);
            } else {
                @unlink($tmpAbs);
            }

            return $absolutePath;
        }

        if (@rename($tmpAbs, $targetAbs)) {
            @unlink($absolutePath);

            return $targetAbs;
        }

        @unlink($tmpAbs);

        return $absolutePath;
    }

    /**
     * Backwards-compatible wrapper for legacy direct optimization calls.
     */
    public static function optimizeUploadedImage(string $absolutePath, int $maxWidth = 1024, int $quality = 80): void
    {
        self::convertFileToWebp($absolutePath, $maxWidth, $quality);
    }
}
