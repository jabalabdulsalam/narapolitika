<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Reporter = 'reporter';
    case Contributor = 'contributor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Editor => 'Editor',
            self::Reporter => 'Wartawan',
            self::Contributor => 'Kontributor',
        };
    }

    /**
     * Label shown on public author pages; admins and editors appear as the editorial team.
     */
    public function publicLabel(): string
    {
        return $this->isEditorialStaff() ? 'Redaksi' : $this->label();
    }

    /**
     * Admins and editors review, publish, and see every article.
     */
    public function isEditorialStaff(): bool
    {
        return in_array($this, [self::Admin, self::Editor], true);
    }
}
