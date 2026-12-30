<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Post;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\SiteSetting;
use App\Support\ImageOptimizer;
use App\Support\PortalCache;
use Illuminate\Console\Command;

class OptimizeUploadsToWebp extends Command
{
    protected $signature = 'rnr:optimize-webp {--dry-run : Show what would be converted without writing changes}';

    protected $description = 'Convert uploaded property, city, blog and banner images to compressed WebP and update DB references safely.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $targets = [
            ['dir' => public_path('uploads/properties'), 'width' => 1024, 'quality' => 80],
            ['dir' => public_path('uploads/cities'), 'width' => 1024, 'quality' => 80],
            ['dir' => public_path('uploads/blog'), 'width' => 960, 'quality' => 78],
        ];

        $pathMap = [];
        $savedBytes = 0;

        $convertPath = function (string $absPath, int $width, int $quality) use ($dryRun, &$pathMap, &$savedBytes): void {
            if (! is_file($absPath)) {
                return;
            }
            $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                return;
            }
            $relOld = ltrim(str_replace(['\\', public_path().'/'], ['/', ''], str_replace('\\', '/', $absPath)), '/');
            $relOld = str_replace(str_replace('\\', '/', public_path()).'/', '', str_replace('\\', '/', $absPath));

            if ($dryRun) {
                $this->line("[DRY RUN] Would convert: {$relOld}");

                return;
            }

            $origSize = @filesize($absPath) ?: 0;
            $newAbs = ImageOptimizer::convertFileToWebp($absPath, $width, $quality);
            if ($newAbs !== $absPath && is_file($newAbs)) {
                clearstatcache(true, $newAbs);
                $newSize = @filesize($newAbs) ?: 0;
                $savedBytes += max(0, $origSize - $newSize);
                $relNew = str_replace(str_replace('\\', '/', public_path()).'/', '', str_replace('\\', '/', $newAbs));
                $pathMap[$relOld] = $relNew;
                $this->info(sprintf('Converted %s -> %s (%.1f KB -> %.1f KB)', $relOld, $relNew, $origSize / 1024, $newSize / 1024));
            }
        };

        foreach ($targets as $target) {
            if (! is_dir($target['dir'])) {
                continue;
            }
            foreach (glob($target['dir'].DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                $convertPath($file, $target['width'], $target['quality']);
            }
        }

        // Convert hero banner only (keep favicon.png / newlogo_white.png / newlogo-1.png untouched)
        foreach (glob(public_path('uploads/brand/home_hero_banner.*')) ?: [] as $heroFile) {
            $convertPath($heroFile, 1280, 82);
        }

        if ($dryRun || empty($pathMap)) {
            $this->line('No files modified.');

            return self::SUCCESS;
        }

        foreach ($pathMap as $old => $new) {
            Property::where('featured_image', $old)->update(['featured_image' => $new]);
            PropertyImage::where('image_path', $old)->update(['image_path' => $new]);
            City::where('image', $old)->update(['image' => $new]);
            Post::where('featured_image', $old)->update(['featured_image' => $new]);
            SiteSetting::where('value', $old)->update(['value' => $new]);
        }

        PortalCache::flushPublic();
        SiteSetting::flushCache();

        $this->info(sprintf('Done! Converted %d image(s), saved %.1f KB total.', count($pathMap), $savedBytes / 1024));

        return self::SUCCESS;
    }
}
