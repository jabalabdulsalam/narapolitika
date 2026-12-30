<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SortOrder
{
    /**
     * Move the item to a zero-based position among its siblings and renumber the siblings from 0.
     *
     * @param  Collection<int, covariant Model>  $siblings  Siblings in their current display order, including the item.
     */
    public function moveTo(Collection $siblings, Model $item, int $position, string $column = 'sort_order'): void
    {
        $ordered = self::reposition($siblings->values()->all(), fn (Model $sibling): bool => $sibling->is($item), $position);

        if ($ordered === null) {
            return;
        }

        DB::transaction(function () use ($ordered, $column): void {
            foreach ($ordered as $position => $sibling) {
                if ($sibling->getAttribute($column) !== $position) {
                    $sibling->update([$column => $position]);
                }
            }
        });
    }

    /**
     * Return the list with the matching item moved to the position (clamped to the list), or null when it is missing.
     *
     * @template T
     *
     * @param  list<T>  $items
     * @param  callable(T): bool  $isItem
     * @return list<T>|null
     */
    public static function reposition(array $items, callable $isItem, int $position): ?array
    {
        $index = collect($items)->search($isItem);

        if ($index === false) {
            return null;
        }

        [$item] = array_splice($items, $index, 1);
        array_splice($items, max(0, min($position, count($items))), 0, [$item]);

        return $items;
    }
}
