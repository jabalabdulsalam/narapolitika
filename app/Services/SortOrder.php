<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SortOrder
{
    /**
     * Swap the item with its previous (-1) or next (+1) sibling and renumber the siblings from 0.
     *
     * @param  Collection<int, covariant Model>  $siblings  Siblings in their current display order, including the item.
     */
    public function move(Collection $siblings, Model $item, int $direction, string $column = 'sort_order'): void
    {
        $ordered = $siblings->values()->all();
        $index = collect($ordered)->search(fn (Model $sibling): bool => $sibling->is($item));
        $targetIndex = $index === false ? null : $index + ($direction < 0 ? -1 : 1);

        if ($targetIndex === null || ! isset($ordered[$targetIndex])) {
            return;
        }

        [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

        DB::transaction(function () use ($ordered, $column): void {
            foreach ($ordered as $position => $sibling) {
                if ($sibling->getAttribute($column) !== $position) {
                    $sibling->update([$column => $position]);
                }
            }
        });
    }
}
