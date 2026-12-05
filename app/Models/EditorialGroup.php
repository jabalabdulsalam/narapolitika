<?php

namespace App\Models;

use Database\Factories\EditorialGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'sort_order'])]
class EditorialGroup extends Model
{
    /** @use HasFactory<EditorialGroupFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<EditorialMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(EditorialMember::class, 'group_id')->orderBy('sort_order');
    }
}
