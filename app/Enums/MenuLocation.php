<?php

namespace App\Enums;

enum MenuLocation: string
{
    case Topbar = 'topbar';
    case Main = 'main';
    case Secondary = 'secondary';
    case FooterInfo = 'footer_info';
    case FooterService = 'footer_service';
    case FooterNetwork = 'footer_network';

    public function label(): string
    {
        return match ($this) {
            self::Topbar => 'Topbar',
            self::Main => 'Navigasi Utama',
            self::Secondary => 'Navigasi Kedua',
            self::FooterInfo => 'Footer: Informasi',
            self::FooterService => 'Footer: Layanan',
            self::FooterNetwork => 'Footer: Jaringan Media',
        };
    }

    /**
     * @return list<self>
     */
    public static function footer(): array
    {
        return [self::FooterInfo, self::FooterService, self::FooterNetwork];
    }

    /**
     * Footer column heading used until an admin sets one in Pengaturan.
     */
    public function defaultFooterTitle(): ?string
    {
        return match ($this) {
            self::FooterInfo => 'Informasi',
            self::FooterService => 'Layanan',
            self::FooterNetwork => 'Jaringan Media',
            default => null,
        };
    }
}
