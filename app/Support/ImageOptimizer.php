<?php

namespace App\Support;

class ImageOptimizer
{
    /**
     * Downscale oversized JPEG uploads in place while preserving visual quality.
     */
    public static function optimizeUploadedImage(string $absolutePath, int $maxWidth = 1024, int $quality = 80): void
    {
        if (!function_exists('imagecreatefromjpeg') || !is_file($absolutePath)) {
            return;
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg'], true)) {
            return;
        }

        $origSize = @filesize($absolutePath);
        if (!$origSize || $origSize < 160 * 1024) {
            return;
        }

        $src = @imagecreatefromjpeg($absolutePath);
        if (!$src) {
            return;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return;
        }

        $newW = min($w, $maxWidth);
        $newH = (int) round($h * ($newW / $w));

        $dst = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imageinterlace($dst, true);

        $tmp = $absolutePath . '.opt.tmp';
        imagejpeg($dst, $tmp, $quality);
        imagedestroy($src);
        imagedestroy($dst);

        clearstatcache(true, $tmp);
        $newSize = is_file($tmp) ? @filesize($tmp) : 0;
        if ($newSize > 0 && $newSize < $origSize) {
            @rename($tmp, $absolutePath);
        } else {
            @unlink($tmp);
        }
    }
}
