<?php

namespace App\Models;

use Database\Factories\DailyVisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['date', 'visitors', 'page_views'])]
class DailyVisit extends Model
{
    /** @use HasFactory<DailyVisitFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'visitors' => 'integer',
            'page_views' => 'integer',
        ];
    }
}
