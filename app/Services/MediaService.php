<?php

namespace App\Services;

use App\DTOs\MediaData;
use App\Jobs\GenerateMediaVariants;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    private const DISK = 'public';

    public function upload(UploadedFile $file, User $owner, MediaData $data): Media
    {
        [$width, $height] = getimagesize($file->getRealPath()) ?: [null, null];
        $extension = $file->extension() === 'jpeg' ? 'jpg' : $file->extension();

        $path = $file->storeAs('media/'.now()->format('Y/m'), Str::random(40).'.'.$extension, self::DISK);

        $media = Media::create([
            'user_id' => $owner->id,
            'disk' => self::DISK,
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $data->alt,
            'credit' => $data->credit,
        ]);

        GenerateMediaVariants::dispatch($media);

        return $media;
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
