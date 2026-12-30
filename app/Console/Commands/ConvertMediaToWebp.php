<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\MediaService;
use App\Services\PublicCacheService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:convert-webp')]
#[Description('Konversi gambar asli non-WebP di pustaka media menjadi WebP')]
class ConvertMediaToWebp extends Command
{
    public function handle(MediaService $mediaService, PublicCacheService $cache): int
    {
        $converted = 0;

        Media::query()->where('path', 'not like', '%.webp')->lazyById()->each(function (Media $media) use ($mediaService, &$converted): void {
            // A row sharing its file with an earlier one was already moved along with it.
            if (str_ends_with($media->refresh()->path, '.webp')) {
                return;
            }

            if ($mediaService->convertOriginalToWebp($media)) {
                $converted++;
            } else {
                $this->warn("Dilewati (file hilang atau tidak bisa dibaca): {$media->path}");
            }
        });

        if ($converted > 0) {
            $cache->flush();
        }

        $this->info("{$converted} gambar dikonversi ke WebP.");

        return self::SUCCESS;
    }
}
