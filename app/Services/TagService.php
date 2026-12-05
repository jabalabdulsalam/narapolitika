<?php

namespace App\Services;

use App\DTOs\TagData;
use App\Models\Tag;
use Illuminate\Support\Str;

class TagService
{
    public function __construct(private SlugGenerator $slugs) {}

    public function create(TagData $data): Tag
    {
        return Tag::create([
            'name' => $data->name,
            'slug' => $this->slugs->unique(Tag::class, $data->slug ?? $data->name, fallback: 'tag'),
        ]);
    }

    public function update(Tag $tag, TagData $data): Tag
    {
        $tag->update([
            'name' => $data->name,
            'slug' => $this->slugs->unique(Tag::class, $data->slug ?? $data->name, $tag->id, 'tag'),
        ]);

        return $tag;
    }

    public function delete(Tag $tag): void
    {
        $tag->delete();
    }

    /**
     * Resolve tag names to IDs, creating tags that do not exist yet. Names are matched by slug.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    public function idsForNames(array $names): array
    {
        $names = collect($names)
            ->map(fn (string $name): string => Str::squish($name))
            ->filter()
            ->unique(fn (string $name): string => Str::slug($name))
            ->values();

        if ($names->isEmpty()) {
            return [];
        }

        $existing = Tag::query()
            ->whereIn('slug', $names->map(fn (string $name): string => Str::slug($name)))
            ->pluck('id', 'slug');

        return $names
            ->map(fn (string $name): int => $existing[Str::slug($name)]
                ?? $this->create(new TagData(name: $name))->id)
            ->all();
    }
}
