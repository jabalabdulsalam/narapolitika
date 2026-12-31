<?php

namespace App\Enums;

enum ArticleStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Pending => 'Dalam Review Redaksi',
            self::Scheduled => 'Terjadwal',
            self::Published => 'Dipublikasikan',
            self::Rejected => 'Perlu Revisi',
            self::Archived => 'Diarsipkan',
        };
    }

    /**
     * Variant of the dashboard badge component for this status.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Rejected => 'destructive',
            self::Pending, self::Scheduled => 'default',
            self::Draft, self::Archived => 'secondary',
        };
    }
}
