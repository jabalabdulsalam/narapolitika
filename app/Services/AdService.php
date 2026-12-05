<?php

namespace App\Services;

use App\DTOs\AdData;
use App\Models\Ad;

class AdService
{
    public function create(AdData $data): Ad
    {
        return Ad::create($this->attributes($data));
    }

    public function update(Ad $ad, AdData $data): Ad
    {
        $ad->update($this->attributes($data));

        return $ad;
    }

    public function delete(Ad $ad): void
    {
        $ad->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(AdData $data): array
    {
        return [
            'name' => $data->name,
            'position' => $data->position,
            'media_id' => $data->mediaId,
            'target_url' => $data->targetUrl,
            'html_code' => $data->htmlCode,
            'starts_at' => $data->startsAt,
            'ends_at' => $data->endsAt,
            'is_active' => $data->isActive,
        ];
    }
}
