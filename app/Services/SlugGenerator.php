<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SlugGenerator
{
    private const MAX_BASE_LENGTH = 200;

    /**
     * Build a slug from the source that is unique in the model's table, including soft-deleted rows.
     *
     * @param  class-string<Model>  $model
     */
    public function unique(string $model, string $source, ?int $ignoreId = null, string $fallback = 'item'): string
    {
        $base = Str::limit(Str::slug($source), self::MAX_BASE_LENGTH, '');
        $base = rtrim($base, '-') ?: $fallback;

        $slug = $base;
        $suffix = 2;

        while ($this->exists($model, $slug, $ignoreId)) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function exists(string $model, string $slug, ?int $ignoreId): bool
    {
        return $model::query()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
