<?php

namespace App\Enums;

enum AnnouncementCategory: string
{
    case BERITA = 'berita';
    case PENGUMUMAN = 'pengumuman';

    public function label(): string
    {
        return match ($this) {
            self::BERITA => 'Berita',
            self::PENGUMUMAN => 'Pengumuman',
        };
    }
}
