<?php

namespace App\Models;

use App\Enums\AdPosition;
use Database\Factories\AdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'position', 'media_id', 'target_url', 'html_code', 'starts_at', 'ends_at', 'is_active'])]
class Ad extends Model
{
    /** @use HasFactory<AdFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => AdPosition::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Status as the public site sees it: the active flag combined with the run dates.
     */
    public function displayStatus(): string
    {
        return match (true) {
            ! $this->is_active => 'Nonaktif',
            $this->ends_at?->isPast() ?? false => 'Kedaluwarsa',
            $this->starts_at?->isFuture() ?? false => 'Terjadwal',
            default => 'Aktif',
        };
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
