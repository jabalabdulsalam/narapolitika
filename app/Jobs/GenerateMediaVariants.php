<?php

namespace App\Jobs;

use App\Models\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    /**
     * Variant name => [width, height]. A null height keeps the aspect ratio; otherwise the image is center-cropped.
     *
     * @var array<string, array{0: int, 1: int|null}>
     */
    public const VARIANTS = [
        'large' => [1200, null],
        'landscape' => [640, 444],
        'square' => [300, 300],
        'portrait' => [640, 900],
    ];

    private const WEBP_QUALITY = 80;

    public function __construct(public Media $media) {}

    public function handle(): void
    {
        $disk = Storage::disk($this->media->disk);
        $source = imagecreatefromstring($disk->get($this->media->path));

        if ($source === false) {
            return;
        }

        $basePath = preg_replace('/\.[^.]+$/', '', $this->media->path);
        $variants = [];

        foreach (self::VARIANTS as $name => [$width, $height]) {
            $image = $this->resize($source, $width, $height);

            ob_start();
            imagewebp($image, null, self::WEBP_QUALITY);
            $disk->put("{$basePath}-{$name}.webp", (string) ob_get_clean());

            $variants[$name] = "{$basePath}-{$name}.webp";
        }

        $this->media->update(['variants' => $variants]);
    }

    private function resize(\GdImage $source, int $width, ?int $height): \GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        if ($height === null) {
            $width = min($width, $sourceWidth);
            $height = (int) round($sourceHeight * $width / $sourceWidth);
            $cropX = $cropY = 0;
            $cropWidth = $sourceWidth;
            $cropHeight = $sourceHeight;
        } else {
            $scale = max($width / $sourceWidth, $height / $sourceHeight);
            $cropWidth = (int) round($width / $scale);
            $cropHeight = (int) round($height / $scale);
            $cropX = (int) (($sourceWidth - $cropWidth) / 2);
            $cropY = (int) (($sourceHeight - $cropHeight) / 2);
        }

        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, $cropX, $cropY, $width, $height, $cropWidth, $cropHeight);

        return $image;
    }
}
