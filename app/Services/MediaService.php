<?php

namespace App\Services;

use App\DTOs\MediaData;
use App\Jobs\GenerateMediaVariants;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    private const DISK = 'public';

    private const WEBP_QUALITY = 82;

    public function upload(UploadedFile $file, User $owner, MediaData $data): Media
    {
        $directory = 'media/'.now()->format('Y/m');
        $webp = $this->encodeWebp((string) file_get_contents($file->getRealPath()));

        if ($webp !== null) {
            $path = $directory.'/'.Str::random(40).'.webp';
            Storage::disk(self::DISK)->put($path, $webp['data']);
            [$mime, $size, $width, $height] = ['image/webp', strlen($webp['data']), $webp['width'], $webp['height']];
        } else {
            [$width, $height] = getimagesize($file->getRealPath()) ?: [null, null];
            $extension = $file->extension() === 'jpeg' ? 'jpg' : $file->extension();
            $path = $file->storeAs($directory, Str::random(40).'.'.$extension, self::DISK);
            [$mime, $size] = [$file->getMimeType(), $file->getSize()];
        }

        $media = Media::create([
            'user_id' => $owner->id,
            'disk' => self::DISK,
            'path' => $path,
            'mime' => $mime,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'alt' => $data->alt,
            'credit' => $data->credit,
        ]);

        GenerateMediaVariants::dispatch($media);

        return $media;
    }

    /**
     * Replaces a non-WebP original with a WebP copy and rewrites inline article/page references; false when it is missing or undecodable.
     */
    public function convertOriginalToWebp(Media $media): bool
    {
        $disk = Storage::disk($media->disk);

        if (str_ends_with($media->path, '.webp') || ! $disk->exists($media->path)) {
            return false;
        }

        $webp = $this->encodeWebp($disk->get($media->path));

        if ($webp === null) {
            return false;
        }

        $oldPath = $media->path;
        $newPath = preg_replace('/\.[^.]+$/', '', $oldPath).'.webp';
        $disk->put($newPath, $webp['data']);

        DB::transaction(function () use ($media, $webp, $oldPath, $newPath): void {
            // Imported rows can share one file, so all of them must move before the original is deleted.
            Media::query()->where('disk', $media->disk)->where('path', $oldPath)
                ->update(['path' => $newPath, 'mime' => 'image/webp', 'size' => strlen($webp['data']), 'width' => $webp['width'], 'height' => $webp['height']]);

            foreach (['articles', 'pages'] as $table) {
                DB::table($table)->where('content', 'like', "%{$oldPath}%")->pluck('content', 'id')
                    ->each(fn (string $content, int $id) => DB::table($table)->where('id', $id)->update(['content' => str_replace($oldPath, $newPath, $content)]));
            }
        });

        $disk->delete($oldPath);
        $media->refresh();

        return true;
    }

    /**
     * Re-encodes image bytes as WebP with JPEG EXIF rotation applied; null when GD cannot decode them.
     *
     * @return array{data: string, width: int, height: int}|null
     */
    public function encodeWebp(string $binary): ?array
    {
        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            return null;
        }

        $image = match ($this->exifOrientation($binary)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, self::WEBP_QUALITY);

        return ['data' => (string) ob_get_clean(), 'width' => imagesx($image), 'height' => imagesy($image)];
    }

    /**
     * shortcut: mirrored orientations (2, 4, 5, 7) are ignored; they are rare in camera photos.
     */
    private function exifOrientation(string $binary): int
    {
        if (! str_starts_with($binary, "\xFF\xD8") || ! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $binary);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        return (int) ($exif['Orientation'] ?? 1);
    }

    public function update(Media $media, MediaData $data): Media
    {
        $media->update(['alt' => $data->alt, 'credit' => $data->credit]);

        return $media;
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete([$media->path, ...array_values($media->variants ?? [])]);

        $media->delete();
    }
}
